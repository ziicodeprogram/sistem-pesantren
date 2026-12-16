<?php

namespace console\controllers;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use common\models\SesiAbsensi;
use common\models\Presensi;
use common\models\Santri;
use common\models\SantriPulang;
use common\models\SantriSakit;
use common\models\SantriHaid;
use common\models\PeriodeLibur;
use common\models\Pengampu;
use common\models\AbsenMengajar;
use common\models\User;
use common\components\PortalAbsensiService;

/**
 * Cron CLI untuk otomatisasi harian absensi (Auto-Open, Auto-Close, Auto-Alpa KBM & Jamaah,
 * dengan pengecualian hari libur resmi `PeriodeLibur`).
 *
 * Jadwalkan via Task Scheduler / Crontab setiap 5-10 menit:
 *   php yii absensi-cron/run
 */
class AbsensiCronController extends Controller
{
    public function actionRun(): int
    {
        date_default_timezone_set('Asia/Jakarta');
        $today = date('Y-m-d');
        $nowTime = date('H:i:s');

        $this->stdout("[{$today} {$nowTime}] Menjalankan AbsensiCronController::actionRun...\n");

        // 1. Cek apakah hari ini termasuk Periode Libur aktif (Madin/Pondok/Semua)
        $isGlobalHoliday = false;
        try {
            $isGlobalHoliday = PeriodeLibur::isLiburMadinPondok($today);
        } catch (\Throwable $e) {
            Yii::error('Gagal memeriksa PeriodeLibur pada AbsensiCronController: ' . $e->getMessage(), __METHOD__);
        }

        if ($isGlobalHoliday) {
            $this->stdout("Hari ini ({$today}) adalah Periode Libur Global aktif. Auto-Alpa KBM/Guru & Jamaah dilewati.\n");
            return ExitCode::OK;
        }

        // 2. Sinkronisasi sesi otomatis Makan & Jamaah
        try {
            PortalAbsensiService::syncSesiOtomatis();
        } catch (\Throwable $e) {
            $this->stderr("Peringatan syncSesiOtomatis: " . $e->getMessage() . "\n");
        }

        // 3. Auto-Alpa untuk sesi Jamaah yang telah melewati waktu_selesai hari ini dan belum diproses
        $closedJamaah = 0;
        $alpaJamaahInserted = 0;
        $jamSesi = SesiAbsensi::find()
            ->where(['kategori' => 'Jamaah', 'tanggal' => $today])
            ->andWhere(['<', 'waktu_selesai', $nowTime])
            ->andWhere(['is', 'auto_alpa_processed_at', null])
            ->all();

        $dayStart = $today . ' 00:00:00';
        $dayEnd = $today . ' 23:59:59';

        // Kumpulkan santri yang sedang izin pulang / sakit / haid hari ini
        $pulangIds = SantriPulang::find()->select('santri_id')
            ->where(['in', 'status', [SantriPulang::STATUS_SEDANG_PULANG, SantriPulang::STATUS_TERLAMBAT]])
            ->column();
        $sakitIds = SantriSakit::find()->select('santri_id')
            ->where(['!=', 'status', SantriSakit::STATUS_SEMBUH])
            ->column();
        $haidIds = SantriHaid::find()->select('santri_id')
            ->where(['or', ['status' => 'Aktif'], ['tanggal_selesai' => null], ['>=', 'tanggal_selesai', $today]])
            ->column();
        $exemptSet = array_flip(array_merge($pulangIds, $sakitIds, $haidIds));

        foreach ($jamSesi as $sesi) {
            $komplekTarget = trim((string)($sesi->komplek_target ?? ''));
            $qSantri = Santri::find()
                ->where(['status_aktif' => 1])
                ->andWhere(['or', ['status_mukim' => null], ['!=', 'status_mukim', 'Non-Mukim']]);

            if ($komplekTarget !== '') {
                $ktLower = strtolower($komplekTarget);
                if (strpos($ktLower, 'putra') !== false) {
                    $qSantri->andWhere(['jenis_kelamin' => 'L']);
                } elseif (strpos($ktLower, 'putri') !== false) {
                    $qSantri->andWhere(['jenis_kelamin' => 'P']);
                } else {
                    $qSantri->andWhere(['ilike', 'komplek', $komplekTarget]);
                }
            }

            $targetSantriIds = $qSantri->select('id')->column();
            if (!empty($targetSantriIds)) {
                $sudahAdaIds = Presensi::find()
                    ->select('santri_id')
                    ->where(['sesi_id' => $sesi->id])
                    ->andWhere(['>=', 'waktu_scan', $dayStart])
                    ->andWhere(['<=', 'waktu_scan', $dayEnd])
                    ->column();
                $sudahSet = array_flip($sudahAdaIds);

                foreach ($targetSantriIds as $sid) {
                    if (isset($sudahSet[$sid]) || isset($exemptSet[$sid])) {
                        continue;
                    }
                    try {
                        $p = new Presensi();
                        $p->sesi_id = $sesi->id;
                        $p->santri_id = (int)$sid;
                        $p->waktu_scan = $today . ' ' . ($sesi->waktu_selesai ?: $nowTime);
                        $p->status_kehadiran = 'A';
                        $p->keterangan = 'Auto-Alpa Jamaah (Cron)';
                        $p->save(false);
                        $alpaJamaahInserted++;
                    } catch (\Throwable $e) {
                        // Abaikan jika sudah ada (unique index guard)
                    }
                }
            }

            $updateCols = ['auto_alpa_processed_at' => date('Y-m-d H:i:s')];
            if ((int)$sesi->status_aktif === 1) {
                $updateCols['status_aktif'] = 0;
            }
            Yii::$app->db->createCommand()
                ->update(SesiAbsensi::tableName(), $updateCols, ['id' => $sesi->id])
                ->execute();

            $closedJamaah++;
        }

        $this->stdout("Selesai. Sesi Jamaah diproses: {$closedJamaah}, Auto-Alpa Jamaah dicatat: {$alpaJamaahInserted}.\n");
        return ExitCode::OK;
    }
}

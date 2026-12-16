<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use common\components\PortalAbsensiService;
use common\models\AbsensiGerbang;
use common\models\Dapur;
use common\models\Santri;
use common\models\UnitPendidikan;
use yii\data\ActiveDataProvider;

/**
 * PortalAbsensiController
 *
 * Portal Absensi Terpadu untuk:
 * - Petugas Komplek / Asrama / Dapur
 * - Petugas Keamanan / Kamtib
 * - Super Admin / Pengasuh
 *
 * Mencakup 4 pilar absensi (Sekolah Formal, Ngaji Madin, Makan 3x, Jamaah 5 Waktu)
 * plus mode Deteksi Otomatis yang membaca jadwal aktif santri secara real-time.
 */
class PortalAbsensiController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'actions' => ['simpan-jadwal'],
                        'roles' => ['@'],
                        'matchCallback' => function () {
                            $user = Yii::$app->user->identity;
                            if (!$user) {
                                return false;
                            }
                            $role = $user->getRoleLower();
                            $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();
                            return $user->isSuperAdmin()
                                || in_array($role, ['admin_madin', 'admin_pondok'], true)
                                || ($user->isUnitAdmin() && (int)$user->getMappedUnitId() === $pesantrenUnitId);
                        },
                    ],
                    [
                        'allow' => true,
                        'actions' => ['index', 'proses-scan', 'status-live'],
                        'roles' => ['@'],
                        'matchCallback' => function () {
                            $user = Yii::$app->user->identity;
                            if (!$user) {
                                return false;
                            }
                            $role = $user->getRoleLower();
                            $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();
                            return $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || in_array($role, ['admin_madin', 'admin_pondok'], true)
                                || ($user->isUnitAdmin() && (int)$user->getMappedUnitId() === $pesantrenUnitId)
                                || $user->isKeamanan()
                                || $user->isPetugasAsrama()
                                || $user->isDapur();
                        },
                    ],
                    [
                        'allow' => true,
                        'actions' => ['rekap-gerbang'],
                        'roles' => ['@'],
                        'matchCallback' => function () {
                            $user = Yii::$app->user->identity;
                            if (!$user) {
                                return false;
                            }
                            $role = $user->getRoleLower();
                            return $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || $user->isKepala()
                                || $user->isUnitAdmin()
                                || $user->isGuru()
                                || $user->isKeamanan()
                                || $user->isPetugasAsrama()
                                || in_array($role, ['admin', 'superadmin', '1', 'guru', 'admin_madin', 'admin_pondok'], true)
                                || strpos($role, 'admin_') === 0;
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'proses-scan' => ['POST'],
                    'simpan-jadwal' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Halaman utama Portal Absensi Terpadu
     */
    public function actionIndex()
    {
        date_default_timezone_set('Asia/Jakarta');
        PortalAbsensiService::syncSesiOtomatis();

        $jadwalConfig = PortalAbsensiService::getJadwalConfig();
        $liveSummary  = PortalAbsensiService::getLiveStatusSummary();
        $dapurs       = Dapur::find()
            ->where(['status_aktif' => Dapur::STATUS_AKTIF])
            ->orderBy(['nama_dapur' => SORT_ASC])
            ->all();
        $kompleks     = Santri::getKomplekOptions();

        return $this->render('index', [
            'jadwalConfig' => $jadwalConfig,
            'liveSummary'  => $liveSummary,
            'dapurs'       => $dapurs,
            'kompleks'     => $kompleks,
        ]);
    }

    /**
     * Endpoint AJAX untuk memproses scan kartu / barcode / NIS santri
     */
    public function actionProsesScan()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $req      = Yii::$app->request;
        $barcode  = (string)$req->post('barcode', '');
        $mode     = (string)$req->post('mode', 'auto');
        $dapurRaw = $req->post('dapur_id', '');
        $dapurId  = ($dapurRaw !== '' && $dapurRaw !== null) ? (int)$dapurRaw : null;
        $komplek   = trim((string)$req->post('komplek', ''));
        $komplek   = $komplek !== '' ? $komplek : null;
        $scannedAt = trim((string)$req->post('scanned_at', ''));
        $scannedAt = $scannedAt !== '' ? $scannedAt : null;

        $result = PortalAbsensiService::prosesScan($barcode, $mode, $dapurId, $komplek, $scannedAt);
        $result['summary'] = PortalAbsensiService::getLiveStatusSummary();

        return $result;
    }

    /**
     * Rekap Absensi Gerbang Sekolah Harian (Masuk & Pulang)
     */
    public function actionRekapGerbang()
    {
        date_default_timezone_set('Asia/Jakarta');
        $req = Yii::$app->request;
        $tanggal = trim((string)$req->get('tanggal', date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = date('Y-m-d');
        }

        $unitIdRaw = $req->get('unit_id', '');
        $unitId = ($unitIdRaw !== '' && $unitIdRaw !== null) ? (int)$unitIdRaw : null;

        // Batasi unit untuk admin unit formal
        $user = Yii::$app->user->identity;
        $lockedUnitId = null;
        if ($user && !$user->isSuperAdmin() && !$user->isPengasuh() && !$user->isKepala() && $user->isUnitAdmin()) {
            $mapped = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : null;
            $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();
            if ($mapped && (int)$mapped !== $pesantrenUnitId) {
                $lockedUnitId = (int)$mapped;
                $unitId = $lockedUnitId;
            }
        }

        $query = AbsensiGerbang::find()
            ->with(['santri', 'santri.kelas', 'unit'])
            ->where(['tanggal' => $tanggal]);

        if ($unitId !== null && $unitId > 0) {
            $query->andWhere(['unit_id' => $unitId]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 30],
            'sort' => [
                'defaultOrder' => ['jam_masuk' => SORT_ASC, 'id' => SORT_DESC],
            ],
        ]);

        $statsQuery = AbsensiGerbang::find()->where(['tanggal' => $tanggal]);
        if ($unitId !== null && $unitId > 0) {
            $statsQuery->andWhere(['unit_id' => $unitId]);
        }

        $stats = [
            'total' => (int)(clone $statsQuery)->count(),
            'hadir' => (int)(clone $statsQuery)->andWhere(['status_masuk' => AbsensiGerbang::STATUS_HADIR])->count(),
            'terlambat' => (int)(clone $statsQuery)->andWhere(['status_masuk' => AbsensiGerbang::STATUS_TERLAMBAT])->count(),
            'pulang' => (int)(clone $statsQuery)->andWhere(['status_pulang' => AbsensiGerbang::STATUS_PULANG])->count(),
            'pulang_awal' => (int)(clone $statsQuery)->andWhere(['status_pulang' => AbsensiGerbang::STATUS_PULANG_AWAL])->count(),
        ];

        $unitList = [];
        foreach (UnitPendidikan::find()->orderBy(['nama_unit' => SORT_ASC])->all() as $u) {
            $unitList[(int)$u->id] = $u->nama_unit;
        }

        return $this->render('rekap-gerbang', [
            'dataProvider' => $dataProvider,
            'tanggal' => $tanggal,
            'unitId' => $unitId,
            'lockedUnitId' => $lockedUnitId,
            'unitList' => $unitList,
            'stats' => $stats,
        ]);
    }

    /**
     * Endpoint AJAX untuk pembaruan status live (kelas aktif, slot makan/jamaah, log scan)
     */
    public function actionStatusLive()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        return [
            'success' => true,
            'summary' => PortalAbsensiService::getLiveStatusSummary(),
        ];
    }

    /**
     * Simpan pengaturan jam Makan (Pagi, Siang, Sore) dan Jamaah (5 Sholat Wajib)
     */
    public function actionSimpanJadwal()
    {
        $jadwalPost = Yii::$app->request->post('jadwal', []);
        if (!is_array($jadwalPost)) {
            $jadwalPost = [];
        }

        $saved = PortalAbsensiService::saveJadwalConfig($jadwalPost);

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return [
                'success' => true,
                'message' => 'Jadwal otomatis Makan & Jamaah berhasil diperbarui dan disinkronkan ke Sesi Absensi.',
                'jadwal'  => $saved,
                'summary' => PortalAbsensiService::getLiveStatusSummary(),
            ];
        }

        Yii::$app->session->setFlash('success', '<b>Jadwal Diperbarui:</b> Pengaturan jam otomatis Absensi Makan & Sholat Jamaah telah disimpan dan disinkronkan ke Sesi Absensi.');
        return $this->redirect(['index']);
    }
}

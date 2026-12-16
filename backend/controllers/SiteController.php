<?php

namespace backend\controllers;

use Yii;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\Response;
use yii\helpers\Html;
use common\components\SecurityHelper;
use common\models\User;
use common\models\LoginForm;
use common\models\Santri;
use common\models\Guru;
use common\models\Kelas;
use common\models\MataPelajaran;
use yii\web\UploadedFile;

/**
 * Site controller
 */
class SiteController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['login', 'error'],
                        'allow' => true,
                    ],
                    [
                        'actions' => ['pengasuh'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            return ($user instanceof User) && ($user->isSuperAdmin() || $user->isPengasuh());
                        },
                    ],
                    [
                        'actions' => ['logout', 'index', 'profile', 'global-search'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    public function actions()
    {
        return [
            'error' => [
                'class' => \yii\web\ErrorAction::class,
            ],
        ];
    }

    /**
     * Halaman Dashboard Utama
     */
public function actionIndex()
    {
        $user = Yii::$app->user->identity;
        $role = strtolower(trim((string)$user->role));
        
        // =========================================================
        // 🌟 RUANG KHUSUS BENDAHARA (BELOKAN PERTAMA)
        // =========================================================
        // Jika yang login punya unsur nama 'bendahara', langsung lempar ke Dashboard Keuangan!
        if (strpos($role, 'bendahara') !== false) {
            return $this->render('dashboard-bendahara');
        }

        // =========================================================
        // 🚀 1. SENSOR KEAMANAN (KUNCI PINTU)
        // =========================================================
        $isKepala = in_array($role, ['kepala', 'kepala_madrasah', 'kepala_unit'], true);
        $isAdmin = ($role === 'superadmin' || $role === 'admin' || $role === '1' || strpos($role, 'admin_') !== false || $isKepala);
        if (!$isAdmin) {
            if ($role === 'pengasuh') return $this->redirect(['/site/pengasuh']);
            elseif ($role === 'editor_web') return $this->redirect(['/pengaturan-frontend/index']);
            elseif ($role === 'guru') return $this->redirect(['/sesi-absensi/portal-guru']);
            elseif ($role === 'kasir') return $this->redirect(['/riwayat-uang-saku/dashboard']);
            elseif (in_array($role, ['uks', 'kesehatan'], true)) return $this->redirect(['/santri-sakit/index']);
            elseif (in_array($role, ['keamanan', 'petugas_keamanan', 'kamtib'], true)) return $this->redirect(['/santri-pulang/dashboard']);
            elseif (in_array($role, ['petugas_asrama', 'petugas_komplek', 'dapur', 'piket_asrama'], true)) return $this->redirect(['/sesi-absensi/index']);
            else return $this->redirect(['/walisantri/dashboard']);
        }

        // =========================================================
        // 🏗️ 2. EKSTRAK UNIT PENDIDIKAN
        // =========================================================
        $unitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : null;
        if ($unitId === null && strpos($role, 'admin_') !== false) {
            $angka = str_replace('admin_', '', $role);
            if (is_numeric($angka)) $unitId = (int)$angka;
        }
        if ($isKepala && ($unitId === null || (int)$unitId <= 0)) {
            $unitId = !empty($user->unit_id) ? (int)$user->unit_id : null;
        }

        $pesantrenUnitId = User::resolvePesantrenUnitId();
        $isAdminMadin = (!$user->isSuperAdmin() && (
            $role === 'admin_3'
            || $role === 'admin_madin'
            || $role === 'admin_pondok'
            || ($unitId !== null && (int)$unitId === $pesantrenUnitId)
        ));
        $madinSantriCond = ['or', ['status_mukim' => null], ['!=', 'status_mukim', 'Non-Mukim'], ['is not', 'kelas_madin_id', null]];
        $madinSantriCondAlias = ['or', ['s.status_mukim' => null], ['!=', 's.status_mukim', 'Non-Mukim'], ['is not', 's.kelas_madin_id', null]];

        // =========================================================
        // 📊 3. HITUNG STATISTIK KOTAK ATAS & MASTER DATA
        // =========================================================
        $querySantri = \common\models\Santri::find()->where(['status_aktif' => 1]);
        $queryGuru = \common\models\Guru::find()->where(['status_aktif' => 1]);
        $queryKelas = \common\models\Kelas::find();
        $queryMapel = \common\models\MataPelajaran::find()->where(['status_aktif' => 1]);

        if ($isAdminMadin) {
            $querySantri->andWhere($madinSantriCond);
            if ($unitId !== null) {
                $queryGuru->andWhere(['unit_id' => $unitId]);
                $queryKelas->andWhere(['unit_id' => $unitId]);
                $queryMapel->andWhere(['unit_id' => $unitId]);
            }
        } elseif ($unitId !== null && $role !== 'superadmin' && $role !== '1' && $role !== 'admin') {
            $querySantri->andWhere(['unit_id' => $unitId]);
            $queryGuru->andWhere(['unit_id' => $unitId]);
            $queryKelas->andWhere(['unit_id' => $unitId]);
            $queryMapel->andWhere(['unit_id' => $unitId]);
        }

        $totalSantri = (int)$querySantri->count();
        $totalGuru = (int)$queryGuru->count();
        $totalKelas = (int)$queryKelas->count();
        $totalMapel = (int)$queryMapel->count();

        // 🏠 3b. KAPASITAS ASRAMA & KAMAR
        $totalKamar = (int)\common\models\Kamar::find()->count();
        $kapasitasKamar = (int)(\common\models\Kamar::find()->sum('kapasitas') ?: 0);

        // 👥 3c. DEMOGRAFI SANTRI (PUTRA / PUTRI & MUKIM)
        $qGender = (new \yii\db\Query())->from('santri')->where(['status_aktif' => 1])
            ->select(['jenis_kelamin', 'COUNT(id) as total'])
            ->groupBy('jenis_kelamin');
        if ($isAdminMadin) {
            $qGender->andWhere($madinSantriCond);
        } elseif ($unitId !== null && $role !== 'superadmin' && $role !== '1' && $role !== 'admin') {
            $qGender->andWhere(['unit_id' => $unitId]);
        }
        $genderRows = $qGender->all();
        $santriPutra = 0; $santriPutri = 0;
        foreach ($genderRows as $gr) {
            if (strtoupper($gr['jenis_kelamin'] ?? '') === 'L') $santriPutra = (int)$gr['total'];
            elseif (strtoupper($gr['jenis_kelamin'] ?? '') === 'P') $santriPutri = (int)$gr['total'];
        }

        $qMukim = (new \yii\db\Query())->from('santri')->where(['status_aktif' => 1])
            ->select(['status_mukim', 'COUNT(id) as total'])
            ->groupBy('status_mukim');
        if ($isAdminMadin) {
            $qMukim->andWhere($madinSantriCond);
        } elseif ($unitId !== null && $role !== 'superadmin' && $role !== '1' && $role !== 'admin') {
            $qMukim->andWhere(['unit_id' => $unitId]);
        }
        $mukimRows = $qMukim->all();
        $santriMukim = 0; $santriNonMukim = 0;
        foreach ($mukimRows as $mr) {
            if (stripos($mr['status_mukim'] ?? '', 'Non') !== false) $santriNonMukim += (int)$mr['total'];
            else $santriMukim += (int)$mr['total'];
        }

        // 🏫 3d. SEBARAN SANTRI PER UNIT PENDIDIKAN
        $qSebaranUnit = (new \yii\db\Query())
            ->select(['u.id', 'u.nama_unit', 'COUNT(s.id) as total'])
            ->from(['s' => 'santri'])
            ->leftJoin(['u' => 'unit_pendidikan'], 's.unit_id = u.id')
            ->where(['s.status_aktif' => 1])
            ->groupBy(['u.id', 'u.nama_unit'])
            ->orderBy(['total' => SORT_DESC]);
        if ($isAdminMadin) {
            $qSebaranUnit->andWhere($madinSantriCondAlias);
        } elseif ($unitId !== null && !$user->isSuperAdmin()) {
            $qSebaranUnit->andWhere(['s.unit_id' => $unitId]);
        }
        $sebaranUnitRaw = $qSebaranUnit->all();
        $sebaranUnit = [];
        foreach ($sebaranUnitRaw as $su) {
            $t = (int)$su['total'];
            $sebaranUnit[] = [
                'id' => $su['id'],
                'nama_unit' => $su['nama_unit'] ?: 'Umum / Pusat',
                'total' => $t,
                'persen' => $totalSantri > 0 ? round(($t / $totalSantri) * 100, 1) : 0,
            ];
        }

        // =========================================================
        // 💰 4. RINGKASAN ANALITIK KEUANGAN & KEPATUHAN SPP
        // =========================================================
        $today = date('Y-m-d');
        $todayStart = $today . ' 00:00:00';
        $tomorrowStart = date('Y-m-d 00:00:00', strtotime('+1 day'));
        $monthStartDate = date('Y-m-01');
        $nextMonthStartDate = date('Y-m-01', strtotime('first day of next month'));
        $monthStartTs = $monthStartDate . ' 00:00:00';
        $nextMonthStartTs = $nextMonthStartDate . ' 00:00:00';

        $queryTagihanBase = (new \yii\db\Query())->from(['t' => 'tagihan']);
        $queryBayarBase = (new \yii\db\Query())->from(['b' => 'pembayaran'])
            ->innerJoin(['t' => 'tagihan'], 'b.tagihan_id = t.id')
            ->where(['b.status_transaksi' => 'Success']);
        $queryPengeluaranBase = (new \yii\db\Query())->from('pengeluaran_kas');

        $kategoriUnitFilter = null;
        if ($unitId !== null && !$user->isSuperAdmin()) {
            $queryTagihanBase->innerJoin(['s' => 'santri'], 't.santri_id = s.id')->andWhere(['s.unit_id' => $unitId]);
            $queryBayarBase->innerJoin(['s' => 'santri'], 't.santri_id = s.id')->andWhere(['s.unit_id' => $unitId]);

            $pesantrenId = User::resolvePesantrenUnitId();
            if ((int)$unitId === 1) {
                $kategoriUnitFilter = 'MTs';
            } elseif ((int)$unitId === 2) {
                $kategoriUnitFilter = 'MA';
            } elseif ((int)$unitId === (int)$pesantrenId || (int)$unitId === 3) {
                $kategoriUnitFilter = 'Madin';
            } else {
                $uObj = \common\models\UnitPendidikan::findOne($unitId);
                $kategoriUnitFilter = ($uObj && !empty($uObj->nama_unit)) ? $uObj->nama_unit : '__UNSCOPED__';
            }
            $queryPengeluaranBase->andWhere(['kategori_unit' => $kategoriUnitFilter]);
        }

        $totalNominalTagihan = (float)((clone $queryTagihanBase)->sum('t.nominal') ?: 0);
        $totalNominalLunas = (float)((clone $queryTagihanBase)->andWhere(['t.status_tagihan' => 'Lunas'])->sum('t.nominal') ?: 0);
        $totalNominalBelum = (float)((clone $queryTagihanBase)->andWhere(['t.status_tagihan' => 'Belum Bayar'])->sum('t.nominal') ?: 0);
        $countTagihanLunas = (int)((clone $queryTagihanBase)->andWhere(['t.status_tagihan' => 'Lunas'])->count());
        $countTagihanBelum = (int)((clone $queryTagihanBase)->andWhere(['t.status_tagihan' => 'Belum Bayar'])->count());
        $persenKepatuhanTagihan = $totalNominalTagihan > 0 ? round(($totalNominalLunas / $totalNominalTagihan) * 100) : 0;

        $totalBayarBulanIni = (float)((clone $queryBayarBase)
            ->andWhere(['>=', 'b.waktu_bayar', $monthStartTs])
            ->andWhere(['<', 'b.waktu_bayar', $nextMonthStartTs])
            ->sum('b.nominal_bayar') ?: 0);
        $totalBayarSemua = (float)((clone $queryBayarBase)->sum('b.nominal_bayar') ?: 0);

        $totalPengeluaranBulanIni = (float)((clone $queryPengeluaranBase)
            ->andWhere(['>=', 'tanggal', $monthStartDate])
            ->andWhere(['<', 'tanggal', $nextMonthStartDate])
            ->sum('nominal') ?: 0);
        $totalPengeluaranSemua = (float)((clone $queryPengeluaranBase)->sum('nominal') ?: 0);

        $saldoKasBersih = $totalBayarSemua - $totalPengeluaranSemua;

        // Uang saku santri & jajan kantin hari ini
        $qUangSaku = (new \yii\db\Query())->from('santri')->where(['status_aktif' => 1]);
        if ($isAdminMadin) {
            $qUangSaku->andWhere($madinSantriCond);
        } elseif ($unitId !== null && !$user->isSuperAdmin()) {
            $qUangSaku->andWhere(['unit_id' => $unitId]);
        }
        $totalSaldoUangSaku = (float)($qUangSaku->sum('saldo_uang_saku') ?: 0);

        $qJajanKantin = (new \yii\db\Query())->from(['r' => 'riwayat_uang_saku'])
            ->where(['>=', 'r.created_at', $todayStart])
            ->andWhere(['<', 'r.created_at', $tomorrowStart])
            ->andWhere(['r.jenis_transaksi' => 'Keluar']);
        if ($isAdminMadin) {
            $qJajanKantin->innerJoin(['s' => 'santri'], 'r.santri_id = s.id')
                ->andWhere($madinSantriCondAlias);
        } elseif ($unitId !== null && !$user->isSuperAdmin()) {
            $qJajanKantin->innerJoin(['s' => 'santri'], 'r.santri_id = s.id')
                ->andWhere(['s.unit_id' => $unitId]);
        }
        $jajanKantinHariIni = (float)($qJajanKantin->sum('r.nominal') ?: 0);

        // =========================================================
        // 🛡️ 5. INFORMASI SANTRI PULANG & KAMTIB (KEAMANAN)
        // =========================================================
        $qSantriPulangBase = \common\models\SantriPulang::find();
        if ($isAdminMadin) {
            $qSantriPulangBase->andWhere([
                'in',
                'santri_id',
                (new \yii\db\Query())->select('id')->from('santri')->where($madinSantriCond),
            ]);
        } elseif ($unitId !== null && !$user->isSuperAdmin()) {
            $qSantriPulangBase->andWhere(['unit_id' => $unitId]);
        }

        $totalSedangPulang = (clone $qSantriPulangBase)->andWhere(['status' => \common\models\SantriPulang::STATUS_SEDANG_PULANG])->count();
        $totalTerlambatPulang = (clone $qSantriPulangBase)->andWhere([
            'or',
            ['status' => \common\models\SantriPulang::STATUS_TERLAMBAT],
            [
                'and',
                ['status' => \common\models\SantriPulang::STATUS_SEDANG_PULANG],
                ['<', 'tanggal_kembali_rencana', $today]
            ]
        ])->count();

        $harusKembaliHariIni = (clone $qSantriPulangBase)->andWhere([
            'and',
            ['status' => \common\models\SantriPulang::STATUS_SEDANG_PULANG],
            ['tanggal_kembali_rencana' => $today]
        ])->count();

        $recentSantriPulang = (clone $qSantriPulangBase)
            ->andWhere(['status' => \common\models\SantriPulang::STATUS_SEDANG_PULANG])
            ->orderBy(['tanggal_kembali_rencana' => SORT_ASC])
            ->limit(6)
            ->all();

        // Pelanggaran & Takzir Santri
        $qPelanggaran = (new \yii\db\Query())->from(['p' => 'pelanggaran_santri']);
        if ($isAdminMadin) {
            $qPelanggaran->innerJoin(['s' => 'santri'], 'p.santri_id = s.id')->andWhere($madinSantriCondAlias);
        } elseif ($unitId !== null && !$user->isSuperAdmin()) {
            $qPelanggaran->innerJoin(['s' => 'santri'], 'p.santri_id = s.id')->andWhere(['s.unit_id' => $unitId]);
        }
        $totalPelanggaranBulanIni = (int)((clone $qPelanggaran)
            ->andWhere(['>=', 'p.tanggal_pelanggaran', $monthStartDate])
            ->andWhere(['<', 'p.tanggal_pelanggaran', $nextMonthStartDate])
            ->count());
        $totalPelanggaranSemua = (int)((clone $qPelanggaran)->count());
        $totalPoinPelanggaran = (int)((clone $qPelanggaran)->sum('p.poin') ?: 0);
        $pelanggaranDalamProses = (int)((clone $qPelanggaran)->andWhere(['p.status_penyelesaian' => 'Dalam Proses'])->count());

        $qRecentPelanggaran = \common\models\PelanggaranSantri::find()->orderBy(['id' => SORT_DESC])->limit(5);
        if ($isAdminMadin) {
            $qRecentPelanggaran->innerJoinWith('santri')->andWhere([
                'or',
                ['santri.status_mukim' => null],
                ['!=', 'santri.status_mukim', 'Non-Mukim'],
                ['is not', 'santri.kelas_madin_id', null],
            ]);
        } elseif ($unitId !== null && !$user->isSuperAdmin()) {
            $qRecentPelanggaran->innerJoinWith('santri')->andWhere(['santri.unit_id' => $unitId]);
        }
        $recentPelanggaran = $qRecentPelanggaran->all();

        // Kesehatan & Asrama (Santri Sakit & Haid)
        $qSantriSakit = (new \yii\db\Query())->from(['ss' => 'santri_sakit'])
            ->where(['or', ['ss.status' => 'Dirawat'], ['ss.status' => 'Istirahat di Kamar']]);
        $qSantriHaid = (new \yii\db\Query())->from(['sh' => 'santri_haid'])
            ->where(['or', ['sh.status' => 'Aktif'], ['sh.tanggal_selesai' => null], ['>=', 'sh.tanggal_selesai', $today]]);
        $qSambangan = (new \yii\db\Query())->from(['ps' => 'penjengukan_santri'])
            ->where(['>=', 'ps.waktu_masuk', $todayStart])
            ->andWhere(['<', 'ps.waktu_masuk', $tomorrowStart]);

        if ($isAdminMadin) {
            $qSantriSakit->innerJoin(['s' => 'santri'], 'ss.santri_id = s.id')->andWhere($madinSantriCondAlias);
            $qSantriHaid->innerJoin(['s' => 'santri'], 'sh.santri_id = s.id')->andWhere($madinSantriCondAlias);
            $qSambangan->innerJoin(['s' => 'santri'], 'ps.santri_id = s.id')->andWhere($madinSantriCondAlias);
        } elseif ($unitId !== null && !$user->isSuperAdmin()) {
            $qSantriSakit->innerJoin(['s' => 'santri'], 'ss.santri_id = s.id')->andWhere(['s.unit_id' => $unitId]);
            $qSantriHaid->innerJoin(['s' => 'santri'], 'sh.santri_id = s.id')->andWhere(['s.unit_id' => $unitId]);
            $qSambangan->innerJoin(['s' => 'santri'], 'ps.santri_id = s.id')->andWhere(['s.unit_id' => $unitId]);
        }

        $totalSantriSakit = (int)$qSantriSakit->count();
        $totalSantriHaid = (int)$qSantriHaid->count();
        $totalSambanganHariIni = (int)$qSambangan->count();

        // =========================================================
        // 📚 6. ANALITIK AKADEMIK & PPDB
        // =========================================================
        // Presensi Santri Hari Ini
        $qAbsenToday = (new \yii\db\Query())->from(['pr' => 'presensi'])
            ->where(['>=', 'pr.waktu_scan', $todayStart])
            ->andWhere(['<', 'pr.waktu_scan', $tomorrowStart]);
        if ($unitId !== null && !$user->isSuperAdmin()) {
            $qAbsenToday->innerJoin(['s' => 'sesi_absensi'], 'pr.sesi_id = s.id')->andWhere(['s.unit_id' => $unitId]);
        }
        $absenHadirHariIni = (int)((clone $qAbsenToday)->andWhere(['in', 'pr.status_kehadiran', ['Hadir', 'H']])->count());
        $absenSakitHariIni = (int)((clone $qAbsenToday)->andWhere(['in', 'pr.status_kehadiran', ['Sakit', 'S']])->count());
        $absenIzinHariIni  = (int)((clone $qAbsenToday)->andWhere(['in', 'pr.status_kehadiran', ['Izin', 'I']])->count());
        $absenAlpaHariIni  = (int)((clone $qAbsenToday)->andWhere(['in', 'pr.status_kehadiran', ['Alpa', 'Alfa', 'A']])->count());
        $totalAbsenHariIni = $absenHadirHariIni + $absenSakitHariIni + $absenIzinHariIni + $absenAlpaHariIni;
        $persenHadirHariIni = $totalAbsenHariIni > 0 ? round(($absenHadirHariIni / $totalAbsenHariIni) * 100) : 0;

        // Kurikulum: Modul & Soal
        $qModul = (new \yii\db\Query())->from('modul_ajar');
        $qSoal = (new \yii\db\Query())->from('soal_ujian');
        if ($unitId !== null && $role !== 'superadmin' && $role !== '1' && $role !== 'admin') {
            $qModul->andWhere(['unit_id' => $unitId]);
            $qSoal->andWhere(['unit_id' => $unitId]);
        }
        $totalModulAjar = (int)$qModul->count();
        $totalSoalUjian = (int)$qSoal->count();
        $soalTerverifikasi = (int)((clone $qSoal)->andWhere(['status_verifikasi' => 'Terverifikasi'])->count());

        // PPDB
        $qPpdb = (new \yii\db\Query())->from('pendaftaran_ppdb');
        if ($isAdminMadin) {
            $qPpdb->andWhere([
                'or',
                ['pilihan_unit_id' => 0],
                ['pilihan_unit_id' => $pesantrenUnitId],
                ['!=', 'jenis_pendaftaran', 'Hanya Sekolah'],
            ]);
        } elseif ($unitId !== null && !$user->isSuperAdmin()) {
            $qPpdb->andWhere(['pilihan_unit_id' => $unitId]);
        }
        $totalPpdb = (int)((clone $qPpdb)->count());
        $ppdbDiterima = (int)((clone $qPpdb)->andWhere(['status_pendaftaran' => 'Diterima'])->count());
        $ppdbBaru = (int)((clone $qPpdb)->andWhere(['status_pendaftaran' => 'Baru'])->count());
        $ppdbCadangan = (int)((clone $qPpdb)->andWhere(['not in', 'status_pendaftaran', ['Diterima', 'Baru']])->count());

        // 🔴 7. LIVE FEED: 5 ABSENSI & PEMBAYARAN TERAKHIR
        $queryRecentAbsensi = \common\models\Presensi::find()->orderBy(['id' => SORT_DESC])->limit(5);
        if ($unitId !== null && $role !== 'superadmin' && $role !== '1' && $role !== 'admin') {
            $queryRecentAbsensi->joinWith('sesi')->andWhere(['sesi_absensi.unit_id' => $unitId]);
        }
        $recentAbsensi = $queryRecentAbsensi->all();

        $queryRecentBayar = \common\models\Pembayaran::find()->orderBy(['id' => SORT_DESC])->limit(5);
        if ($unitId !== null && $role !== 'superadmin' && $role !== '1' && $role !== 'admin') {
            $queryRecentBayar->joinWith(['tagihan.santri'])->andWhere(['santri.unit_id' => $unitId]);
        }
        $recentPembayaran = $queryRecentBayar->all();

        // 📈 8. TREND KEDISIPLINAN & ARUS KAS (6 BULAN TERAKHIR)
        $bulanIndo = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        $monthlyData = [];
        $monthlyFinance = [];
        for ($i = 5; $i >= 0; $i--) {
            $time = strtotime("-$i months", strtotime(date('Y-m-01')));
            $key = date('Y-m', $time);
            $lbl = $bulanIndo[(int)date('n', $time)];
            $monthlyData[$key] = [
                'label' => $lbl,
                'total' => 0,
                'hadir' => 0,
                'persen' => 0,
            ];
            $monthlyFinance[$key] = [
                'label' => $lbl,
                'masuk' => 0,
                'keluar' => 0,
            ];
        }

        $startDate = date('Y-m-01 00:00:00', strtotime('-5 months', strtotime(date('Y-m-01'))));
        $endDate = date('Y-m-t 23:59:59');

        $dbDriver = Yii::$app->db->driverName;
        $monthExprScan = ($dbDriver === 'pgsql') 
            ? "TO_CHAR(p.waktu_scan, 'YYYY-MM')" 
            : "DATE_FORMAT(p.waktu_scan, '%Y-%m')";

        try {
            $queryTrend = (new \yii\db\Query())
                ->select([
                    'periode' => new \yii\db\Expression($monthExprScan),
                    'total' => 'COUNT(p.id)',
                    'hadir' => new \yii\db\Expression("SUM(CASE WHEN p.status_kehadiran IN ('Hadir', 'H') THEN 1 ELSE 0 END)"),
                ])
                ->from(['p' => 'presensi'])
                ->where(['and',
                    ['>=', 'p.waktu_scan', $startDate],
                    ['<=', 'p.waktu_scan', $endDate],
                ])
                ->groupBy([new \yii\db\Expression($monthExprScan)]);

            if ($unitId !== null && $role !== 'superadmin' && $role !== '1' && $role !== 'admin') {
                $queryTrend->innerJoin(['s' => 'sesi_absensi'], 'p.sesi_id = s.id')
                           ->andWhere(['s.unit_id' => $unitId]);
            }

            $trendRows = $queryTrend->all();
            foreach ($trendRows as $row) {
                $p = $row['periode'];
                if (isset($monthlyData[$p])) {
                    $tot = (int)$row['total'];
                    $had = (int)$row['hadir'];
                    $monthlyData[$p]['total'] = $tot;
                    $monthlyData[$p]['hadir'] = $had;
                    $monthlyData[$p]['persen'] = $tot > 0 ? (int)round(($had / $tot) * 100) : 0;
                }
            }
        } catch (\Exception $e) {
            Yii::error('Dashboard Trend Kehadiran Query Error: ' . $e->getMessage(), __METHOD__);
        }

        // Arus Kas Bulanan (Pemasukan vs Pengeluaran)
        $mExprBayar = ($dbDriver === 'pgsql') ? "TO_CHAR(b.waktu_bayar, 'YYYY-MM')" : "DATE_FORMAT(b.waktu_bayar, '%Y-%m')";
        $mExprKeluar = ($dbDriver === 'pgsql') ? "TO_CHAR(tanggal, 'YYYY-MM')" : "DATE_FORMAT(tanggal, '%Y-%m')";

        try {
            $qBayarBulanan = (new \yii\db\Query())
                ->select(['periode' => new \yii\db\Expression($mExprBayar), 'total' => 'SUM(b.nominal_bayar)'])
                ->from(['b' => 'pembayaran'])
                ->where(['and', ['b.status_transaksi' => 'Success'], ['>=', 'b.waktu_bayar', $startDate], ['<=', 'b.waktu_bayar', $endDate]])
                ->groupBy([new \yii\db\Expression($mExprBayar)]);

            if ($unitId !== null && $role !== 'superadmin' && $role !== '1' && $role !== 'admin') {
                $qBayarBulanan->innerJoin(['t' => 'tagihan'], 'b.tagihan_id = t.id')
                              ->innerJoin(['s' => 'santri'], 't.santri_id = s.id')
                              ->andWhere(['s.unit_id' => $unitId]);
            }

            foreach ($qBayarBulanan->all() as $r) {
                if (isset($monthlyFinance[$r['periode']])) {
                    $monthlyFinance[$r['periode']]['masuk'] = (float)$r['total'];
                }
            }

            $qKeluarBulanan = (new \yii\db\Query())
                ->select(['periode' => new \yii\db\Expression($mExprKeluar), 'total' => 'SUM(nominal)'])
                ->from('pengeluaran_kas')
                ->where(['and', ['>=', 'tanggal', date('Y-m-01', strtotime($startDate))], ['<=', 'tanggal', date('Y-m-t', strtotime($endDate))]])
                ->groupBy([new \yii\db\Expression($mExprKeluar)]);

            if ($kategoriUnitFilter !== null) {
                $qKeluarBulanan->andWhere(['kategori_unit' => $kategoriUnitFilter]);
            }

            foreach ($qKeluarBulanan->all() as $r) {
                if (isset($monthlyFinance[$r['periode']])) {
                    $monthlyFinance[$r['periode']]['keluar'] = (float)$r['total'];
                }
            }
        } catch (\Exception $e) {
            Yii::error('Dashboard Trend Finance Query Error: ' . $e->getMessage(), __METHOD__);
        }

        $labelBulanDisiplin = [];
        $dataDisiplin = [];
        $labelBulanFinance = [];
        $dataPemasukanBulan = [];
        $dataPengeluaranBulan = [];

        foreach ($monthlyData as $m) {
            $labelBulanDisiplin[] = $m['label'];
            $dataDisiplin[] = $m['persen'];
        }

        foreach ($monthlyFinance as $mf) {
            $labelBulanFinance[] = $mf['label'];
            $dataPemasukanBulan[] = $mf['masuk'];
            $dataPengeluaranBulan[] = $mf['keluar'];
        }

        $unit = \common\models\UnitPendidikan::findOne($unitId);
        $namaUnitTampil = $unit ? 'Unit ' . $unit->nama_unit : 'Pusat PP. Darul Hikmah Kyai Abdan';
        $roleTampil = ucwords(str_replace('_', ' ', $user->role));

        // Dual Role-Scoped Yearly Enrollment Analytics (Masuk Pondok vs Masuk Sekolah) & Scoped Demografi Wilayah
        $yearlyAnalytics = $this->buildYearlyEnrollmentAnalytics($user, $unitId, $role);
        $wilayahDemografi = $this->buildWilayahDemografi($user, $unitId, $role, $totalSantri);

        return $this->render('index', [
            // Master Statistics
            'totalSantri' => $totalSantri,
            'totalGuru' => $totalGuru,
            'totalKelas' => $totalKelas,
            'totalMapel' => $totalMapel,
            'totalKamar' => $totalKamar,
            'kapasitasKamar' => $kapasitasKamar,

            // Demografi Santri
            'santriPutra' => $santriPutra,
            'santriPutri' => $santriPutri,
            'santriMukim' => $santriMukim,
            'santriNonMukim' => $santriNonMukim,
            'sebaranUnit' => $sebaranUnit,

            // Keuangan & SPP
            'totalNominalTagihan' => $totalNominalTagihan,
            'totalNominalLunas' => $totalNominalLunas,
            'totalNominalBelum' => $totalNominalBelum,
            'countTagihanLunas' => $countTagihanLunas,
            'countTagihanBelum' => $countTagihanBelum,
            'persenKepatuhanTagihan' => $persenKepatuhanTagihan,
            'totalBayarBulanIni' => $totalBayarBulanIni,
            'totalBayarSemua' => $totalBayarSemua,
            'totalPengeluaranBulanIni' => $totalPengeluaranBulanIni,
            'totalPengeluaranSemua' => $totalPengeluaranSemua,
            'saldoKasBersih' => $saldoKasBersih,
            'totalSaldoUangSaku' => $totalSaldoUangSaku,
            'jajanKantinHariIni' => $jajanKantinHariIni,

            // Kamtib & Keamanan
            'totalSedangPulang' => $totalSedangPulang,
            'totalTerlambatPulang' => $totalTerlambatPulang,
            'harusKembaliHariIni' => $harusKembaliHariIni,
            'recentSantriPulang' => $recentSantriPulang,
            'totalPelanggaranBulanIni' => $totalPelanggaranBulanIni,
            'totalPelanggaranSemua' => $totalPelanggaranSemua,
            'totalPoinPelanggaran' => $totalPoinPelanggaran,
            'pelanggaranDalamProses' => $pelanggaranDalamProses,
            'recentPelanggaran' => $recentPelanggaran,
            'totalSantriSakit' => $totalSantriSakit,
            'totalSantriHaid' => $totalSantriHaid,
            'totalSambanganHariIni' => $totalSambanganHariIni,

            // Akademik & PPDB
            'absenHadirHariIni' => $absenHadirHariIni,
            'absenSakitHariIni' => $absenSakitHariIni,
            'absenIzinHariIni' => $absenIzinHariIni,
            'absenAlpaHariIni' => $absenAlpaHariIni,
            'totalAbsenHariIni' => $totalAbsenHariIni,
            'persenHadirHariIni' => $persenHadirHariIni,
            'totalModulAjar' => $totalModulAjar,
            'totalSoalUjian' => $totalSoalUjian,
            'soalTerverifikasi' => $soalTerverifikasi,
            'totalPpdb' => $totalPpdb,
            'ppdbDiterima' => $ppdbDiterima,
            'ppdbBaru' => $ppdbBaru,
            'ppdbCadangan' => $ppdbCadangan,

            // Live Feeds
            'recentAbsensi' => $recentAbsensi,
            'recentPembayaran' => $recentPembayaran,

            // Charts
            'labelBulanDisiplin' => \yii\helpers\Json::htmlEncode($labelBulanDisiplin),
            'dataDisiplin' => \yii\helpers\Json::htmlEncode($dataDisiplin),
            'labelBulanFinance' => \yii\helpers\Json::htmlEncode($labelBulanFinance),
            'dataPemasukanBulan' => \yii\helpers\Json::htmlEncode($dataPemasukanBulan),
            'dataPengeluaranBulan' => \yii\helpers\Json::htmlEncode($dataPengeluaranBulan),

            // Dual Yearly Enrollment Analytics (Role-Scoped)
            'canSeePondokAnalytics' => $yearlyAnalytics['canSeePondok'],
            'canSeeSekolahAnalytics' => $yearlyAnalytics['canSeeSekolah'],
            'pondokMasukLabels' => $yearlyAnalytics['pondokLabels'],
            'pondokMasukData' => $yearlyAnalytics['pondokData'],
            'pondokMasukTotal' => $yearlyAnalytics['pondokTotal'],
            'sekolahMasukLabels' => $yearlyAnalytics['sekolahLabels'],
            'sekolahMasukData' => $yearlyAnalytics['sekolahData'],
            'sekolahMasukTotal' => $yearlyAnalytics['sekolahTotal'],
            'sekolahUnitScopeLabel' => $yearlyAnalytics['sekolahUnitScopeLabel'],
            'sekolahUnitBreakdown' => $yearlyAnalytics['sekolahUnitBreakdown'],

            // Demografi Wilayah (Role-Scoped)
            'wilayahLabels' => $wilayahDemografi['labels'],
            'wilayahData' => $wilayahDemografi['data'],

            'roleNameTampil' => ($role === 'admin' || $role === '1' || $role === 'superadmin') ? 'Super Administrator' : $roleTampil,
            'unitName' => $namaUnitTampil,
        ]);
    }

    /**
     * Membangun 2 Analitik Tahunan Santri Baru dengan isolasi Role & Unit:
     * 1) Masuk Pondok per Tahun -> berdasarkan `santri.tanggal_masuk` (khusus santri mukim/pondok)
     * 2) Masuk Sekolah per Tahun -> berdasarkan `santri.tahun_masuk_sekolah` UNION `santri_riwayat_pendidikan`
     *    (terintegrasi PPDB & Kelanjutan Pendidikan, deduplikasi per santri+unit+tahun).
     */
    protected function buildYearlyEnrollmentAnalytics(User $user, ?int $unitId, string $role): array
    {
        $roleLower = strtolower(trim($role));
        $isSuperAdmin = ($user->isSuperAdmin() || $roleLower === 'superadmin' || $roleLower === 'admin' || $roleLower === '1');
        $isPengasuh = ($user->isPengasuh() || $roleLower === 'pengasuh');
        $pesantrenUnitId = User::resolvePesantrenUnitId();
        $isAdminMadin = (!$isSuperAdmin && !$isPengasuh && (
            $roleLower === 'admin_3'
            || $roleLower === 'admin_madin'
            || $roleLower === 'admin_pondok'
            || ($unitId !== null && (int)$unitId === $pesantrenUnitId)
        ));
        $isAdminFormal = (!$isSuperAdmin && !$isPengasuh && !$isAdminMadin && $unitId !== null && (int)$unitId > 0);

        $allowPesantren = !Yii::$app->has('tenantManager') || Yii::$app->tenantManager->allowsPesantrenFeatures();
        $allowSekolah = !Yii::$app->has('tenantManager') || Yii::$app->tenantManager->allowsSekolahFeatures();

        $canSeePondok = ($isSuperAdmin || $isPengasuh || $isAdminMadin) && $allowPesantren;
        $canSeeSekolah = ($isSuperAdmin || $isPengasuh || $isAdminFormal) && $allowSekolah;

        $db = Yii::$app->db;
        $dbDriver = $db->driverName;
        $santriSchema = $db->getTableSchema('santri');
        $riwayatSchema = $db->getTableSchema('santri_riwayat_pendidikan');

        $pondokLabels = [];
        $pondokData = [];
        $pondokTotal = 0;

        // 1. ANALITIK SANTRI BARU MASUK PONDOK PER TAHUN (berdasarkan santri.tanggal_masuk)
        if ($canSeePondok && $santriSchema !== null && isset($santriSchema->columns['tanggal_masuk'])) {
            $yearExpr = ($dbDriver === 'pgsql')
                ? "EXTRACT(YEAR FROM tanggal_masuk)::int"
                : "YEAR(tanggal_masuk)";
            try {
                $rowsPondok = $db->createCommand("
                    SELECT {$yearExpr} AS tahun, COUNT(DISTINCT id) AS total
                    FROM santri
                    WHERE tanggal_masuk IS NOT NULL
                      AND (status_mukim IS NULL OR TRIM(status_mukim) = '' OR LOWER(TRIM(status_mukim)) <> 'non-mukim')
                    GROUP BY {$yearExpr}
                    ORDER BY tahun ASC
                ")->queryAll();

                if (count($rowsPondok) > 8) {
                    $rowsPondok = array_slice($rowsPondok, -8);
                }
                foreach ($rowsPondok as $r) {
                    $yr = (int)$r['tahun'];
                    if ($yr >= 1990 && $yr <= 2100) {
                        $pondokLabels[] = (string)$yr;
                        $cnt = (int)$r['total'];
                        $pondokData[] = $cnt;
                        $pondokTotal += $cnt;
                    }
                }
            } catch (\Throwable $e) {
                Yii::error('Dashboard Pondok Yearly Analytics Error: ' . $e->getMessage(), __METHOD__);
            }
        }

        // 2. ANALITIK SISWA BARU MASUK SEKOLAH PER TAHUN (santri.tahun_masuk_sekolah UNION santri_riwayat_pendidikan)
        $sekolahLabels = [];
        $sekolahData = [];
        $sekolahTotal = 0;
        $sekolahUnitBreakdown = [];
        $sekolahUnitScopeLabel = 'Seluruh Unit Sekolah Formal';

        if ($isAdminFormal) {
            $uObj = \common\models\UnitPendidikan::findOne((int)$unitId);
            $sekolahUnitScopeLabel = $uObj ? $uObj->nama_unit : ('Unit #' . (int)$unitId);
        }

        if ($canSeeSekolah && $santriSchema !== null && isset($santriSchema->columns['tahun_masuk_sekolah'])) {
            $params = [':pesantrenId' => $pesantrenUnitId];
            $unitFilterS = '';
            $unitFilterR = '';
            if ($isAdminFormal) {
                $unitFilterS = ' AND s.unit_id = :targetUnitId';
                $unitFilterR = ' AND r.unit_id = :targetUnitId';
                $params[':targetUnitId'] = (int)$unitId;
            }

            $hasRiwayat = ($riwayatSchema !== null);
            $hasRiwayatTahunCol = ($hasRiwayat && isset($riwayatSchema->columns['tahun_masuk_sekolah']));

            if ($dbDriver === 'pgsql') {
                $unionSql = "
                    SELECT s.id AS santri_id, s.unit_id, s.tahun_masuk_sekolah::int AS tahun
                    FROM santri s
                    WHERE s.unit_id IS NOT NULL
                      AND s.unit_id <> :pesantrenId
                      AND s.tahun_masuk_sekolah IS NOT NULL
                      {$unitFilterS}
                ";
                if ($hasRiwayat) {
                    $riwayatYearExpr = $hasRiwayatTahunCol
                        ? "COALESCE(r.tahun_masuk_sekolah::int, CASE WHEN r.tahun_ajaran ~ '^[0-9]{4}' THEN SUBSTRING(r.tahun_ajaran FROM 1 FOR 4)::int ELSE NULL END)"
                        : "CASE WHEN r.tahun_ajaran ~ '^[0-9]{4}' THEN SUBSTRING(r.tahun_ajaran FROM 1 FOR 4)::int ELSE NULL END";
                    $unionSql .= "
                        UNION
                        SELECT r.santri_id, r.unit_id, {$riwayatYearExpr} AS tahun
                        FROM santri_riwayat_pendidikan r
                        WHERE r.unit_id IS NOT NULL
                          AND r.unit_id <> :pesantrenId
                          {$unitFilterR}
                    ";
                }
            } else {
                $unionSql = "
                    SELECT s.id AS santri_id, s.unit_id, CAST(s.tahun_masuk_sekolah AS SIGNED) AS tahun
                    FROM santri s
                    WHERE s.unit_id IS NOT NULL
                      AND s.unit_id <> :pesantrenId
                      AND s.tahun_masuk_sekolah IS NOT NULL
                      {$unitFilterS}
                ";
                if ($hasRiwayat) {
                    $riwayatYearExpr = $hasRiwayatTahunCol
                        ? "COALESCE(CAST(r.tahun_masuk_sekolah AS SIGNED), CAST(LEFT(r.tahun_ajaran, 4) AS SIGNED))"
                        : "CAST(LEFT(r.tahun_ajaran, 4) AS SIGNED)";
                    $unionSql .= "
                        UNION
                        SELECT r.santri_id, r.unit_id, {$riwayatYearExpr} AS tahun
                        FROM santri_riwayat_pendidikan r
                        WHERE r.unit_id IS NOT NULL
                          AND r.unit_id <> :pesantrenId
                          {$unitFilterR}
                    ";
                }
            }

            try {
                $rowsSekolah = $db->createCommand("
                    SELECT tahun, COUNT(*) AS total
                    FROM ({$unionSql}) AS sekolah_entrants
                    WHERE tahun IS NOT NULL AND tahun BETWEEN 1990 AND 2100
                    GROUP BY tahun
                    ORDER BY tahun ASC
                ", $params)->queryAll();

                if (count($rowsSekolah) > 8) {
                    $rowsSekolah = array_slice($rowsSekolah, -8);
                }
                foreach ($rowsSekolah as $r) {
                    $yr = (int)$r['tahun'];
                    $cnt = (int)$r['total'];
                    $sekolahLabels[] = (string)$yr;
                    $sekolahData[] = $cnt;
                    $sekolahTotal += $cnt;
                }

                // Breakdown per unit (hanya untuk Super Admin / Pengasuh)
                if ($isSuperAdmin || $isPengasuh) {
                    $sekolahUnitBreakdown = $db->createCommand("
                        SELECT u.nama_unit, COUNT(*) AS total
                        FROM ({$unionSql}) AS se
                        INNER JOIN unit_pendidikan u ON u.id = se.unit_id
                        WHERE se.tahun IS NOT NULL AND se.tahun BETWEEN 1990 AND 2100
                        GROUP BY u.id, u.nama_unit
                        ORDER BY total DESC
                    ", $params)->queryAll();
                }
            } catch (\Throwable $e) {
                Yii::error('Dashboard Sekolah Yearly Analytics Error: ' . $e->getMessage(), __METHOD__);
            }
        }

        return [
            'canSeePondok' => $canSeePondok,
            'canSeeSekolah' => $canSeeSekolah,
            'pondokLabels' => $pondokLabels,
            'pondokData' => $pondokData,
            'pondokTotal' => $pondokTotal,
            'sekolahLabels' => $sekolahLabels,
            'sekolahData' => $sekolahData,
            'sekolahTotal' => $sekolahTotal,
            'sekolahUnitScopeLabel' => $sekolahUnitScopeLabel,
            'sekolahUnitBreakdown' => $sekolahUnitBreakdown,
        ];
    }

    /**
     * Demografi asal wilayah santri yang terisolasi sesuai role & unit pengguna.
     */
    protected function buildWilayahDemografi(User $user, ?int $unitId, string $role, int $fallbackTotal = 0): array
    {
        $db = Yii::$app->db;
        $schemaSantri = $db->getTableSchema('santri');
        $kolomWilayah = null;
        foreach (['provinsi', 'kota_kabupaten', 'kabupaten', 'kota', 'alamat_lengkap', 'alamat'] as $cand) {
            if ($schemaSantri !== null && isset($schemaSantri->columns[$cand])) {
                $kolomWilayah = $cand;
                break;
            }
        }

        $labels = [];
        $data = [];
        if ($kolomWilayah !== null) {
            $roleLower = strtolower(trim($role));
            $isSuperAdmin = ($user->isSuperAdmin() || $roleLower === 'superadmin' || $roleLower === 'admin' || $roleLower === '1');
            $pesantrenUnitId = User::resolvePesantrenUnitId();
            $isAdminMadin = (!$isSuperAdmin && ($roleLower === 'admin_3' || $roleLower === 'admin_madin' || $roleLower === 'admin_pondok' || ($unitId !== null && (int)$unitId === $pesantrenUnitId)));

            try {
                $q = (new \yii\db\Query())
                    ->select(["{$kolomWilayah} AS label", 'COUNT(id) AS total'])
                    ->from('santri')
                    ->where(['status_aktif' => 1])
                    ->andWhere(['is not', $kolomWilayah, null])
                    ->andWhere(['!=', $kolomWilayah, ''])
                    ->groupBy([$kolomWilayah])
                    ->orderBy(['total' => SORT_DESC])
                    ->limit(6);

                if (!$isSuperAdmin) {
                    if ($isAdminMadin) {
                        $q->andWhere(['or', ['status_mukim' => null], ['!=', 'status_mukim', 'Non-Mukim'], ['is not', 'kelas_madin_id', null]]);
                    } elseif ($unitId !== null && (int)$unitId > 0) {
                        $q->andWhere(['unit_id' => (int)$unitId]);
                    }
                }

                foreach ($q->all() as $w) {
                    $labels[] = (string)$w['label'];
                    $data[] = (int)$w['total'];
                }
            } catch (\Throwable $e) {
                Yii::error('Dashboard Wilayah Query Error: ' . $e->getMessage(), __METHOD__);
            }
        }

        if (empty($labels)) {
            $labels = ['Belum Ada Data Wilayah'];
            $data = [$fallbackTotal];
        }

        return ['labels' => $labels, 'data' => $data];
    }
  public function actionLogin()
    {
        // Pastikan tabel sistem baru telah dibuat secara otomatis
        \common\models\InternalChat::ensureTableSchema();
        \common\models\PesanPengaduan::ensureTableSchema();
        \common\models\SantriSakit::ensureSchema();
        \common\models\Kantin::ensureSchema();

        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $this->layout = 'blank';

        $model = new \common\models\LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            // HIGH-02: Bind authenticated session explicitly to the active tenant
            if (Yii::$app->has('tenantManager') && ($activeTenant = Yii::$app->tenantManager->getActiveTenant())) {
                Yii::$app->session->set('__auth_tenant_code', $activeTenant->code);
                Yii::$app->session->set('__auth_tenant_id', $activeTenant->id);
            }

            $user = Yii::$app->user->identity;
            $roleLower = strtolower((string)($user->role ?? ''));
            $roleLabel = 'Pengguna SIAKAD';
            if ($roleLower === 'pengasuh') {
                $roleLabel = 'Pengasuh / Pimpinan (VIP)';
            } elseif (in_array($roleLower, ['admin', '1', 'superadmin'], true)) {
                $roleLabel = 'Super Admin';
            } elseif (strpos($roleLower, 'bendahara') !== false) {
                $roleLabel = 'Bendahara';
            } elseif (strpos($roleLower, 'admin_') === 0) {
                $roleLabel = 'Admin Unit';
            } elseif ($roleLower === 'guru') {
                $roleLabel = 'Ustadz / Guru';
            } elseif ($roleLower === 'kasir') {
                $roleLabel = 'Kasir Kantin';
            } elseif ($roleLower === 'wali' || $roleLower === 'santri' || $roleLower === '') {
                $roleLabel = 'Wali Santri';
            } elseif (in_array($roleLower, ['keamanan', 'petugas_keamanan', 'kamtib'], true)) {
                $roleLabel = 'Keamanan & Kamtib';
            } elseif ($roleLower === 'dapur') {
                $roleLabel = 'Petugas Dapur';
            } elseif (in_array($roleLower, ['petugas_asrama', 'piket_asrama'], true)) {
                $roleLabel = 'Petugas Asrama';
            } elseif ($roleLower === 'editor_web') {
                $roleLabel = 'Editor Website';
            }

            // Trigger one-time smooth post-login loading & unveil animation
            Yii::$app->session->set('_post_login_splash', [
                'username' => $user ? $user->username : 'Pengguna',
                'role_label' => $roleLabel,
            ]);

            // ========================================================
            // PENGATUR LALU LINTAS CERDAS SETELAH LOGIN
            // ========================================================
            
            // Jika yang login adalah Pengasuh, langsung arahkan ke Dashboard VIP
            if ($roleLower === 'pengasuh') {
                return $this->redirect(['/site/pengasuh']);
            }
            // Jika yang login adalah Guru, lempar ke Portal Guru
            if ($user->role === 'guru') {
                return $this->redirect(['sesi-absensi/portal-guru']);
            }
            // Jika yang login adalah Wali Santri / Santri, lempar ke Dashboard Wali
            elseif ($user->role === 'wali' || $user->role === 'santri') {
                return $this->redirect(['walisantri/dashboard']);
            }
            // 🌟 TAMBAHKAN LOGIKA REDIRECT INI 🌟
            $role = Yii::$app->user->identity->role ?? '';
            
            if ($role === 'kasir') {
                // Kalau kasir, langsung buka mesin kasir!
                return $this->redirect(['riwayat-uang-saku/create']);
            } elseif ($role === '' || $role === 'wali' || $role === 'santri') {
                // Biarkan alur lama untuk wali santri tetap jalan
                return $this->redirect(['walisantri/dashboard']);
            }
            // Selain itu (Superadmin / Admin Unit), masuk ke Dashboard Utama
            return $this->goBack();
            // ========================================================
        }

        $model->password = '';
        return $this->render('login', [
            'model' => $model,
        ]);
    }

    public function actionLogout()
    {
        Yii::$app->session->remove('__auth_tenant_code');
        Yii::$app->session->remove('__auth_tenant_id');
        Yii::$app->user->logout();
        return $this->goHome();
    }

    // =======================================================
    // FUNGSI SEMENTARA UNTUK MEMBUAT SUPER ADMIN PERTAMA KALI
    // =======================================================
    // =======================================================
    // AKSI INITIAL SETUP DINONAKTIFKAN DEMI KEAMANAN
    // =======================================================
    public function actionBuatAdmin()
    {
        throw new \yii\web\NotFoundHttpException('Fitur inisialisasi akun ini telah dinonaktifkan secara permanen demi keamanan.');
    }

    public function actionBuatAkunGuru()
    {
        throw new \yii\web\NotFoundHttpException('Fitur inisialisasi akun ini telah dinonaktifkan secara permanen demi keamanan.');
    }

    public function actionBuatAkunAsrama()
    {
        throw new \yii\web\NotFoundHttpException('Fitur inisialisasi akun ini telah dinonaktifkan secara permanen demi keamanan.');
    }

    public function actionBuatAkunKeamanan()
    {
        throw new \yii\web\NotFoundHttpException('Fitur inisialisasi akun ini telah dinonaktifkan secara permanen demi keamanan.');
    }

    // =========================================================
    // FITUR KELOLA PROFIL & UPLOAD LOGO LEMBAGA
    // =========================================================
    public function actionProfile()
    {
        $id = Yii::$app->user->id;
        $model = User::findOne($id);
        if (!$model) {
            throw new \yii\web\NotFoundHttpException('Akun pengguna tidak ditemukan.');
        }

        // Snapshot field sensitif yang DILARANG diubah lewat form profil (SEC-01)
        $origRole = $model->role;
        $origStatus = $model->status;
        $origUnitId = $model->unit_id;
        $origGuruId = $model->guru_id;
        $origUsername = $model->username;
        $oldFoto = $model->foto;

        $model->scenario = User::SCENARIO_PROFILE;

        if ($model->load(Yii::$app->request->post())) {
            // Kunci ulang field sensitif agar mustahil diubah lewat mass-assignment
            $model->role = $origRole;
            $model->status = $origStatus;
            $model->unit_id = $origUnitId;
            $model->guru_id = $origGuruId;
            $model->username = $origUsername;

            $post = Yii::$app->request->post();

            // 1. Validasi & proses ganti password (jika diisi) - MED-03: wajib verifikasi current_password
            $newPassword = trim((string)($post['new_password'] ?? $model->new_password ?? ''));
            if ($newPassword !== '') {
                $currentPassword = (string)($post['current_password'] ?? '');
                if ($currentPassword === '' || !$model->validatePassword($currentPassword)) {
                    Yii::$app->session->setFlash('error', '❌ Password saat ini salah atau belum diisi.');
                    return $this->render('profile', ['model' => $model]);
                }
                if (mb_strlen($newPassword) < 8) {
                    Yii::$app->session->setFlash('error', '❌ Password baru minimal harus terdiri dari 8 karakter.');
                    return $this->render('profile', ['model' => $model]);
                }
                $model->new_password = $newPassword;
            } else {
                $model->new_password = null;
            }

            // 2. Tangkap & validasi file foto/logo yang diunggah
            $file = UploadedFile::getInstance($model, 'foto');
            $newFotoSaved = false;
            $savedFileName = null;

            if ($file) {
                $validation = SecurityHelper::validateUpload(
                    $file,
                    ['jpg', 'jpeg', 'png', 'webp'],
                    SecurityHelper::imageMimes(),
                    2 * 1024 * 1024
                );
                if (!$validation['valid']) {
                    Yii::$app->session->setFlash('error', '❌ ' . Html::encode($validation['error']));
                    return $this->render('profile', ['model' => $model]);
                }

                $fileName = SecurityHelper::generateSafeFileName('logo_admin_' . $id, $validation['ext']);
                $pathDir = Yii::getAlias('@webroot/uploads/profile');
                if (!is_dir($pathDir)) {
                    \yii\helpers\FileHelper::createDirectory($pathDir, 0755, true);
                }
                $path = $pathDir . DIRECTORY_SEPARATOR . $fileName;

                if (!$file->saveAs($path)) {
                    Yii::$app->session->setFlash('error', '❌ Gagal menyimpan file foto profil.');
                    return $this->render('profile', ['model' => $model]);
                }

                $model->foto = $fileName;
                $newFotoSaved = true;
                $savedFileName = $fileName;
            } else {
                $model->foto = $oldFoto;
            }

            // 3. Validasi model terlebih dahulu sebelum hashing password & penyimpanan
            if (!$model->validate()) {
                if ($newFotoSaved && $savedFileName) {
                    SecurityHelper::safeUnlink([Yii::getAlias('@webroot/uploads/profile')], $savedFileName);
                    $model->foto = $oldFoto;
                }
                $firstErr = $model->getFirstErrors();
                Yii::$app->session->setFlash('error', '❌ ' . Html::encode(reset($firstErr) ?: 'Data profil tidak valid.'));
                return $this->render('profile', ['model' => $model]);
            }

            if ($newPassword !== '') {
                $model->setPassword($newPassword);
                $model->generateAuthKey();
            }

            if ($model->save(true)) {
                if ($newFotoSaved && $savedFileName) {
                    $pathDir = Yii::getAlias('@webroot/uploads/profile');
                    $path = $pathDir . DIRECTORY_SEPARATOR . $savedFileName;

                    // Salin ke frontend/web/uploads/cms & simpan path relatif di wp_postmeta (SEC-38)
                    if ($model->isSuperAdmin() || $model->isEditorWeb()) {
                        $frontendCmsDir = dirname(Yii::getAlias('@backend')) . DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'cms';
                        if (!is_dir($frontendCmsDir)) {
                            \yii\helpers\FileHelper::createDirectory($frontendCmsDir, 0755, true);
                        }
                        @copy($path, $frontendCmsDir . DIRECTORY_SEPARATOR . $savedFileName);

                        try {
                            $db = Yii::$app->db;
                            $post = $db->createCommand("SELECT id FROM wp_posts WHERE post_name = 'pengaturan-landing-page' AND post_type = 'page' ORDER BY id DESC LIMIT 1")->queryOne();
                            $pId = $post['id'] ?? null;
                            if (!$pId) {
                                $now = date('Y-m-d H:i:s');
                                $db->createCommand("INSERT INTO wp_posts (post_author, post_date, post_date_gmt, post_content, post_title, post_excerpt, post_status, comment_status, ping_status, post_password, post_name, to_ping, pinged, post_modified, post_modified_gmt, post_content_filtered, post_parent, guid, menu_order, post_type, post_mime_type, comment_count)
                                    VALUES (1, :now, :now, '', 'Pengaturan Beranda (Landing Page)', '', 'publish', 'closed', 'closed', '', 'pengaturan-landing-page', '', '', :now, :now, '', 0, '', 0, 'page', '', 0)", [':now' => $now])->execute();
                                $pId = $db->getLastInsertID('wp_posts_id_seq');
                            }
                            if ($pId) {
                                $metaVal = '/uploads/cms/' . $savedFileName;
                                $existMeta = $db->createCommand("SELECT meta_id FROM wp_postmeta WHERE post_id = :pid AND meta_key = 'logo_pesantren'", [':pid' => $pId])->queryScalar();
                                if ($existMeta) {
                                    $db->createCommand("UPDATE wp_postmeta SET meta_value = :v WHERE meta_id = :mid", [':v' => $metaVal, ':mid' => $existMeta])->execute();
                                } else {
                                    $db->createCommand("INSERT INTO wp_postmeta (post_id, meta_key, meta_value) VALUES (:pid, 'logo_pesantren', :v)", [':pid' => $pId, ':v' => $metaVal])->execute();
                                }
                            }
                        } catch (\Throwable $e) {
                            Yii::error('Gagal sinkronisasi logo ke wp_postmeta: ' . $e->getMessage(), __METHOD__);
                        }
                    }

                    if ($oldFoto && $oldFoto !== $savedFileName) {
                        SecurityHelper::safeUnlink([$pathDir], $oldFoto);
                    }
                }

                Yii::$app->session->setFlash('success', 'Profil dan Logo Lembaga berhasil diperbarui!');
                return $this->refresh();
            } else {
                Yii::$app->session->setFlash('error', 'Gagal memperbarui profil.');
            }
        }

        return $this->render('profile', [
            'model' => $model,
        ]);
    }
    public function actionPengasuh()
    {
        $hariIni = date('Y-m-d');
        $hariIniStart = $hariIni . ' 00:00:00';
        $besokStart = date('Y-m-d 00:00:00', strtotime('+1 day'));
        $bulanStart = date('Y-m-01 00:00:00');
        $bulanDepanStart = date('Y-m-01 00:00:00', strtotime('first day of next month'));

        // 1. Santri & Demografi
        $totalSantri = \common\models\Santri::find()->where(['status_aktif' => 1])->count();
        $santriPutra = \common\models\Santri::find()->where(['status_aktif' => 1])->andWhere(['or', ['jenis_kelamin' => 'L'], ['jenis_kelamin' => 'Laki-laki']])->count();
        $santriPutri = \common\models\Santri::find()->where(['status_aktif' => 1])->andWhere(['or', ['jenis_kelamin' => 'P'], ['jenis_kelamin' => 'Perempuan']])->count();
        $santriMukim = \common\models\Santri::find()
            ->where(['status_aktif' => 1])
            ->andWhere(['or', ['status_mukim' => null], ['!=', 'status_mukim', 'Non-Mukim']])
            ->count();
        $santriNonMukim = \common\models\Santri::find()->where(['status_aktif' => 1, 'status_mukim' => 'Non-Mukim'])->count();
        $pctMukim = $totalSantri > 0 ? round(($santriMukim / $totalSantri) * 100) : 0;
        $pctNonMukim = $totalSantri > 0 ? (100 - $pctMukim) : 0;

        // 2. Guru & Akademik
        $totalGuru = \common\models\Guru::find()->where(['status_aktif' => 1])->count();
        $totalUnit = \common\models\UnitPendidikan::find()->count();
        $rasioSantriGuru = $totalGuru > 0 ? round($totalSantri / $totalGuru, 1) : 0;

        // 3. Keuangan & Dompet Digital Santri
        $totalUangSaku = \common\models\Santri::find()->where(['status_aktif' => 1])->sum('saldo_uang_saku') ?: 0;
        $uangMasukHariIni = \common\models\RiwayatUangSaku::find()
            ->where(['>=', 'created_at', $hariIniStart])
            ->andWhere(['<', 'created_at', $besokStart])
            ->andWhere(['jenis_transaksi' => 'Masuk'])
            ->sum('nominal') ?: 0;
        $uangKeluarHariIni = \common\models\RiwayatUangSaku::find()
            ->where(['>=', 'created_at', $hariIniStart])
            ->andWhere(['<', 'created_at', $besokStart])
            ->andWhere(['jenis_transaksi' => 'Keluar'])
            ->sum('nominal') ?: 0;
        $transaksiKantinHariIni = $uangKeluarHariIni;

        // 4. Tagihan & Kepatuhan SPP / Syahriah Bulan Ini
        $queryTagihanBulanan = \common\models\Tagihan::find()
            ->where(['>=', 'created_at', $bulanStart])
            ->andWhere(['<', 'created_at', $bulanDepanStart])
            ->andWhere(['not like', 'jenis_tagihan', 'Top-Up']);
        $tagihanLunas = (clone $queryTagihanBulanan)->andWhere(['status_tagihan' => 'Lunas'])->count();
        $tagihanBelum = (clone $queryTagihanBulanan)->andWhere(['!=', 'status_tagihan', 'Lunas'])->count();
        $totalTagihan = $tagihanLunas + $tagihanBelum;
        $pctLunas = $totalTagihan > 0 ? round(($tagihanLunas / $totalTagihan) * 100) : 0;
        $totalNominalTagihan = (clone $queryTagihanBulanan)->sum('nominal') ?: 0;
        $totalPembayaranBulanIni = \common\models\Pembayaran::find()
            ->where(['status_transaksi' => \common\models\Pembayaran::STATUS_TRANSAKSI_SUCCESS])
            ->andWhere(['>=', 'created_at', $bulanStart])
            ->andWhere(['<', 'created_at', $bulanDepanStart])
            ->sum('nominal_bayar') ?: 0;

        // 5. Presensi KBM Hari Ini
        $presensiHariIni = \common\models\Presensi::find()
            ->where(['>=', 'waktu_scan', $hariIniStart])
            ->andWhere(['<', 'waktu_scan', $besokStart]);
        $hadir = (clone $presensiHariIni)->andWhere(['in', 'status_kehadiran', ['Hadir', 'H']])->count();
        $sakit = (clone $presensiHariIni)->andWhere(['in', 'status_kehadiran', ['Sakit', 'S']])->count();
        $izin = (clone $presensiHariIni)->andWhere(['in', 'status_kehadiran', ['Izin', 'I']])->count();
        $alpa = (clone $presensiHariIni)->andWhere(['in', 'status_kehadiran', ['Alpa', 'Alfa', 'A']])->count();
        $totalAbsen = $hadir + $sakit + $izin + $alpa;
        $pctHadir = $totalAbsen > 0 ? round(($hadir / $totalAbsen) * 100) : 0;
        $pctSakit = $totalAbsen > 0 ? round(($sakit / $totalAbsen) * 100) : 0;
        $pctIzin = $totalAbsen > 0 ? round(($izin / $totalAbsen) * 100) : 0;
        $pctAlpa = $totalAbsen > 0 ? round(($alpa / $totalAbsen) * 100) : 0;

        // 6. Keasramaan, Kedisiplinan & Kamtib
        $santriPulangAktif = \common\models\SantriPulang::find()->where(['in', 'status', [\common\models\SantriPulang::STATUS_SEDANG_PULANG, \common\models\SantriPulang::STATUS_TERLAMBAT]])->count();
        $santriTerlambat = \common\models\SantriPulang::find()->where(['status' => \common\models\SantriPulang::STATUS_TERLAMBAT])->count();
        $santriSakitAktif = \common\models\SantriSakit::find()->where(['!=', 'status', \common\models\SantriSakit::STATUS_SEMBUH])->count();
        $kunjunganHariIni = \common\models\PenjengukanSantri::find()
            ->where(['>=', 'created_at', $hariIniStart])
            ->andWhere(['<', 'created_at', $besokStart])
            ->count();
        $pelanggaranBulanIni = \common\models\PelanggaranSantri::find()
            ->where(['>=', 'created_at', $bulanStart])
            ->andWhere(['<', 'created_at', $bulanDepanStart])
            ->count();
        $pelanggaranDipanggilPengasuh = \common\models\PelanggaranSantri::find()->where(['status_penyelesaian' => \common\models\PelanggaranSantri::STATUS_DIPANGGIL_PENGASUH])->count();

        // 7. Ambil 6 Aktivitas Jajan / Transaksi Terakhir
        $aktivitasTransaksi = \common\models\RiwayatUangSaku::find()
            ->orderBy(['created_at' => SORT_DESC])
            ->limit(6)
            ->all();

        // 8. Arus Kas Lembaga Bulan Ini (Pemasukan vs Pengeluaran & Surplus/Defisit)
        $bulanStartDate = date('Y-m-01');
        $bulanDepanDate = date('Y-m-01', strtotime('first day of next month'));
        $pemasukanEksternalBulanIni = (float)((new \yii\db\Query())->from('pemasukan_eksternal')
            ->where(['>=', 'tanggal', $bulanStartDate])->andWhere(['<', 'tanggal', $bulanDepanDate])->sum('nominal') ?: 0);
        $pengeluaranKasBulanIni = (float)((new \yii\db\Query())->from('pengeluaran_kas')
            ->where(['>=', 'tanggal', $bulanStartDate])->andWhere(['<', 'tanggal', $bulanDepanDate])->sum('nominal') ?: 0);
        $penggajianBulanIni = (float)((new \yii\db\Query())->from('penggajian')
            ->where(['>=', 'tanggal', $bulanStartDate])->andWhere(['<', 'tanggal', $bulanDepanDate])->sum('total_terima') ?: 0);
        $totalPemasukanBulanIni = (float)$totalPembayaranBulanIni + $pemasukanEksternalBulanIni;
        // Penggajian sudah dicatat ke pengeluaran_kas saat diproses di PenggajianController (cegah double-count)
        $totalPengeluaranBulanIni = $pengeluaranKasBulanIni;
        $surplusBulanIni = $totalPemasukanBulanIni - $totalPengeluaranBulanIni;

        // 9. Sebaran Santri per Unit & per Komplek Asrama
        $sebaranUnit = (new \yii\db\Query())
            ->select(['nama_unit' => 'COALESCE(u.nama_unit, \'Umum / Belum Unit\')', 'total' => 'COUNT(s.id)'])
            ->from(['s' => 'santri'])
            ->leftJoin(['u' => 'unit_pendidikan'], 'u.id = s.unit_id')
            ->where(['s.status_aktif' => 1])
            ->groupBy(['u.nama_unit'])
            ->orderBy(['total' => SORT_DESC])
            ->all();

        $sebaranKomplek = (new \yii\db\Query())
            ->select(['komplek' => 'COALESCE(NULLIF(TRIM(komplek), \'\'), \'Belum Diatur\')', 'total' => 'COUNT(id)'])
            ->from('santri')
            ->where(['status_aktif' => 1])
            ->groupBy(['COALESCE(NULLIF(TRIM(komplek), \'\'), \'Belum Diatur\')'])
            ->orderBy(['total' => SORT_DESC])
            ->all();

        // 10. Daftar Perhatian Khusus Pengasuh (langsung terbaca di Dashboard VIP)
        $listSantriSakit = (new \yii\db\Query())
            ->select(['s.nama_lengkap', 's.komplek', 'ss.keluhan', 'ss.status', 'ss.tanggal_mulai'])
            ->from(['ss' => 'santri_sakit'])
            ->innerJoin(['s' => 'santri'], 's.id = ss.santri_id')
            ->where(['!=', 'ss.status', \common\models\SantriSakit::STATUS_SEMBUH])
            ->orderBy(['ss.tanggal_mulai' => SORT_DESC])
            ->limit(5)
            ->all();

        $listSantriPulang = (new \yii\db\Query())
            ->select(['s.nama_lengkap', 's.komplek', 'sp.tanggal_kembali_rencana', 'sp.alasan', 'sp.status'])
            ->from(['sp' => 'santri_pulang'])
            ->innerJoin(['s' => 'santri'], 's.id = sp.santri_id')
            ->where(['in', 'sp.status', [\common\models\SantriPulang::STATUS_SEDANG_PULANG, \common\models\SantriPulang::STATUS_TERLAMBAT]])
            ->orderBy(['sp.tanggal_kembali_rencana' => SORT_ASC])
            ->limit(5)
            ->all();

        $listAgendaMendatang = (new \yii\db\Query())
            ->select(['nama_kegiatan', 'tanggal_mulai', 'tanggal_selesai', 'kategori'])
            ->from('agenda')
            ->where(['>=', 'tanggal_selesai', $hariIni])
            ->orderBy(['tanggal_mulai' => SORT_ASC])
            ->limit(4)
            ->all();

        // 11. Ringkasan Presensi Hari Ini per Kategori (Sekolah, Madin, Jamaah, Makan)
        $presensiPerKategori = (new \yii\db\Query())
            ->select([
                'kategori' => 'COALESCE(NULLIF(TRIM(sa.kategori), \'\'), \'Umum\')',
                'total'    => 'COUNT(p.id)',
                'hadir'    => "SUM(CASE WHEN p.status_kehadiran IN ('Hadir','H') THEN 1 ELSE 0 END)",
            ])
            ->from(['p' => 'presensi'])
            ->innerJoin(['sa' => 'sesi_absensi'], 'sa.id = p.sesi_id')
            ->where(['>=', 'p.waktu_scan', $hariIniStart])
            ->andWhere(['<', 'p.waktu_scan', $besokStart])
            ->groupBy(['COALESCE(NULLIF(TRIM(sa.kategori), \'\'), \'Umum\')'])
            ->orderBy(['total' => SORT_DESC])
            ->all();

        // 12. Daftar Santri Membolos (Alpa / Alfa / A) Hari Ini di Semua Kegiatan (Sekolah, Madin, Jamaah, Makan, Rutinan)
        $listSantriBolos = (new \yii\db\Query())
            ->select([
                'santri_id'       => 's.id',
                'nama_lengkap'    => 's.nama_lengkap',
                'nis'             => 's.nis',
                'komplek'         => 's.komplek',
                'nama_unit'       => 'u.nama_unit',
                'jumlah_bolos'    => 'COUNT(p.id)',
                'daftar_kegiatan' => "STRING_AGG(DISTINCT COALESCE(NULLIF(TRIM(sa.nama_sesi), ''), 'Kegiatan') || ' (' || COALESCE(NULLIF(TRIM(sa.kategori), ''), 'Umum') || ')', ', ')",
                'waktu_terakhir'  => 'MAX(p.waktu_scan)',
            ])
            ->from(['p' => 'presensi'])
            ->innerJoin(['s' => 'santri'], 's.id = p.santri_id')
            ->leftJoin(['sa' => 'sesi_absensi'], 'sa.id = p.sesi_id')
            ->leftJoin(['u' => 'unit_pendidikan'], 'u.id = s.unit_id')
            ->where(['>=', 'p.waktu_scan', $hariIniStart])
            ->andWhere(['<', 'p.waktu_scan', $besokStart])
            ->andWhere(['in', 'LOWER(TRIM(COALESCE(p.status_kehadiran, \'\')))', ['alpa', 'alfa', 'a', 'bolos', 'tanpa keterangan']])
            ->groupBy(['s.id', 's.nama_lengkap', 's.nis', 's.komplek', 'u.nama_unit'])
            ->orderBy(['jumlah_bolos' => SORT_DESC, 'waktu_terakhir' => SORT_DESC])
            ->limit(20)
            ->all();
        $totalSantriBolosHariIni = count($listSantriBolos);

        // 13. Analitik Pertumbuhan Santri Baru per Tahun (Masuk Pondok vs Masuk Sekolah - Global Pengasuh)
        $pengasuhUser = Yii::$app->user->identity;
        $yearlyAnalytics = ($pengasuhUser instanceof User)
            ? $this->buildYearlyEnrollmentAnalytics($pengasuhUser, null, 'pengasuh')
            : [
                'canSeePondok' => true,
                'canSeeSekolah' => true,
                'pondokLabels' => [],
                'pondokData' => [],
                'pondokTotal' => 0,
                'sekolahLabels' => [],
                'sekolahData' => [],
                'sekolahTotal' => 0,
                'sekolahUnitScopeLabel' => 'Seluruh Unit Sekolah Formal',
                'sekolahUnitBreakdown' => [],
            ];

        return $this->render('pengasuh', [
            'totalSantri' => $totalSantri,
            'santriPutra' => $santriPutra,
            'santriPutri' => $santriPutri,
            'santriMukim' => $santriMukim,
            'santriNonMukim' => $santriNonMukim,
            'pctMukim' => $pctMukim,
            'pctNonMukim' => $pctNonMukim,
            'totalGuru' => $totalGuru,
            'totalUnit' => $totalUnit,
            'rasioSantriGuru' => $rasioSantriGuru,
            'totalUangSaku' => $totalUangSaku,
            'uangMasukHariIni' => $uangMasukHariIni,
            'uangKeluarHariIni' => $uangKeluarHariIni,
            'transaksiKantinHariIni' => $transaksiKantinHariIni,
            'tagihanLunas' => $tagihanLunas,
            'tagihanBelum' => $tagihanBelum,
            'totalTagihan' => $totalTagihan,
            'pctLunas' => $pctLunas,
            'totalNominalTagihan' => $totalNominalTagihan,
            'totalPembayaranBulanIni' => $totalPembayaranBulanIni,
            'hadir' => $hadir,
            'sakit' => $sakit,
            'izin' => $izin,
            'alpa' => $alpa,
            'totalAbsen' => $totalAbsen,
            'pctHadir' => $pctHadir,
            'pctSakit' => $pctSakit,
            'pctIzin' => $pctIzin,
            'pctAlpa' => $pctAlpa,
            'santriPulangAktif' => $santriPulangAktif,
            'santriTerlambat' => $santriTerlambat,
            'santriSakitAktif' => $santriSakitAktif,
            'kunjunganHariIni' => $kunjunganHariIni,
            'pelanggaranBulanIni' => $pelanggaranBulanIni,
            'pelanggaranDipanggilPengasuh' => $pelanggaranDipanggilPengasuh,
            'aktivitasTransaksi' => $aktivitasTransaksi,
            'totalPemasukanBulanIni' => $totalPemasukanBulanIni,
            'totalPengeluaranBulanIni' => $totalPengeluaranBulanIni,
            'surplusBulanIni' => $surplusBulanIni,
            'sebaranUnit' => $sebaranUnit,
            'sebaranKomplek' => $sebaranKomplek,
            'listSantriSakit' => $listSantriSakit,
            'listSantriPulang' => $listSantriPulang,
            'listAgendaMendatang' => $listAgendaMendatang,
            'presensiPerKategori' => $presensiPerKategori,
            'listSantriBolos' => $listSantriBolos,
            'totalSantriBolosHariIni' => $totalSantriBolosHariIni,
            'canSeePondokAnalytics' => $yearlyAnalytics['canSeePondok'],
            'canSeeSekolahAnalytics' => $yearlyAnalytics['canSeeSekolah'],
            'pondokMasukLabels' => $yearlyAnalytics['pondokLabels'],
            'pondokMasukData' => $yearlyAnalytics['pondokData'],
            'pondokMasukTotal' => $yearlyAnalytics['pondokTotal'],
            'sekolahMasukLabels' => $yearlyAnalytics['sekolahLabels'],
            'sekolahMasukData' => $yearlyAnalytics['sekolahData'],
            'sekolahMasukTotal' => $yearlyAnalytics['sekolahTotal'],
            'sekolahUnitBreakdown' => $yearlyAnalytics['sekolahUnitBreakdown'],
        ]);
    }

    /**
     * Pencarian Global di Navbar Atas (Cari Fitur / Menu & Cari Data Sistem)
     */
    public function actionGlobalSearch($q = '')
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $q = trim((string)$q);
        $user = Yii::$app->user->identity;
        $role = strtolower(trim((string)($user->role ?? '')));

        $isPengasuh      = ($role === 'pengasuh');
        $isSuperAdmin    = ($role === 'admin' || $role == 1 || $role === '1' || $role === 'superadmin');
        $isKepala        = in_array($role, ['kepala', 'kepala_madrasah', 'kepala_unit'], true);
        $isUnitAdmin     = (strpos($role, 'admin_') === 0 || $isKepala);
        $pesantrenUnitId = User::resolvePesantrenUnitId();
        $isAdminMadin    = ($role === 'admin_3' || strpos($role, 'madin') !== false || $role === 'admin_pondok' || ($user && method_exists($user, 'getMappedUnitId') && (int)$user->getMappedUnitId() === $pesantrenUnitId));
        $isGuru          = ($role === 'guru');
        $isKasir         = ($role === 'kasir');
        $isBendahara     = (strpos($role, 'bendahara') === 0);
        $isKeamanan      = in_array($role, ['keamanan', 'petugas_keamanan', 'kamtib'], true);
        $isPetugasAsrama = in_array($role, ['petugas_asrama', 'petugas_komplek', 'dapur', 'piket_asrama'], true);
        $isUks           = in_array($role, ['uks', 'kesehatan'], true);
        $isEditorWeb     = ($role === 'editor_web');
        $isWali          = (!$isPengasuh && !$isSuperAdmin && !$isUnitAdmin && !$isGuru && !$isKasir && !$isBendahara && !$isEditorWeb && !$isPetugasAsrama && !$isKeamanan && !$isUks);

        $unitId = null;
        if ($isUnitAdmin) {
            if (method_exists($user, 'getMappedUnitId')) {
                $unitId = $user->getMappedUnitId();
            }
            if ($unitId === null) {
                $angka = preg_replace('/[^0-9]/', '', $role);
                if (is_numeric($angka) && $angka !== '') {
                    $unitId = (int)$angka;
                }
            }
        }

        // 1. DAFTAR FITUR & MENU SESUAI ROLE
        $allFeatures = [];
        $addFeature = function ($title, $desc, $route, $icon, $color, $keywords = '') use (&$allFeatures) {
            $allFeatures[] = [
                'title' => $title,
                'subtitle' => $desc,
                'url' => \yii\helpers\Url::to($route),
                'icon' => $icon,
                'color' => $color,
                'keywords' => strtolower($title . ' ' . $desc . ' ' . $keywords),
            ];
        };

        if ($isPengasuh) {
            $addFeature('Dashboard VIP (Monitoring Pusat)', 'Ringkasan eksekutif VIP pengasuh & pesantren', ['/site/pengasuh'], 'fa-chess-king', 'warning', 'vip pengasuh kyai monitoring dashboard beranda home');
            $addFeature('Monitor Kehadiran Live', 'Pantau kehadiran guru & KBM secara real-time', ['/sesi-absensi/monitoring-guru'], 'fa-chalkboard-teacher', 'info', 'monitor kehadiran live guru kbm absensi');
            $addFeature('AI Asisten Pesantren', 'Tanya jawab, analisis data & asisten cerdas Gemini AI', ['/ai-assistant/index'], 'fa-wand-magic-sparkles', 'success', 'ai asisten gemini chat');
        } elseif ($isSuperAdmin || $isUnitAdmin) {
            $addFeature('Dashboard Umum', 'Ringkasan statistik & grafik utama', ['/site/index'], 'fa-tachometer-alt', 'primary', 'home beranda');
            if ($isSuperAdmin) {
                $addFeature('Monitoring Pusat (Pengasuh)', 'Dashboard VIP pengasuh & yayasan', ['/site/pengasuh'], 'fa-chess-king', 'warning', 'vip kyai');
            }
            if ($isSuperAdmin || $isAdminMadin) {
                $addFeature('Manajemen Dapur', 'Kelola dapur, tambah/kurangi dapur & alokasi makan santri', ['/dapur/index'], 'fa-utensils', 'warning', 'dapur makan jatah konsumsi');
                $addFeature('Tambah Dapur Baru', 'Buat unit dapur makan baru', ['/dapur/create'], 'fa-plus-circle', 'warning', 'dapur baru buat');
                $addFeature('Manajemen Kamar', 'Kelola kamar & komplek asrama santri', ['/kamar/index'], 'fa-bed', 'success', 'asrama komplek');
            }
            $addFeature('Data Santri', 'Daftar lengkap santri aktif, NIS & profil', ['/santri/index'], 'fa-users', 'success', 'siswa murid biodata');
            $addFeature('Tambah Santri Baru', 'Input data santri baru', ['/santri/create'], 'fa-user-plus', 'success', 'siswa baru');
            $addFeature('Scanner Cek Santri', 'Scan kartu barcode untuk cek profil santri', ['/santri/scan'], 'fa-qrcode', 'info', 'barcode kartu');
            $addFeature('Kenaikan Kelas', 'Proses kenaikan kelas santri secara massal', ['/santri/kenaikan-kelas'], 'fa-level-up-alt', 'success', 'naik kelas');
            $addFeature('Kelanjutan Pendidikan', 'Kelola perpindahan jenjang, alumni & kelanjutan santri dalam/luar yayasan', ['/kelanjutan-pendidikan/index'], 'fa-graduation-cap', 'primary', 'kelanjutan jenjang lulus alumni mts ma');
            $addFeature('Data Guru / Ustadz', 'Master data guru & pengajar', ['/guru/index'], 'fa-user-tie', 'primary', 'ustadz pengajar');
            $addFeature('Data Kelas', 'Kelola daftar kelas & wali kelas', ['/kelas/index'], 'fa-door-open', 'info', 'rombel');
            $addFeature('Mata Pelajaran', 'Kelola daftar mata pelajaran & kitab', ['/mata-pelajaran/index'], 'fa-book', 'primary', 'mapel kitab');
            $addFeature('Pengampu / Jadwal KBM', 'Atur jadwal mengajar guru per kelas', ['/pengampu/index'], 'fa-calendar-alt', 'info', 'jadwal pelajaran');
            $addFeature('Sesi Absensi & Makan', 'Kelola sesi absensi makan, jamaah, KBM & scanner', ['/sesi-absensi/index'], 'fa-clock', 'warning', 'absen scan makan jamaah');
            $addFeature('Buat Sesi Absensi Baru', 'Tambah jadwal sesi absensi makan / kegiatan', ['/sesi-absensi/create'], 'fa-calendar-plus', 'warning', 'sesi makan baru');
            $addFeature('Rekap Absensi', 'Laporan rekapitulasi kehadiran santri', ['/sesi-absensi/rekap'], 'fa-chart-line', 'danger', 'laporan kehadiran');
            $addFeature('Rekap KBM Guru', 'Laporan kinerja kehadiran mengajar guru', ['/sesi-absensi/rekap-guru'], 'fa-tasks', 'primary', 'kinerja guru');
            $addFeature('Rekap Nilai', 'Rekapitulasi nilai tugas, UTS & UAS', ['/sesi-absensi/rekap-nilai'], 'fa-award', 'warning', 'nilai raport');
            $addFeature('Manajemen Rapor', 'Cetak & kelola rapor santri', ['/rapor/index'], 'fa-book-open', 'danger', 'raport cetak');
            $addFeature('Monitor GPS Guru', 'Pantau absensi kehadiran GPS guru', ['/absensi/index'], 'fa-map-marked-alt', 'danger', 'gps lokasi');
            $addFeature('Presensi Liburan', 'Atur periode libur & kepulangan/kedatangan', ['/periode-libur/index'], 'fa-umbrella-beach', 'info', 'libur pulang');
            if ($isSuperAdmin || $isAdminMadin) {
                $addFeature('Tingkatan Al-Qur\'an', 'Master tingkatan ngaji & tahfidz', ['/tingkatan-quran/index'], 'fa-quran', 'info', 'ngaji tahfidz');
            }
            $addFeature('Data Tagihan', 'Kelola tagihan SPP & biaya santri', ['/tagihan/index'], 'fa-file-invoice-dollar', 'success', 'spp syahriah biaya');
            $addFeature('Riwayat Pembayaran', 'Data transaksi pembayaran tagihan', ['/pembayaran/index'], 'fa-receipt', 'success', 'bayar lunas');
            $addFeature('Slip Gaji & Payroll', 'Kelola penggajian guru & staf', ['/penggajian/index'], 'fa-money-check-alt', 'info', 'gaji honor');
            $addFeature('Buku Pengeluaran', 'Catat pengeluaran kas pesantren', ['/pengeluaran/index'], 'fa-file-export', 'warning', 'kas keluar');
            $addFeature('Pemasukan Eksternal', 'Catat dana BOS, donasi & pemasukan luar', ['/pemasukan-eksternal/index'], 'fa-donate', 'success', 'bos donasi');
            if ($isSuperAdmin || $isAdminMadin) {
                $addFeature('Manajemen Kantin', 'Kelola kantin cashless pesantren', ['/kantin/index'], 'fa-store', 'warning', 'toko jajan');
                $addFeature('Top-Up Uang Saku', 'Isi saldo uang saku santri', ['/riwayat-uang-saku/top-up'], 'fa-hand-holding-usd', 'success', 'saldo emoney');
                $addFeature('Bank Mini (Tarik Tunai)', 'Penarikan tunai tabungan santri', ['/bank-mini/index'], 'fa-money-bill-wave', 'success', 'tabungan tarik');
                $addFeature('Dashboard Keamanan', 'Pos Kamtib, perizinan pulang & ketertiban', ['/santri-pulang/dashboard'], 'fa-shield-alt', 'success', 'kamtib keamanan');
                $addFeature('Santri Pulang (Izin)', 'Pencatatan izin pulang santri', ['/santri-pulang/index'], 'fa-door-open', 'warning', 'izin pulang');
                $addFeature('Pelanggaran & Takzir', 'Buku pelanggaran & kedisiplinan santri', ['/pelanggaran-santri/index'], 'fa-gavel', 'danger', 'takzir disiplin');
                $addFeature('Izin Haid (Putri)', 'Pencatatan udzur syar\'i santriwati', ['/santri-haid/index'], 'fa-female', 'danger', 'udzur haid');
                $addFeature('Catat Santri Sakit', 'Data kesehatan & santri sakit asrama', ['/santri-sakit/index'], 'fa-procedures', 'danger', 'kesehatan uks');
            }
            $addFeature('PPDB Online', 'Seleksi pendaftaran santri baru', ['/pendaftaran-ppdb/index'], 'fa-user-plus', 'danger', 'pendaftaran baru');
            $addFeature('Kelola Pengumuman', 'Buat & publikasikan pengumuman', ['/pengumuman/index'], 'fa-bullhorn', 'danger', 'info berita');
            $addFeature('Kalender Agenda', 'Jadwal event & agenda pesantren', ['/agenda/index'], 'fa-calendar-week', 'info', 'event acara');
            $addFeature('AI Asisten Pesantren', 'Tanya jawab & analisis cerdas Gemini AI', ['/ai-assistant/index'], 'fa-wand-magic-sparkles', 'success', 'ai gemini chat');
            $addFeature('Chat Staf Internal', 'Pesan & obrolan antar staf', ['/chat/index'], 'fa-comments', 'primary', 'obrolan pesan');
            if ($isSuperAdmin) {
                $addFeature('Manajemen Pengguna', 'Kelola akun login & role user', ['/user/index'], 'fa-users-cog', 'dark', 'akun role password');
                $addFeature('Laporan Keuangan Global', 'Rekap arus kas seluruh unit', ['/laporan-keuangan/index'], 'fa-chart-pie', 'primary', 'neraca keuangan');
                $addFeature('Titik Lokasi GPS', 'Pengaturan koordinat area absensi', ['/lokasi-absen/index'], 'fa-map-marker-alt', 'danger', 'koordinat radius');
            }
        } elseif ($isPetugasAsrama) {
            $addFeature('Manajemen Dapur', 'Kelola dapur & alokasi makan santri', ['/dapur/index'], 'fa-utensils', 'warning', 'dapur makan');
            $addFeature('Tambah Dapur Baru', 'Tambah unit dapur baru', ['/dapur/create'], 'fa-plus-circle', 'warning', 'dapur baru');
            $addFeature('Sesi Absensi Pondok', 'Scanner makan & shalat berjamaah', ['/sesi-absensi/index'], 'fa-calendar-check', 'success', 'makan jamaah scan');
            $addFeature('Manajemen Kamar', 'Kelola kamar & asrama santri', ['/kamar/index'], 'fa-bed', 'success', 'kamar asrama');
            $addFeature('Izin Haid (Putri)', 'Catat udzur haid santriwati', ['/santri-haid/index'], 'fa-female', 'danger', 'haid');
            $addFeature('Catat Santri Sakit', 'Catat santri sakit asrama', ['/santri-sakit/index'], 'fa-procedures', 'danger', 'sakit');
            $addFeature('Presensi Liburan', 'Presensi kepulangan & kedatangan', ['/periode-libur/index'], 'fa-umbrella-beach', 'info', 'libur');
        } elseif ($isKeamanan) {
            $addFeature('Dashboard Keamanan', 'Pos Kamtib & monitoring santri', ['/santri-pulang/dashboard'], 'fa-shield-halved', 'success', 'kamtib');
            $addFeature('Scanner Penjengukan', 'Scan sambangan wali santri', ['/penjengukan-santri/scanner'], 'fa-barcode', 'success', 'sambangan');
            $addFeature('Santri Pulang (Izin)', 'Pencatatan izin pulang', ['/santri-pulang/index'], 'fa-door-open', 'primary', 'pulang');
            $addFeature('Buku Pelanggaran', 'Catat pelanggaran & takzir', ['/pelanggaran-santri/index'], 'fa-gavel', 'danger', 'takzir');
            $addFeature('Catat Santri Sakit', 'Pencatatan santri sakit', ['/santri-sakit/index'], 'fa-procedures', 'danger', 'sakit');
            $addFeature('Izin Haid (Putri)', 'Pencatatan udzur haid', ['/santri-haid/index'], 'fa-female', 'danger', 'haid');
            $addFeature('Sesi Absensi Pondok', 'Sesi makan & jamaah', ['/sesi-absensi/index'], 'fa-clock', 'secondary', 'absen');
        } elseif ($isBendahara) {
            $addFeature('Dashboard Keuangan', 'Ringkasan keuangan & tagihan', ['/site/index'], 'fa-tachometer-alt', 'primary', 'home');
            $addFeature('Data Tagihan', 'Kelola tagihan santri', ['/tagihan/index'], 'fa-file-invoice-dollar', 'success', 'spp');
            $addFeature('Riwayat Pembayaran', 'Daftar pembayaran masuk', ['/pembayaran/index'], 'fa-receipt', 'success', 'bayar');
            $addFeature('Slip Gaji & Payroll', 'Penggajian staf & guru', ['/penggajian/index'], 'fa-money-check-alt', 'info', 'gaji');
            $addFeature('Buku Pengeluaran', 'Catatan pengeluaran kas', ['/pengeluaran/index'], 'fa-file-export', 'warning', 'keluar');
            $addFeature('Laporan Keuangan', 'Rekap laporan keuangan', ['/laporan-keuangan/index'], 'fa-chart-pie', 'primary', 'rekap');
        } elseif ($isGuru) {
            $addFeature('Portal Guru', 'Jadwal mengajar & absensi kelas', ['/sesi-absensi/portal-guru'], 'fa-chalkboard-teacher', 'primary', 'kbm mengajar');
            $addFeature('Rekap KBM Guru', 'Riwayat kehadiran mengajar', ['/sesi-absensi/rekap-guru'], 'fa-tasks', 'info', 'rekap');
        } elseif ($isKasir) {
            $addFeature('Dashboard Kantin', 'Statistik penjualan kantin', ['/riwayat-uang-saku/dashboard'], 'fa-chart-line', 'primary', 'kantin');
            $addFeature('Mesin Kasir Kantin', 'Transaksi belanja santri', ['/riwayat-uang-saku/create'], 'fa-cash-register', 'danger', 'kasir pos');
        } elseif ($isUks) {
            $addFeature('Catat Santri Sakit', 'Data kesehatan & santri sakit UKS', ['/santri-sakit/index'], 'fa-procedures', 'danger', 'kesehatan uks sakit');
            $addFeature('Chat Staf Internal', 'Pesan & obrolan antar staf', ['/chat/index'], 'fa-comments', 'primary', 'obrolan pesan chat');
        } elseif ($isEditorWeb) {
            $addFeature('Pengaturan Frontend Website', 'Kelola landing page, konten & tampilan website publik', ['/pengaturan-frontend/index'], 'fa-globe', 'primary', 'pengaturan frontend website cms landing page beranda');
            $addFeature('Kotak Pesan Website', 'Kelola pesan masuk & pengaduan dari website publik', ['/pesan-pengaduan/index'], 'fa-envelope-open-text', 'info', 'kotak pesan website pengaduan kontak masuk');
            $addFeature('Chat Staf Internal', 'Pesan & obrolan antar staf', ['/chat/index'], 'fa-comments', 'success', 'chat obrolan pesan internal');
            $addFeature('Kelola Pengumuman', 'Buat & publikasikan pengumuman', ['/pengumuman/index'], 'fa-bullhorn', 'danger', 'info berita pengumuman');
            $addFeature('Kalender Agenda', 'Jadwal event & agenda pesantren', ['/agenda/index'], 'fa-calendar-week', 'warning', 'event acara agenda');
        } else {
            $addFeature('Dashboard Wali Santri', 'Pantau perkembangan & tagihan anak', ['/walisantri/dashboard'], 'fa-home', 'success', 'wali beranda');
        }
        $addFeature('Profil Saya', 'Ubah profil & kata sandi akun', ['/site/profile'], 'fa-user-circle', 'secondary', 'akun password');

        // Smart scoring khusus pencarian fitur saja (mendukung multi-kata & toleransi typo)
        if ($q === '') {
            return [
                'found' => false,
                'message' => 'Ketik nama fitur yang ingin dibuka (contoh: dapur, santri, absensi, rapor, tagihan).',
            ];
        }

        $qLower = strtolower(preg_replace('/\s+/', ' ', $q));
        $tokens = array_values(array_filter(explode(' ', $qLower)));

        $bestFeature = null;
        $bestScore = 0;

        foreach ($allFeatures as $f) {
            $titleLower = strtolower($f['title']);
            $kwLower = $f['keywords'];
            $score = 0;

            if ($titleLower === $qLower) {
                $score += 120;
            } elseif (strpos($titleLower, $qLower) === 0) {
                $score += 95;
            } elseif (strpos($titleLower, $qLower) !== false) {
                $score += 75;
            } elseif (strpos($kwLower, $qLower) !== false) {
                $score += 55;
            }

            // Multi-word smart token match
            $matchedTokens = 0;
            $kwWords = preg_split('/[\s\/\-\(\),]+/', $kwLower);
            foreach ($tokens as $tok) {
                if (strpos($titleLower, $tok) !== false) {
                    $score += 30;
                    $matchedTokens++;
                } elseif (strpos($kwLower, $tok) !== false) {
                    $score += 18;
                    $matchedTokens++;
                } else {
                    // Toleransi typo ringan (levenshtein <= 2 untuk kata >= 4 huruf)
                    if (strlen($tok) >= 4) {
                        foreach ($kwWords as $w) {
                            if (strlen($w) >= 4 && levenshtein($tok, $w) <= 2) {
                                $score += 12;
                                $matchedTokens++;
                                break;
                            }
                        }
                    }
                }
            }

            if (count($tokens) > 1 && $matchedTokens === count($tokens)) {
                $score += 35;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestFeature = $f;
            }
        }

        if ($bestFeature && $bestScore >= 12) {
            return [
                'found' => true,
                'feature' => [
                    'title' => $bestFeature['title'],
                    'subtitle' => $bestFeature['subtitle'],
                    'url' => $bestFeature['url'],
                ],
            ];
        }

        return [
            'found' => false,
            'message' => 'Fitur "' . $q . '" tidak ditemukan. Coba kata kunci lain (misal: dapur, santri, absensi, tagihan, rapor).',
        ];
    }
}
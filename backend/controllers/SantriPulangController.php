<?php

namespace backend\controllers;

use Yii;
use common\components\SecurityHelper;
use common\models\SantriPulang;
use common\models\Santri;
use common\models\PelanggaranSantri;
use common\models\User;
use backend\models\SantriPulangSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\helpers\Html;
use yii\web\Response;

/**
 * SantriPulangController implements the CRUD actions for SantriPulang model.
 */
class SantriPulangController extends Controller
{
    public function beforeAction($action)
    {
        date_default_timezone_set('Asia/Jakarta');
        return parent::beforeAction($action);
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'actions' => ['delete'],
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            if (Yii::$app->has('tenantManager') && !Yii::$app->tenantManager->allowsPesantrenFeatures()) {
                                return false;
                            }
                            $user = Yii::$app->user->identity;
                            if (!$user) return false;
                            $pesantrenUnitId = User::resolvePesantrenUnitId();
                            return $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || in_array($user->getRoleLower(), ['admin_madin', 'admin_pondok'], true)
                                || ($user->isUnitAdmin() && (int)$user->getMappedUnitId() === $pesantrenUnitId);
                        },
                    ],
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            if (Yii::$app->has('tenantManager') && !Yii::$app->tenantManager->allowsPesantrenFeatures()) {
                                return false; // Modul Asrama / Izin Pulang tidak aktif untuk paket sekolah
                            }
                            if ($action->id === 'delete') {
                                return false;
                            }

                            $user = Yii::$app->user->identity;
                            if (!$user) return false;
                            $role = $user->getRoleLower();
                            $pesantrenUnitId = User::resolvePesantrenUnitId();

                            return $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || in_array($role, ['admin_madin', 'admin_pondok'], true)
                                || ($user->isUnitAdmin() && (int)$user->getMappedUnitId() === $pesantrenUnitId)
                                || $user->isKeamanan()
                                || $user->isPetugasAsrama();
                        }
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'konfirmasi-kembali' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Dashboard Pos Keamanan & Kamtib
     */
    public function actionDashboard()
    {
        $today = date('Y-m-d');
        $weekAgo = date('Y-m-d', strtotime('-6 days'));

        // 1. STATISTIK PERIZINAN SANTRI PULANG (pisahkan overdue aktif vs riwayat sudah kembali)
        $totalSedangPulang = SantriPulang::find()->where(['status' => SantriPulang::STATUS_SEDANG_PULANG])->count();
        $totalTerlambat = SantriPulang::find()->where([
            'and',
            ['status' => SantriPulang::STATUS_SEDANG_PULANG],
            ['<', 'tanggal_kembali_rencana', $today]
        ])->count();
        $kembaliHariIni = SantriPulang::find()->where([
            'status' => SantriPulang::STATUS_SEDANG_PULANG,
            'tanggal_kembali_rencana' => $today
        ])->count();

        // Santri sedang pulang list (lengkap dengan batas waktu & komplek)
        $santriPulangList = SantriPulang::find()
            ->where(['status' => SantriPulang::STATUS_SEDANG_PULANG])
            ->orderBy([
                'tanggal_kembali_rencana' => SORT_ASC,
                'jam_kembali_rencana' => SORT_ASC
            ])
            ->limit(10)
            ->all();

        // Rekap komplek santri yang sedang pulang
        $komplekPulang = Yii::$app->db->createCommand("
            SELECT COALESCE(komplek, 'Komplek Utama') as komplek, COUNT(id) as total
            FROM santri_pulang
            WHERE status = 'Sedang Pulang'
            GROUP BY komplek
            ORDER BY total DESC
        ")->queryAll();

        // 2. SANTRI MEMBOLOS HARI INI
        // Siapa saja yang membolos hari ini, bolosnya apa saja, dan dari komplek mana
        $bolosHariIni = Yii::$app->db->createCommand("
            SELECT p.id, p.santri_id, p.waktu_scan, p.status_kehadiran, p.keterangan,
                   s.nama_lengkap, s.nis, s.komplek, s.kamar,
                   sa.nama_sesi, sa.kategori, sa.waktu_mulai, sa.waktu_selesai
            FROM presensi p
            JOIN santri s ON s.id = p.santri_id
            LEFT JOIN sesi_absensi sa ON sa.id = p.sesi_id
            WHERE p.status_kehadiran = 'A'
              AND DATE(p.waktu_scan) = :today
            ORDER BY p.waktu_scan DESC
        ", [':today' => $today])->queryAll();

        $totalBolosHariIni = count($bolosHariIni);

        // 3. REKAPAN PEKAN INI: BOLOS MENGAJI & JAMAAH (7 HARI TERAKHIR)
        $rekapPekan = Yii::$app->db->createCommand("
            SELECT 
                COUNT(p.id) as total_bolos,
                SUM(CASE WHEN sa.kategori = 'Pesantren' THEN 1 ELSE 0 END) as bolos_ngaji,
                SUM(CASE WHEN sa.kategori = 'Jamaah' THEN 1 ELSE 0 END) as bolos_jamaah,
                COUNT(DISTINCT p.santri_id) as total_santri_terlibat
            FROM presensi p
            JOIN sesi_absensi sa ON sa.id = p.sesi_id
            WHERE p.status_kehadiran = 'A'
              AND sa.kategori IN ('Pesantren', 'Jamaah')
              AND DATE(p.waktu_scan) >= :weekAgo AND DATE(p.waktu_scan) <= :today
        ", [':weekAgo' => $weekAgo, ':today' => $today])->queryOne();

        // Top 5 santri paling sering bolos mengaji & jamaah pekan ini
        $topBolosSantri = Yii::$app->db->createCommand("
            SELECT s.id as santri_id, s.nama_lengkap, s.nis, s.komplek, s.kamar,
                   COUNT(p.id) as total_bolos,
                   SUM(CASE WHEN sa.kategori = 'Pesantren' THEN 1 ELSE 0 END) as bolos_ngaji,
                   SUM(CASE WHEN sa.kategori = 'Jamaah' THEN 1 ELSE 0 END) as bolos_jamaah
            FROM presensi p
            JOIN santri s ON s.id = p.santri_id
            JOIN sesi_absensi sa ON sa.id = p.sesi_id
            WHERE p.status_kehadiran = 'A'
              AND sa.kategori IN ('Pesantren', 'Jamaah')
              AND DATE(p.waktu_scan) >= :weekAgo AND DATE(p.waktu_scan) <= :today
            GROUP BY s.id, s.nama_lengkap, s.nis, s.komplek, s.kamar
            ORDER BY total_bolos DESC
            LIMIT 5
        ", [':weekAgo' => $weekAgo, ':today' => $today])->queryAll();

        // 4. PELANGGARAN TERAKHIR DICATAT
        $pelanggaranTerbaru = PelanggaranSantri::find()
            ->orderBy(['tanggal_pelanggaran' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(5)
            ->all();
        $totalPelanggaranPekanIni = PelanggaranSantri::find()
            ->where(['>=', 'tanggal_pelanggaran', $weekAgo])
            ->count();

        return $this->render('dashboard', [
            'today' => $today,
            'weekAgo' => $weekAgo,
            'totalSedangPulang' => $totalSedangPulang,
            'totalTerlambat' => $totalTerlambat,
            'kembaliHariIni' => $kembaliHariIni,
            'santriPulangList' => $santriPulangList,
            'komplekPulang' => $komplekPulang,
            'bolosHariIni' => $bolosHariIni,
            'totalBolosHariIni' => $totalBolosHariIni,
            'rekapPekan' => $rekapPekan,
            'topBolosSantri' => $topBolosSantri,
            'pelanggaranTerbaru' => $pelanggaranTerbaru,
            'totalPelanggaranPekanIni' => $totalPelanggaranPekanIni,
        ]);
    }

    /**
     * Rekapan Mingguan Santri Membolos Mengaji & Sholat Jamaah
     */
    public function actionRekapBolos()
    {
        $rawMulai = (string)Yii::$app->request->get('tanggal_mulai', date('Y-m-d', strtotime('-6 days')));
        $rawSelesai = (string)Yii::$app->request->get('tanggal_selesai', date('Y-m-d'));
        $tanggalMulai = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawMulai) ? $rawMulai : date('Y-m-d', strtotime('-6 days'));
        $tanggalSelesai = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawSelesai) ? $rawSelesai : date('Y-m-d');
        $kategoriFilter = trim((string)Yii::$app->request->get('kategori', ''));
        $komplekFilter = trim((string)Yii::$app->request->get('komplek', ''));

        $tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
        $planCategory = $tenantManager ? $tenantManager->getPlanCategory() : \common\models\saas\SaasPlan::CATEGORY_YAYASAN;
        $isPesantrenOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN);
        $isSekolahOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH);
        $isYayasan = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_YAYASAN);

        if ($isPesantrenOnly) {
            $allowedCategories = ['Pesantren', 'Jamaah'];
        } elseif ($isSekolahOnly) {
            $allowedCategories = ['Akademik', 'MBG'];
        } else {
            $allowedCategories = ['Pesantren', 'Jamaah', 'Akademik', 'MBG'];
        }

        if ($kategoriFilter !== '' && in_array($kategoriFilter, $allowedCategories, true)) {
            $activeCategories = [$kategoriFilter];
        } else {
            $activeCategories = $allowedCategories;
        }

        $params = [':tglMulai' => $tanggalMulai, ':tglSelesai' => $tanggalSelesai];
        $catPlaceholders = [];
        foreach (array_values($activeCategories) as $idx => $cat) {
            $ph = ':cat' . $idx;
            $catPlaceholders[] = $ph;
            $params[$ph] = $cat;
        }
        $kategoriIn = '(' . implode(', ', $catPlaceholders) . ')';

        $rawGender = strtoupper(trim((string)Yii::$app->request->get('gender', '')));
        $genderFilter = in_array($rawGender, ['L', 'P'], true) ? $rawGender : '';
        $filterCondition = '';
        if ($genderFilter !== '') {
            $filterCondition = 'AND s.jenis_kelamin = :gender';
            $params[':gender'] = $genderFilter;
        } elseif ($komplekFilter !== '') {
            $filterCondition = 'AND s.komplek ILIKE :komplek';
            $params[':komplek'] = '%' . $komplekFilter . '%';
        }

        // 1. Ringkasan Total
        $summary = Yii::$app->db->createCommand("
            SELECT 
                COUNT(p.id) as total_kejadian,
                SUM(CASE WHEN sa.kategori = 'Pesantren' THEN 1 ELSE 0 END) as total_ngaji,
                SUM(CASE WHEN sa.kategori = 'Jamaah' THEN 1 ELSE 0 END) as total_jamaah,
                SUM(CASE WHEN sa.kategori = 'Akademik' THEN 1 ELSE 0 END) as total_akademik,
                SUM(CASE WHEN sa.kategori = 'MBG' THEN 1 ELSE 0 END) as total_mbg,
                SUM(CASE WHEN sa.kategori IN ('Pesantren', 'Jamaah') THEN 1 ELSE 0 END) as total_pondok,
                SUM(CASE WHEN sa.kategori IN ('Akademik', 'MBG') THEN 1 ELSE 0 END) as total_sekolah,
                COUNT(DISTINCT p.santri_id) as total_santri
            FROM presensi p
            JOIN santri s ON s.id = p.santri_id
            JOIN sesi_absensi sa ON sa.id = p.sesi_id
            WHERE p.status_kehadiran = 'A'
              AND sa.kategori IN $kategoriIn
              AND DATE(p.waktu_scan) >= :tglMulai AND DATE(p.waktu_scan) <= :tglSelesai
              $filterCondition
        ", $params)->queryOne();

        // 2. Ranking Santri Terbanyak Bolos
        $rankingSantri = Yii::$app->db->createCommand("
            SELECT s.id as santri_id, s.nama_lengkap, s.nis, s.komplek, s.kamar, s.jenis_kelamin,
                   COUNT(p.id) as total_bolos,
                   SUM(CASE WHEN sa.kategori = 'Pesantren' THEN 1 ELSE 0 END) as bolos_ngaji,
                   SUM(CASE WHEN sa.kategori = 'Jamaah' THEN 1 ELSE 0 END) as bolos_jamaah,
                   SUM(CASE WHEN sa.kategori = 'Akademik' THEN 1 ELSE 0 END) as bolos_akademik,
                   SUM(CASE WHEN sa.kategori = 'MBG' THEN 1 ELSE 0 END) as bolos_mbg
            FROM presensi p
            JOIN santri s ON s.id = p.santri_id
            JOIN sesi_absensi sa ON sa.id = p.sesi_id
            WHERE p.status_kehadiran = 'A'
              AND sa.kategori IN $kategoriIn
              AND DATE(p.waktu_scan) >= :tglMulai AND DATE(p.waktu_scan) <= :tglSelesai
              $filterCondition
            GROUP BY s.id, s.nama_lengkap, s.nis, s.komplek, s.kamar, s.jenis_kelamin
            ORDER BY total_bolos DESC
            LIMIT 25
        ", $params)->queryAll();

        // 3. Breakdown per Gender (Santri Putra & Putri)
        $breakdownKomplek = Yii::$app->db->createCommand("
            SELECT (CASE WHEN s.jenis_kelamin = 'L' THEN 'Santri Putra' ELSE 'Santri Putri' END) as komplek,
                   COUNT(p.id) as total_bolos,
                   SUM(CASE WHEN sa.kategori = 'Pesantren' THEN 1 ELSE 0 END) as bolos_ngaji,
                   SUM(CASE WHEN sa.kategori = 'Jamaah' THEN 1 ELSE 0 END) as bolos_jamaah,
                   SUM(CASE WHEN sa.kategori = 'Akademik' THEN 1 ELSE 0 END) as bolos_akademik,
                   SUM(CASE WHEN sa.kategori = 'MBG' THEN 1 ELSE 0 END) as bolos_mbg
            FROM presensi p
            JOIN santri s ON s.id = p.santri_id
            JOIN sesi_absensi sa ON sa.id = p.sesi_id
            WHERE p.status_kehadiran = 'A'
              AND sa.kategori IN $kategoriIn
              AND DATE(p.waktu_scan) >= :tglMulai AND DATE(p.waktu_scan) <= :tglSelesai
              $filterCondition
            GROUP BY s.jenis_kelamin
            ORDER BY total_bolos DESC
        ", $params)->queryAll();

        // 4. Daftar Detail Riwayat Kejadian
        $daftarKejadian = Yii::$app->db->createCommand("
            SELECT p.id, p.santri_id, p.waktu_scan, p.status_kehadiran, p.keterangan,
                   s.nama_lengkap, s.nis, s.komplek, s.kamar, s.jenis_kelamin,
                   sa.id as sesi_id, sa.nama_sesi, sa.kategori, sa.waktu_mulai, sa.waktu_selesai
            FROM presensi p
            JOIN santri s ON s.id = p.santri_id
            JOIN sesi_absensi sa ON sa.id = p.sesi_id
            WHERE p.status_kehadiran = 'A'
              AND sa.kategori IN $kategoriIn
              AND DATE(p.waktu_scan) >= :tglMulai AND DATE(p.waktu_scan) <= :tglSelesai
              $filterCondition
            ORDER BY p.waktu_scan DESC
            LIMIT 100
        ", $params)->queryAll();

        return $this->render('rekap-bolos', [
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'kategoriFilter' => $kategoriFilter,
            'komplekFilter' => $komplekFilter,
            'summary' => $summary,
            'rankingSantri' => $rankingSantri,
            'breakdownKomplek' => $breakdownKomplek,
            'daftarKejadian' => $daftarKejadian,
            'planCategory' => $planCategory,
            'isPesantrenOnly' => $isPesantrenOnly,
            'isSekolahOnly' => $isSekolahOnly,
            'isYayasan' => $isYayasan,
            'allowedCategories' => $allowedCategories,
        ]);
    }

    /**
     * Cetak Rekapan Mingguan Santri Membolos Mengaji & Jamaah
     */
    public function actionCetakRekapBolos()
    {
        $this->layout = false;
        $rawMulai = (string)Yii::$app->request->get('tanggal_mulai', date('Y-m-d', strtotime('-6 days')));
        $rawSelesai = (string)Yii::$app->request->get('tanggal_selesai', date('Y-m-d'));
        $tanggalMulai = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawMulai) ? $rawMulai : date('Y-m-d', strtotime('-6 days'));
        $tanggalSelesai = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawSelesai) ? $rawSelesai : date('Y-m-d');
        $kategoriFilter = trim((string)Yii::$app->request->get('kategori', ''));
        $komplekFilter = trim((string)Yii::$app->request->get('komplek', ''));

        $tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
        $planCategory = $tenantManager ? $tenantManager->getPlanCategory() : \common\models\saas\SaasPlan::CATEGORY_YAYASAN;
        $isPesantrenOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN);
        $isSekolahOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH);
        $isYayasan = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_YAYASAN);

        if ($isPesantrenOnly) {
            $allowedCategories = ['Pesantren', 'Jamaah'];
        } elseif ($isSekolahOnly) {
            $allowedCategories = ['Akademik', 'MBG'];
        } else {
            $allowedCategories = ['Pesantren', 'Jamaah', 'Akademik', 'MBG'];
        }

        if ($kategoriFilter !== '' && in_array($kategoriFilter, $allowedCategories, true)) {
            $activeCategories = [$kategoriFilter];
        } else {
            $activeCategories = $allowedCategories;
        }

        $params = [':tglMulai' => $tanggalMulai, ':tglSelesai' => $tanggalSelesai];
        $catPlaceholders = [];
        foreach (array_values($activeCategories) as $idx => $cat) {
            $ph = ':cat' . $idx;
            $catPlaceholders[] = $ph;
            $params[$ph] = $cat;
        }
        $kategoriIn = '(' . implode(', ', $catPlaceholders) . ')';

        $rawGender = strtoupper(trim((string)Yii::$app->request->get('gender', '')));
        $genderFilter = in_array($rawGender, ['L', 'P'], true) ? $rawGender : '';
        $filterCondition = '';
        if ($genderFilter !== '') {
            $filterCondition = 'AND s.jenis_kelamin = :gender';
            $params[':gender'] = $genderFilter;
        } elseif ($komplekFilter !== '') {
            $filterCondition = 'AND s.komplek ILIKE :komplek';
            $params[':komplek'] = '%' . $komplekFilter . '%';
        }

        $summary = Yii::$app->db->createCommand("
            SELECT 
                COUNT(p.id) as total_kejadian,
                SUM(CASE WHEN sa.kategori = 'Pesantren' THEN 1 ELSE 0 END) as total_ngaji,
                SUM(CASE WHEN sa.kategori = 'Jamaah' THEN 1 ELSE 0 END) as total_jamaah,
                SUM(CASE WHEN sa.kategori = 'Akademik' THEN 1 ELSE 0 END) as total_akademik,
                SUM(CASE WHEN sa.kategori = 'MBG' THEN 1 ELSE 0 END) as total_mbg,
                COUNT(DISTINCT p.santri_id) as total_santri
            FROM presensi p
            JOIN santri s ON s.id = p.santri_id
            JOIN sesi_absensi sa ON sa.id = p.sesi_id
            WHERE p.status_kehadiran = 'A'
              AND sa.kategori IN $kategoriIn
              AND DATE(p.waktu_scan) >= :tglMulai AND DATE(p.waktu_scan) <= :tglSelesai
              $filterCondition
        ", $params)->queryOne();

        $rankingSantri = Yii::$app->db->createCommand("
            SELECT s.id as santri_id, s.nama_lengkap, s.nis, s.komplek, s.kamar, s.jenis_kelamin,
                   COUNT(p.id) as total_bolos,
                   SUM(CASE WHEN sa.kategori = 'Pesantren' THEN 1 ELSE 0 END) as bolos_ngaji,
                   SUM(CASE WHEN sa.kategori = 'Jamaah' THEN 1 ELSE 0 END) as bolos_jamaah,
                   SUM(CASE WHEN sa.kategori = 'Akademik' THEN 1 ELSE 0 END) as bolos_akademik,
                   SUM(CASE WHEN sa.kategori = 'MBG' THEN 1 ELSE 0 END) as bolos_mbg
            FROM presensi p
            JOIN santri s ON s.id = p.santri_id
            JOIN sesi_absensi sa ON sa.id = p.sesi_id
            WHERE p.status_kehadiran = 'A'
              AND sa.kategori IN $kategoriIn
              AND DATE(p.waktu_scan) >= :tglMulai AND DATE(p.waktu_scan) <= :tglSelesai
              $filterCondition
            GROUP BY s.id, s.nama_lengkap, s.nis, s.komplek, s.kamar, s.jenis_kelamin
            ORDER BY total_bolos DESC
            LIMIT 50
        ", $params)->queryAll();

        $daftarKejadian = Yii::$app->db->createCommand("
            SELECT p.id, p.santri_id, p.waktu_scan, p.status_kehadiran, p.keterangan,
                   s.nama_lengkap, s.nis, s.komplek, s.kamar,
                   sa.nama_sesi, sa.kategori, sa.waktu_mulai, sa.waktu_selesai
            FROM presensi p
            JOIN santri s ON s.id = p.santri_id
            JOIN sesi_absensi sa ON sa.id = p.sesi_id
            WHERE p.status_kehadiran = 'A'
              AND sa.kategori IN $kategoriIn
              AND DATE(p.waktu_scan) >= :tglMulai AND DATE(p.waktu_scan) <= :tglSelesai
              $filterCondition
            ORDER BY p.waktu_scan DESC
        ", $params)->queryAll();

        return $this->render('cetak-rekap-bolos', [
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'kategoriFilter' => $kategoriFilter,
            'komplekFilter' => $komplekFilter,
            'summary' => $summary,
            'rankingSantri' => $rankingSantri,
            'daftarKejadian' => $daftarKejadian,
            'isPesantrenOnly' => $isPesantrenOnly,
            'isSekolahOnly' => $isSekolahOnly,
            'isYayasan' => $isYayasan,
        ]);
    }

    /**
     * Lists all SantriPulang models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new SantriPulangSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        $today = date('Y-m-d');

        // Statistik Ringkas Real-Time (pisahkan overdue aktif vs historis sudah kembali)
        $stats = [
            'total' => SantriPulang::find()->count(),
            'sedang_pulang' => SantriPulang::find()->where(['status' => SantriPulang::STATUS_SEDANG_PULANG])->count(),
            'terlambat' => SantriPulang::find()->where([
                'and',
                ['status' => SantriPulang::STATUS_SEDANG_PULANG],
                ['<', 'tanggal_kembali_rencana', $today]
            ])->count(),
            'kembali_hari_ini' => SantriPulang::find()->where([
                'status' => SantriPulang::STATUS_SEDANG_PULANG,
                'tanggal_kembali_rencana' => $today
            ])->count(),
            'sudah_kembali' => SantriPulang::find()->where(['in', 'status', [SantriPulang::STATUS_SUDAH_KEMBALI, SantriPulang::STATUS_TERLAMBAT]])->count(),
            'kembali_terlambat' => SantriPulang::find()->where(['status' => SantriPulang::STATUS_TERLAMBAT])->count(),
        ];

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'stats' => $stats,
        ]);
    }

    /**
     * Halaman Khusus Santri Terlambat Kembali
     */
    public function actionTerlambat()
    {
        $searchModel = new SantriPulangSearch();
        $searchModel->filter_tab = 'terlambat';
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('terlambat', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single SantriPulang model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new SantriPulang model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate($santri_id = null)
    {
        $model = new SantriPulang();
        $model->tanggal_pulang = date('Y-m-d');
        $model->jam_pulang = date('H:i');
        // Default perkiraan kembali 3 hari ke depan jam 17:00
        $model->tanggal_kembali_rencana = date('Y-m-d', strtotime('+3 days'));
        $model->jam_kembali_rencana = '17:00';
        $model->status = SantriPulang::STATUS_SEDANG_PULANG;

        if ($santri_id) {
            $santri = Santri::findOne($santri_id);
            if ($santri) {
                $model->santri_id = $santri->id;
                $model->komplek = $santri->komplek;
                $model->kamar = $santri->kamar;
                $model->unit_id = $santri->unit_id;
                $model->kelas_id = $santri->kelas_id;
                $model->no_telp_penjemput = $santri->no_telepon_wali ?: $santri->ibu_no_telepon;
                $model->nama_penjemput = $santri->nama_ayah ?: $santri->nama_ibu;
            }
        }

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                // Pastikan snapshot data santri terisi
                if ($model->santri) {
                    if (empty($model->komplek)) $model->komplek = $model->santri->komplek;
                    if (empty($model->kamar)) $model->kamar = $model->santri->kamar;
                    if (empty($model->unit_id)) $model->unit_id = $model->santri->unit_id;
                    if (empty($model->kelas_id)) $model->kelas_id = $model->santri->kelas_id;
                }

                if ($model->save()) {
                    $namaSantri = Html::encode($model->santri ? $model->santri->nama_lengkap : '-');
                    $noSurat = Html::encode((string)$model->nomor_surat);
                    Yii::$app->session->setFlash('success', "✅ Izin pulang untuk <b>{$namaSantri}</b> berhasil dicatat dengan No. Surat: <b>{$noSurat}</b>.");
                    return $this->redirect(['view', 'id' => $model->id]);
                } else {
                    Yii::$app->session->setFlash('error', 'Gagal menyimpan data: ' . Html::encode(implode(', ', $model->getErrorSummary(true))));
                }
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing SantriPulang model.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Data perizinan santri pulang berhasil diperbarui.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Konfirmasi Santri Sudah Kembali ke Pondok
     * @param int $id ID
     * @return \yii\web\Response
     */
    public function actionKonfirmasiKembali($id)
    {
        $model = $this->findModel($id);

        if ($model->status !== SantriPulang::STATUS_SEDANG_PULANG) {
            Yii::$app->session->setFlash('warning', 'Izin pulang ini sudah pernah dikonfirmasi kembali atau dibatalkan (Status: ' . Html::encode($model->status) . ').');
            return $this->redirect(SecurityHelper::safeRedirectBack(['view', 'id' => $model->id]));
        }

        $rawTgl = trim((string)Yii::$app->request->post('tanggal_kembali_aktual', date('Y-m-d')));
        $rawJam = trim((string)Yii::$app->request->post('jam_kembali_aktual', date('H:i')));
        $tglKembali = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawTgl) ? $rawTgl : date('Y-m-d');
        $jamKembali = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $rawJam) ? $rawJam : date('H:i');
        $catatan = trim((string)Yii::$app->request->post('catatan_kembali', ''));

        $model->tanggal_kembali_aktual = $tglKembali;
        $model->jam_kembali_aktual = $jamKembali;
        $model->catatan_kembali = $catatan;
        $model->petugas_kembali_id = Yii::$app->user->id;

        // Cek apakah terlambat
        $waktuRencana = strtotime($model->tanggal_kembali_rencana . ' ' . ($model->jam_kembali_rencana ?: '23:59:59'));
        $waktuAktual = strtotime($tglKembali . ' ' . $jamKembali);
        $namaSantri = Html::encode($model->santri ? $model->santri->nama_lengkap : '-');

        if ($waktuAktual > $waktuRencana) {
            $model->status = SantriPulang::STATUS_TERLAMBAT;
            $hariTelat = max(1, (int)round((strtotime($tglKembali) - strtotime($model->tanggal_kembali_rencana)) / 86400));
            $pesan = "⚠️ Santri <b>{$namaSantri}</b> telah tercatat kembali ke pondok dengan status <b>TERLAMBAT ({$hariTelat} hari)</b>.";
        } else {
            $model->status = SantriPulang::STATUS_SUDAH_KEMBALI;
            $pesan = "🎉 Alhamdulillah, santri <b>{$namaSantri}</b> telah kembali ke pondok tepat waktu.";
        }

        if ($model->save(false)) {
            Yii::$app->session->setFlash('success', $pesan);
        } else {
            Yii::$app->session->setFlash('error', 'Gagal memproses kedatangan santri.');
        }

        return $this->redirect(SecurityHelper::safeRedirectBack(['view', 'id' => $model->id]));
    }

    /**
     * Cetak Surat Izin Pulang (SIP) / Surat Jalan Santri
     * @param int $id ID
     * @return string
     */
    public function actionCetakSurat($id)
    {
        $this->layout = false; // Layout cetak bersih
        $model = $this->findModel($id);

        return $this->render('cetak-surat', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing SantriPulang model.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();
        Yii::$app->session->setFlash('success', 'Catatan izin pulang berhasil dihapus.');

        return $this->redirect(['index']);
    }

    /**
     * AJAX endpoint to fetch santri details for auto-filling form
     */
    public function actionGetSantriInfo($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $santri = Santri::findOne($id);
        if (!$santri) {
            return ['success' => false, 'message' => 'Santri tidak ditemukan'];
        }

        return [
            'success' => true,
            'nis' => $santri->nis,
            'nama_lengkap' => $santri->nama_lengkap,
            'komplek' => $santri->komplek ?: 'Komplek Utama',
            'kamar' => $santri->kamar ?: '-',
            'unit_id' => $santri->unit_id,
            'unit_nama' => $santri->unit ? $santri->unit->nama_unit : '-',
            'kelas_id' => $santri->kelas_id,
            'kelas_nama' => $santri->kelas ? $santri->kelas->nama_kelas : '-',
            'nama_wali' => $santri->nama_ayah ?: ($santri->nama_ibu ?: 'Wali Santri'),
            'no_telp_wali' => $santri->no_telepon_wali ?: ($santri->ibu_no_telepon ?: ''),
        ];
    }

    /**
     * AJAX endpoint pencarian santri cepat (Live Autocomplete & Modal Picker)
     */
    public function actionCariSantri($q = '', $unit_id = null, $komplek = null, $jenis_kelamin = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $query = Santri::find()
            ->where(['status_aktif' => 1])
            ->andWhere(['or', ['is', 'status_mukim', null], ['!=', 'status_mukim', 'Non-Mukim']]);

        $q = trim((string)$q);
        if (!empty($q)) {
            $query->andWhere([
                'or',
                ['ilike', 'nama_lengkap', $q],
                ['ilike', 'nis', $q],
                ['ilike', 'barcode', $q],
                ['ilike', 'komplek', $q],
                ['ilike', 'kamar', $q],
            ]);
        }

        if (!empty($unit_id)) {
            $query->andWhere(['unit_id' => (int)$unit_id]);
        }

        if (!empty($komplek)) {
            $query->andWhere(['ilike', 'komplek', (string)$komplek]);
        }

        $jk = strtoupper(trim((string)$jenis_kelamin));
        if (in_array($jk, ['L', 'P'], true)) {
            $query->andWhere(['jenis_kelamin' => $jk]);
        }

        $santris = $query->orderBy(['nama_lengkap' => SORT_ASC])->limit(20)->all();

        $results = [];
        foreach ($santris as $s) {
            $fotoUrl = !empty($s->foto) 
                ? Yii::getAlias('@web/uploads/santri/') . $s->foto 
                : null;

            $results[] = [
                'id' => $s->id,
                'nama_lengkap' => $s->nama_lengkap,
                'nis' => $s->nis,
                'komplek' => $s->komplek ?: 'Komplek Utama',
                'kamar' => $s->kamar ?: '-',
                'unit_id' => $s->unit_id,
                'unit_nama' => $s->unit ? $s->unit->nama_unit : '-',
                'kelas_id' => $s->kelas_id,
                'kelas_nama' => $s->kelas ? $s->kelas->nama_kelas : '-',
                'foto_url' => $fotoUrl,
                'nama_wali' => $s->nama_ayah ?: ($s->nama_ibu ?: 'Wali Santri'),
                'no_telp_wali' => $s->no_telepon_wali ?: ($s->ibu_no_telepon ?: ''),
            ];
        }

        return [
            'success' => true,
            'count' => count($results),
            'data' => $results,
        ];
    }

    /**
     * Kirim Notifikasi Pengingat WhatsApp ke Wali Santri
     * @param int $id ID SantriPulang
     */
    public function actionKirimWa($id)
    {
        $model = $this->findModel($id);
        $urlWa = $model->getUrlWaPengingat();

        if (!$urlWa) {
            $namaSantri = Html::encode($model->santri ? $model->santri->nama_lengkap : '-');
            Yii::$app->session->setFlash('error', "Nomor WhatsApp wali/penjemput untuk santri <b>{$namaSantri}</b> belum terdaftar.");
            return $this->redirect(SecurityHelper::safeRedirectBack(['view', 'id' => $model->id]));
        }

        // Redirect langsung ke WhatsApp Web / App
        return $this->redirect($urlWa);
    }


    /**
     * Finds the SantriPulang model based on its primary key value.
     * @param int $id ID
     * @return SantriPulang the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = SantriPulang::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Halaman perizinan santri pulang yang Anda cari tidak ditemukan.');
    }
}

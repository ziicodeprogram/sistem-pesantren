<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\data\ActiveDataProvider;
use yii\filters\VerbFilter;
use common\components\SecurityHelper;
use common\models\Santri;
use common\models\Presensi;
use common\models\Nilai;

class WalisantriController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => \yii\filters\AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'], // Wajib login
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'set-limit-uang-saku' => ['POST'],
                    'ubah-pin' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Resolves active Santri for logged-in Wali Santri (or SuperAdmin preview),
     * strictly preventing IDOR by verifying ownership via Santri::findByUser().
     */
    private function resolveActiveSantri(?int $requestedSantriId = null): array
    {
        $user = Yii::$app->user->identity;
        $role = $user->role ?? '';
        $isSuperAdmin = ($user->isSuperAdmin() || $role === 'admin' || $role == 1 || $role === '1');

        $daftarAnak = Santri::findAllByUser($user);
        $santri = null;

        if ($requestedSantriId !== null && $requestedSantriId > 0) {
            $santri = Santri::findByUser($user, $requestedSantriId);
            if ($santri && (int)$santri->id === $requestedSantriId && Yii::$app->has('session')) {
                Yii::$app->session->set('wali_active_santri_id', (int)$santri->id);
            } elseif (!$santri && $isSuperAdmin) {
                $santri = Santri::findOne($requestedSantriId);
            }
        } else {
            $santri = Santri::findByUser($user);
        }

        // Cadangan simulasi preview HANYA untuk SuperAdmin jika akun admin tidak terikat santri
        if (!$santri && $isSuperAdmin) {
            $santri = Santri::find()->where(['status_aktif' => 1])->orderBy(['id' => SORT_ASC])->one();
        }

        if ($santri && !empty($daftarAnak) && Yii::$app->has('session')) {
            Yii::$app->session->set('wali_active_santri_id', (int)$santri->id);
        }

        return [$santri, $daftarAnak, $isSuperAdmin];
    }

    /**
     * Mengambil nomor WhatsApp kontak pesantren secara dinamis dari CMS/params (tanpa hardcode nomor).
     */
    private function resolveWhatsappKamtib(): string
    {
        $raw = (string)(Yii::$app->params['whatsapp_kamtib'] ?? '');
        if ($raw === '') {
            try {
                $rows = (new \yii\db\Query())
                    ->select(['pm.meta_key', 'pm.meta_value'])
                    ->from('wp_postmeta pm')
                    ->innerJoin('wp_posts p', 'pm.post_id = p.id')
                    ->where(['pm.meta_key' => ['kontak_wa', 'wa_kamtib', 'no_wa', 'whatsapp', 'kontak_telepon']])
                    ->andWhere(['p.post_name' => ['pengaturan-landing-page', 'pengaturan-kontak', 'pengaturan-profil']])
                    ->andWhere(['!=', 'pm.meta_value', ''])
                    ->all();
                $priority = ['wa_kamtib', 'kontak_wa', 'no_wa', 'whatsapp', 'kontak_telepon'];
                $map = [];
                foreach ($rows as $r) {
                    $map[$r['meta_key']] = trim((string)$r['meta_value']);
                }
                foreach ($priority as $k) {
                    if (!empty($map[$k])) {
                        $raw = $map[$k];
                        break;
                    }
                }
            } catch (\Throwable $e) {
                // ignore if table absent
            }
        }

        $digits = preg_replace('/[^0-9]/', '', $raw);
        if ($digits === '') {
            return '';
        }
        if (strpos($digits, '0') === 0) {
            $digits = '62' . substr($digits, 1);
        }
        return $digits;
    }

    public function actionDashboard()
    {
        $requestedSantriId = (int)Yii::$app->request->get('santri_id', 0);
        [$santri, $daftarAnak] = $this->resolveActiveSantri($requestedSantriId > 0 ? $requestedSantriId : null);

        if (!$santri) {
            throw new \yii\web\NotFoundHttpException('Data santri pendamping tidak ditemukan untuk akun ini.');
        }

        // ---------------------------------------------------------
        // 1 & 2. STATISTIK ABSENSI FORMAL & MADIN (SINGLE GROUPED QUERY)
        // ---------------------------------------------------------
        $fHadir = $fSakit = $fIzin = $fAlpha = 0;
        $mHadir = $mSakit = $mIzin = $mAlpha = 0;

        $absenStats = (new \yii\db\Query())
            ->select([
                new \yii\db\Expression("CASE WHEN s.kategori = 'Akademik' THEN 'formal' ELSE 'madin' END AS grup"),
                'p.status_kehadiran',
                new \yii\db\Expression('COUNT(p.id) AS jumlah'),
            ])
            ->from(['p' => 'presensi'])
            ->innerJoin(['s' => 'sesi_absensi'], 'p.sesi_id = s.id')
            ->where(['p.santri_id' => $santri->id])
            ->andWhere(['IS NOT', 's.kategori', null])
            ->groupBy([
                new \yii\db\Expression("CASE WHEN s.kategori = 'Akademik' THEN 'formal' ELSE 'madin' END"),
                'p.status_kehadiran',
            ])
            ->all();

        foreach ($absenStats as $row) {
            $cnt = (int)$row['jumlah'];
            $st = (string)$row['status_kehadiran'];
            if ($row['grup'] === 'formal') {
                if ($st === 'Hadir') $fHadir = $cnt;
                elseif ($st === 'S') $fSakit = $cnt;
                elseif ($st === 'I') $fIzin = $cnt;
                elseif ($st === 'A') $fAlpha = $cnt;
            } else {
                if ($st === 'Hadir') $mHadir = $cnt;
                elseif ($st === 'S') $mSakit = $cnt;
                elseif ($st === 'I') $mIzin = $cnt;
                elseif ($st === 'A') $mAlpha = $cnt;
            }
        }

        // ---------------------------------------------------------
        // 3. MESIN GRAFIK TREN BULANAN (GLOBAL - PostgreSQL 18 TO_CHAR)
        // ---------------------------------------------------------
        $grafikQuery = \common\models\Presensi::find()
            ->select([
                new \yii\db\Expression("TO_CHAR(waktu_scan, 'YYYY-MM') AS bulan"),
                "SUM(CASE WHEN status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) AS jumlah_hadir",
                'COUNT(id) AS total_sesi'
            ])
            ->where(['santri_id' => $santri->id])
            ->andWhere(['IS NOT', 'waktu_scan', null])
            ->groupBy([new \yii\db\Expression("TO_CHAR(waktu_scan, 'YYYY-MM')")])
            ->orderBy(['bulan' => SORT_ASC])
            ->asArray()
            ->all();

        $labelBulan = []; $dataPersentase = [];
        $bulanIndo = ['01'=>'Jan', '02'=>'Feb', '03'=>'Mar', '04'=>'Apr', '05'=>'Mei', '06'=>'Jun', '07'=>'Jul', '08'=>'Ags', '09'=>'Sep', '10'=>'Okt', '11'=>'Nov', '12'=>'Des'];

        foreach ($grafikQuery as $g) {
            if (empty($g['bulan'])) continue;

            $pecah = explode('-', $g['bulan']);

            if (isset($pecah[1]) && isset($bulanIndo[$pecah[1]])) {
                $namaBulan = $bulanIndo[$pecah[1]] . ' ' . $pecah[0];
                $persentase = ($g['total_sesi'] > 0) ? round(($g['jumlah_hadir'] / $g['total_sesi']) * 100) : 0;
                $labelBulan[] = $namaBulan;
                $dataPersentase[] = $persentase;
            }
        }

        $absenProvider = new \yii\data\ActiveDataProvider([
            'query' => \common\models\Presensi::find()
                ->where(['santri_id' => $santri->id])
                ->with('sesi')
                ->orderBy(['waktu_scan' => SORT_DESC]),
            'pagination' => ['pageSize' => 50],
        ]);

        $nilaiProvider = new \yii\data\ActiveDataProvider([
            'query' => \common\models\Nilai::find()
                ->where(['santri_id' => $santri->id])
                ->innerJoinWith('pengampu')
                ->with(['pengampu.mataPelajaran']),
            'pagination' => ['pageSize' => 50],
        ]);

        // Hitung pengeluaran hari ini & sisa kuota SEKALI di controller (anti N+1)
        $totalPengeluaranHariIni = (int)$santri->getTotalPengeluaranHariIni();
        $limitHarian = (int)($santri->limit_harian_uang_saku ?? 0);
        $sisaLimitHariIni = $limitHarian > 0 ? max(0, $limitHarian - $totalPengeluaranHariIni) : null;

        // Ringkasan read-only kepengasuhan: Pelanggaran, Kesehatan (UKS), dan Riwayat Izin Pulang
        $riwayatPelanggaran = [];
        $totalPoinPelanggaran = 0;
        try {
            $riwayatPelanggaran = \common\models\PelanggaranSantri::find()
                ->where(['santri_id' => $santri->id])
                ->orderBy(['tanggal_pelanggaran' => SORT_DESC, 'id' => SORT_DESC])
                ->limit(10)
                ->all();
            $totalPoinPelanggaran = (int)\common\models\PelanggaranSantri::find()
                ->where(['santri_id' => $santri->id])
                ->sum('poin');
        } catch (\Throwable $e) {
            $riwayatPelanggaran = [];
        }

        $riwayatSakit = [];
        try {
            $riwayatSakit = \common\models\SantriSakit::find()
                ->where(['santri_id' => $santri->id])
                ->orderBy(['tanggal_mulai' => SORT_DESC, 'id' => SORT_DESC])
                ->limit(10)
                ->all();
        } catch (\Throwable $e) {
            $riwayatSakit = [];
        }

        $riwayatIzinPulang = [];
        $izinPulangAktif = null;
        try {
            $riwayatIzinPulang = \common\models\SantriPulang::find()
                ->where(['santri_id' => $santri->id])
                ->orderBy(['tanggal_pulang' => SORT_DESC, 'id' => SORT_DESC])
                ->limit(10)
                ->all();
            foreach ($riwayatIzinPulang as $ip) {
                if ($ip->status === \common\models\SantriPulang::STATUS_SEDANG_PULANG) {
                    $izinPulangAktif = $ip;
                    break;
                }
            }
        } catch (\Throwable $e) {
            $riwayatIzinPulang = [];
        }

        $riwayatTahfidz = [];
        if (class_exists(\common\models\TahfidzSetoran::class)) {
            try {
                $riwayatTahfidz = \common\models\TahfidzSetoran::find()
                    ->where(['santri_id' => $santri->id])
                    ->orderBy(['id' => SORT_DESC])
                    ->limit(10)
                    ->all();
            } catch (\Throwable $e) {
                $riwayatTahfidz = [];
            }
        }

        $brand = \common\models\User::getPesantrenBrand();
        $waKamtib = $this->resolveWhatsappKamtib();

        return $this->render('dashboard', [
            'santri' => $santri,
            'daftarAnak' => $daftarAnak,
            'fHadir' => $fHadir, 'fSakit' => $fSakit, 'fIzin' => $fIzin, 'fAlpha' => $fAlpha,
            'mHadir' => $mHadir, 'mSakit' => $mSakit, 'mIzin' => $mIzin, 'mAlpha' => $mAlpha,
            'absenProvider' => $absenProvider,
            'nilaiProvider' => $nilaiProvider,
            'labelBulan' => json_encode($labelBulan),
            'dataPersentase' => json_encode($dataPersentase),
            'prioritasData' => $santri->getTagihanPrioritas(),
            'izinPulangAktif' => $izinPulangAktif,
            'totalPengeluaranHariIni' => $totalPengeluaranHariIni,
            'sisaLimitHariIni' => $sisaLimitHariIni,
            'riwayatPelanggaran' => $riwayatPelanggaran,
            'totalPoinPelanggaran' => $totalPoinPelanggaran,
            'riwayatSakit' => $riwayatSakit,
            'riwayatIzinPulang' => $riwayatIzinPulang,
            'riwayatTahfidz' => $riwayatTahfidz,
            'brand' => $brand,
            'waKamtib' => $waKamtib,
        ]);
    }

    /**
     * 🌟 FITUR UBAH / RESET PIN KANTIN MANDIRI OLEH WALI SANTRI 🌟
     */
    public function actionUbahPin()
    {
        $currentUser = Yii::$app->user->identity;
        if ($currentUser instanceof \common\models\User && $currentUser->isSantriOnly()) {
            throw new \yii\web\ForbiddenHttpException('Fitur ini khusus untuk Wali Santri / Orang Tua.');
        }

        $santriId = (int)Yii::$app->request->post('santri_id', 0);
        [$santri] = $this->resolveActiveSantri($santriId > 0 ? $santriId : null);

        if (!$santri) {
            Yii::$app->session->setFlash('error', 'Data santri tidak ditemukan atau tidak sesuai dengan akun Anda.');
            return $this->redirect(SecurityHelper::safeRedirectBack(['dashboard']));
        }

        $pinBaru = trim((string)Yii::$app->request->post('pin_baru', ''));
        $pinKonfirmasi = trim((string)Yii::$app->request->post('pin_konfirmasi', ''));

        if (!preg_match('/^\d{6}$/', $pinBaru)) {
            Yii::$app->session->setFlash('error', 'PIN transaksi kantin harus terdiri dari tepat 6 digit angka (0-9).');
            return $this->redirect(SecurityHelper::safeRedirectBack(['dashboard', 'santri_id' => $santri->id]));
        }

        if ($pinBaru !== $pinKonfirmasi) {
            Yii::$app->session->setFlash('error', 'Konfirmasi PIN baru tidak cocok. Silakan periksa kembali.');
            return $this->redirect(SecurityHelper::safeRedirectBack(['dashboard', 'santri_id' => $santri->id]));
        }

        $santri->setPin($pinBaru);
        if ($santri->save(false, ['pin_transaksi'])) {
            \common\models\AuditLog::record(
                'wali_ubah_pin_kantin',
                Santri::class,
                $santri->id,
                null,
                [
                    'santri_id' => (int)$santri->id,
                    'nis' => (string)$santri->nis,
                    'status' => 'PIN updated (hashed)',
                ]
            );
            Yii::$app->session->setFlash('success', '🔐 <b>PIN Kantin Berhasil Diperbarui!</b> PIN transaksi 6 digit untuk <b>' . \yii\helpers\Html::encode($santri->nama_lengkap) . '</b> sudah aktif.');
        } else {
            Yii::$app->session->setFlash('error', 'Gagal menyimpan PIN baru. Silakan coba lagi.');
        }

        return $this->redirect(SecurityHelper::safeRedirectBack(['dashboard', 'santri_id' => $santri->id]));
    }

    /**
     * 🌟 FITUR PEMBATASAN UANG SAKU OLEH WALI SANTRI (LIMIT HARIAN) 🌟
     */
    public function actionSetLimitUangSaku()
    {
        $currentUser = Yii::$app->user->identity;
        if ($currentUser instanceof \common\models\User && $currentUser->isSantriOnly()) {
            throw new \yii\web\ForbiddenHttpException('Fitur ini khusus untuk Wali Santri / Orang Tua.');
        }

        $santriId = (int)Yii::$app->request->post('santri_id', 0);
        [$santri] = $this->resolveActiveSantri($santriId > 0 ? $santriId : null);

        if (!$santri) {
            Yii::$app->session->setFlash('error', 'Data santri tidak ditemukan.');
            return $this->redirect(SecurityHelper::safeRedirectBack(['dashboard']));
        }

        $rawLimit = Yii::$app->request->post('limit_harian', 0);
        $cleanLimit = preg_replace('/[^0-9-]/', '', str_replace(['Rp', '.', ' ', ','], '', (string)$rawLimit));
        $limitInput = is_numeric($cleanLimit) ? (int)$cleanLimit : 0;
        if ($limitInput < 0) {
            Yii::$app->session->setFlash('error', 'Batas harian uang saku tidak boleh bernilai negatif.');
            return $this->redirect(SecurityHelper::safeRedirectBack(['dashboard', 'santri_id' => $santri->id]));
        }
        $limitInput = min($limitInput, 10000000);

        $santri->limit_harian_uang_saku = $limitInput;
        if ($santri->save(false, ['limit_harian_uang_saku'])) {
            if ($limitInput > 0) {
                Yii::$app->session->setFlash('success', '🛡️ <b>Batas Harian Uang Saku Berhasil Ditetapkan!</b> Pengeluaran jajan kantin & penarikan tunai santri dibatasi maksimal <b>Rp ' . number_format($limitInput, 0, ',', '.') . ' / hari</b>.');
            } else {
                Yii::$app->session->setFlash('info', 'ℹ️ <b>Batas Harian Uang Saku Dinonaktifkan:</b> Pengeluaran uang saku santri diatur bebas tanpa limit harian.');
            }
        } else {
            Yii::$app->session->setFlash('error', 'Gagal menyimpan pengaturan batas harian uang saku.');
        }

        return $this->redirect(SecurityHelper::safeRedirectBack(['dashboard', 'santri_id' => $santri->id]));
    }

    // ===================================================================
    // FITUR CETAK SURAT (OTOMATIS JADI INVOICE KALAU NUNGGAK)
    // ===================================================================
    public function actionCetakIzinPulang()
    {
        $requestedSantriId = (int)Yii::$app->request->get('santri_id', 0);
        [$santri] = $this->resolveActiveSantri($requestedSantriId > 0 ? $requestedSantriId : null);

        if (!$santri) {
            throw new \yii\web\NotFoundHttpException('Data santri pendamping tidak ditemukan.');
        }

        // Validasi syarat cetak: HARUS ada izin pulang aktif ('Sedang Pulang') ATAU periode liburan resmi aktif
        $izinPulangAktif = null;
        try {
            $izinPulangAktif = \common\models\SantriPulang::find()
                ->where(['santri_id' => $santri->id, 'status' => \common\models\SantriPulang::STATUS_SEDANG_PULANG])
                ->orderBy(['id' => SORT_DESC])
                ->one();
        } catch (\Throwable $e) {
            $izinPulangAktif = null;
        }

        $periodeLiburAktif = null;
        try {
            $today = date('Y-m-d');
            $nextWeek = date('Y-m-d', strtotime('+7 days'));
            $liburQuery = \common\models\PeriodeLibur::find()
                ->where(['status_aktif' => 1])
                ->andWhere(['or', ['jenis_agenda' => \common\models\PeriodeLibur::JENIS_LIBUR], ['jenis_agenda' => null], ['jenis_agenda' => '']])
                ->andWhere(['<=', 'tanggal_mulai', $nextWeek])
                ->andWhere(['>=', 'tanggal_selesai', $today]);
            if (!empty($santri->unit_id)) {
                $liburQuery->andWhere(['or', ['unit_id' => $santri->unit_id], ['is', 'unit_id', null]]);
            }
            $periodeLiburAktif = $liburQuery->orderBy(['tanggal_mulai' => SORT_ASC])->one();
        } catch (\Throwable $e) {
            $periodeLiburAktif = null;
        }

        if (!$izinPulangAktif && !$periodeLiburAktif) {
            Yii::$app->session->setFlash(
                'warning',
                'Surat Izin Pulang hanya dapat dicetak saat terdapat izin pulang aktif yang disetujui Pos Keamanan atau pada masa periode liburan resmi pesantren.'
            );
            return $this->redirect(['dashboard', 'santri_id' => $santri->id]);
        }

        // 🌟 AMBIL DATA RINCIAN TUNGGAKAN
        $listTunggakan = \common\models\Tagihan::find()
            ->where(['santri_id' => $santri->id])
            ->andWhere(['!=', 'status_tagihan', 'Lunas'])
            ->orderBy(['jatuh_tempo' => SORT_ASC])
            ->all();

        $tunggakanCount = count($listTunggakan);
        $brand = \common\models\User::getPesantrenBrand();

        $this->layout = false;

        return $this->render('cetak-izin-pulang', [
            'santri' => $santri,
            'tunggakanCount' => $tunggakanCount,
            'listTunggakan' => $listTunggakan,
            'izinPulangAktif' => $izinPulangAktif,
            'periodeLiburAktif' => $periodeLiburAktif,
            'brand' => $brand,
        ]);
    }
}
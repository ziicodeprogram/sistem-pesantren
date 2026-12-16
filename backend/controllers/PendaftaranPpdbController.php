<?php
namespace backend\controllers;

use Yii;
use common\models\PendaftaranPpdb;
use common\models\PendaftaranPpdbSearch;
use common\components\SecurityHelper;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl; 
use yii\filters\VerbFilter;

class PendaftaranPpdbController extends Controller
{
    // ========================================================
    // 🌟 KUNCI AKSES HALAMAN (Hanya Admin / Kepala yang boleh buka)
    // ========================================================
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::className(),
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!$user) {
                                return false;
                            }
                            $role = strtolower($user->role ?? '');
                            return ($user->isSuperAdmin() || $user->isPengasuh() || $user->isKepala() || $user->isUnitAdmin() || $role === 'admin' || $role === '1' || strpos($role, 'admin_') === 0 || $role === 'kepala_madrasah');
                        }
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'delete' => ['POST'],
                    'terima' => ['POST'],
                    'kirim-wa' => ['POST'],
                    'verifikasi-berkas' => ['POST'],
                ],
            ],
        ];
    }

    // ========================================================
    // 🌟 HALAMAN UTAMA (INDEX) - DENGAN FILTER TAHUN & CHART SUMBER INFO
    // ========================================================
    public function actionIndex()
    {
        $searchModel = new PendaftaranPpdbSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        // --- 1. FILTER TAHUN PPDB ---
        // Ambil daftar tahun dari database yang ada datanya (PostgreSQL 18 compatible)
        $tahunList = PendaftaranPpdb::find()
            ->select([new \yii\db\Expression("EXTRACT(YEAR FROM tanggal_daftar)::int AS tahun")])
            ->where(['IS NOT', 'tanggal_daftar', null])
            ->distinct()
            ->orderBy(['tahun' => SORT_DESC])
            ->column();
        $tahunFilter = !empty($tahunList) ? array_combine($tahunList, $tahunList) : [(int)date('Y') => (int)date('Y')];
        
        // Tangkap parameter 'tahun' dari URL, Default: Tahun Saat Ini (Strict validation anti-SQLi)
        $rawTahun = Yii::$app->request->get('tahun', date('Y'));
        $selectedTahun = (ctype_digit((string)$rawTahun) && (int)$rawTahun >= 2000 && (int)$rawTahun <= 2100)
            ? (int)$rawTahun
            : (int)date('Y');

        // --- 2. DETEKSI ROLE USER (ANTI BOCOR, FAIL-CLOSED) ---
        $idUnit = $this->resolveUnitScope();
        $whereClauseSql = "WHERE 1=1"; 
        $whereClauseDasar = "WHERE 1=1"; 
        $sqlParams = [];
        
        // Filter Role / Unit
        if ($idUnit !== null) {
            $dataProvider->query->andWhere(['pilihan_unit_id' => $idUnit]);
            $whereClauseSql .= " AND p.pilihan_unit_id = :idUnit";
            $whereClauseDasar .= " AND pilihan_unit_id = :idUnit";
            $sqlParams[':idUnit'] = $idUnit;
        }

        // Terapkan Filter Tahun ke DataProvider & Query Manual
        if (!empty($selectedTahun)) {
            $dataProvider->query->andWhere(new \yii\db\Expression('EXTRACT(YEAR FROM tanggal_daftar) = :tahun', [':tahun' => $selectedTahun]));
            $whereClauseSql .= " AND EXTRACT(YEAR FROM p.tanggal_daftar) = :tahun";
            $whereClauseDasar .= " AND EXTRACT(YEAR FROM tanggal_daftar) = :tahun";
            $sqlParams[':tahun'] = $selectedTahun;
        }

        $yearExpr = new \yii\db\Expression('EXTRACT(YEAR FROM tanggal_daftar) = :tahun', [':tahun' => $selectedTahun]);

        // --- 3. STATISTIK GENDER & TOTAL ---
        $totalPendaftar = PendaftaranPpdb::find()->andFilterWhere(['pilihan_unit_id' => $idUnit])->andWhere($yearExpr)->count(); 
        $totalLaki = PendaftaranPpdb::find()->where(['jenis_kelamin' => 'L'])->andFilterWhere(['pilihan_unit_id' => $idUnit])->andWhere($yearExpr)->count();
        $totalPerempuan = PendaftaranPpdb::find()->where(['jenis_kelamin' => 'P'])->andFilterWhere(['pilihan_unit_id' => $idUnit])->andWhere($yearExpr)->count();

        // --- 4. REKAP KOTAK UNIT PENDIDIKAN ---
        $unitStats = Yii::$app->db->createCommand("
            SELECT 
                COALESCE(u.nama_unit, CASE WHEN p.pilihan_unit_id = 0 THEN 'Hanya Mondok' ELSE 'Belum Milih' END) as nama_unit,
                COUNT(p.id) as total,
                SUM(CASE WHEN p.jenis_kelamin = 'L' THEN 1 ELSE 0 END) as total_l,
                SUM(CASE WHEN p.jenis_kelamin = 'P' THEN 1 ELSE 0 END) as total_p
            FROM pendaftaran_ppdb p
            LEFT JOIN unit_pendidikan u ON p.pilihan_unit_id = u.id
            $whereClauseSql
            GROUP BY p.pilihan_unit_id, u.nama_unit
        ", $sqlParams)->queryAll();

        // --- 5. DATA UNTUK CHART ANALYTICS ---
        $topKecamatan = Yii::$app->db->createCommand("
            SELECT COALESCE(NULLIF(TRIM(kecamatan), ''), 'Lainnya') as label, COUNT(id) as total 
            FROM pendaftaran_ppdb 
            $whereClauseDasar 
            AND kecamatan IS NOT NULL AND TRIM(kecamatan) != ''
            GROUP BY COALESCE(NULLIF(TRIM(kecamatan), ''), 'Lainnya') 
            ORDER BY total DESC 
            LIMIT 5
        ", $sqlParams)->queryAll();

        $topKabupaten = Yii::$app->db->createCommand("
            SELECT COALESCE(NULLIF(TRIM(kota_kabupaten), ''), 'Lainnya') as label, COUNT(id) as total 
            FROM pendaftaran_ppdb 
            $whereClauseDasar 
            AND kota_kabupaten IS NOT NULL AND TRIM(kota_kabupaten) != ''
            GROUP BY COALESCE(NULLIF(TRIM(kota_kabupaten), ''), 'Lainnya') 
            ORDER BY total DESC 
            LIMIT 5
        ", $sqlParams)->queryAll();

        $topProvinsi = Yii::$app->db->createCommand("
            SELECT COALESCE(NULLIF(TRIM(provinsi), ''), 'Lainnya') as label, COUNT(id) as total 
            FROM pendaftaran_ppdb 
            $whereClauseDasar 
            AND provinsi IS NOT NULL AND TRIM(provinsi) != ''
            GROUP BY COALESCE(NULLIF(TRIM(provinsi), ''), 'Lainnya') 
            ORDER BY total DESC 
            LIMIT 5
        ", $sqlParams)->queryAll();

        $topSekolah = Yii::$app->db->createCommand("
            SELECT COALESCE(NULLIF(TRIM(asal_sekolah), ''), 'Lainnya') as label, COUNT(id) as total 
            FROM pendaftaran_ppdb 
            $whereClauseDasar 
            AND asal_sekolah IS NOT NULL AND TRIM(asal_sekolah) != ''
            GROUP BY COALESCE(NULLIF(TRIM(asal_sekolah), ''), 'Lainnya') 
            ORDER BY total DESC 
            LIMIT 5
        ", $sqlParams)->queryAll();
        
        // 🌟 GRAFIK SUMBER INFORMASI PENDAFTARAN (DIAGRAM BATANG)
        $chartSumberInfo = Yii::$app->db->createCommand("
            SELECT COALESCE(NULLIF(TRIM(sumber_informasi), ''), 'Tidak Diketahui') as label, COUNT(id) as total 
            FROM pendaftaran_ppdb 
            $whereClauseDasar 
            GROUP BY COALESCE(NULLIF(TRIM(sumber_informasi), ''), 'Tidak Diketahui') 
            ORDER BY total DESC 
            LIMIT 8
        ", $sqlParams)->queryAll();

        // --- 6. REKAP KELULUSAN ---
        $totalLulus = PendaftaranPpdb::find()->where(['status_pendaftaran' => 'Lulus Tes'])->andFilterWhere(['pilihan_unit_id' => $idUnit])->andWhere($yearExpr)->count();
        $totalDiterima = PendaftaranPpdb::find()->where(['status_pendaftaran' => 'Diterima'])->andFilterWhere(['pilihan_unit_id' => $idUnit])->andWhere($yearExpr)->count();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'totalPendaftar' => $totalPendaftar,
            'totalLaki' => $totalLaki,
            'totalPerempuan' => $totalPerempuan,
            'totalLulus' => $totalLulus,
            'totalDiterima' => $totalDiterima,
            'unitStats' => $unitStats,
            'topKecamatan' => Json::htmlEncode($topKecamatan),
            'topKabupaten' => Json::htmlEncode($topKabupaten),
            'topProvinsi' => Json::htmlEncode($topProvinsi),
            'topSekolah' => Json::htmlEncode($topSekolah),
            'chartSumberInfo' => Json::htmlEncode($chartSumberInfo),
            'tahunFilter' => $tahunFilter,
            'selectedTahun' => $selectedTahun,
        ]);
    }

    // ========================================================
    // 🌟 CREATE, UPDATE, VIEW, DELETE (STANDAR YII2)
    // ========================================================
    public function actionCreate()
    {
        $idUnit = $this->resolveUnitScope();
        $model = new PendaftaranPpdb();
        $model->tanggal_daftar = date('Y-m-d');
        $model->status_pendaftaran = 'Baru';
        $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();
        if ($idUnit !== null) {
            $model->pilihan_unit_id = $idUnit;
        }
        if ($idUnit === null || $idUnit !== $pesantrenUnitId) {
            $model->tahun_masuk_sekolah = \common\models\Santri::resolveActiveTahunMasukSekolah($idUnit);
        }

        $prefix = "PPDB-" . date('Y') . "-";
        $generateNextNo = static function (string $prefix, int $attempt = 0): string {
            $lastData = PendaftaranPpdb::find()
                ->where(['like', 'no_pendaftaran', $prefix . '%', false])
                ->orderBy(['id' => SORT_DESC])
                ->one();
            $urut = $lastData ? ((int)substr((string)$lastData->no_pendaftaran, -4)) + 1 : 1;
            $urut += $attempt;
            return $prefix . str_pad((string)$urut, 4, "0", STR_PAD_LEFT);
        };
        $model->no_pendaftaran = $generateNextNo($prefix, 0);

        if ($model->load(Yii::$app->request->post())) {
            $model->created_by = Yii::$app->user->identity->username ?? 'Panitia';
            $model->santri_id = null;
            $model->token_daftar_ulang = null;
            if ($idUnit !== null) {
                $model->pilihan_unit_id = $idUnit;
            }

            $berkasFields = [
                'file_kk' => 'berkas_kk',
                'file_akta' => 'berkas_akta',
                'file_rapor' => 'berkas_rapor',
                'file_foto' => 'berkas_foto',
                'file_ijazah' => 'berkas_ijazah',
                'file_prestasi' => 'berkas_prestasi',
            ];
            // Clear any mass-assigned berkas_* strings before validating real uploads
            foreach ($berkasFields as $colName) {
                $model->$colName = null;
            }

            $privateDir = SecurityHelper::getPrivateStorageDir('berkas_ppdb');
            $allowedBerkasExts = ['pdf', 'jpg', 'jpeg', 'png'];
            $allowedBerkasMimes = ['application/pdf', 'image/jpeg', 'image/png'];
            $allowedFotoExts = ['jpg', 'jpeg', 'png', 'webp'];
            $allowedFotoMimes = ['image/jpeg', 'image/png', 'image/webp'];
            $uploadedSavedFiles = [];

            foreach ($berkasFields as $fileAttr => $colName) {
                $file = \yii\web\UploadedFile::getInstance($model, $fileAttr);
                if ($file) {
                    $exts = ($fileAttr === 'file_foto') ? $allowedFotoExts : $allowedBerkasExts;
                    $mimes = ($fileAttr === 'file_foto') ? $allowedFotoMimes : $allowedBerkasMimes;

                    $res = SecurityHelper::validateUpload($file, $exts, $mimes, 5 * 1024 * 1024);
                    if (empty($res['valid'])) {
                        Yii::$app->session->setFlash('error', "Berkas {$fileAttr}: " . Html::encode($res['error'] ?? 'File tidak valid.'));
                        continue;
                    }

                    $ext = $res['ext'];
                    $prefixFile = 'ppdb_' . str_replace('berkas_', '', $colName);
                    $newFilename = SecurityHelper::generateSafeFileName($prefixFile, $ext);
                    if ($file->saveAs($privateDir . DIRECTORY_SEPARATOR . $newFilename)) {
                        $model->$colName = $newFilename;
                        $uploadedSavedFiles[] = $newFilename;
                    }
                }
            }

            // Retry loop apabila terjadi tabrakan (collision) no_pendaftaran secara bersamaan
            $saved = false;
            for ($attempt = 0; $attempt < 5; $attempt++) {
                if ($attempt > 0 || empty(trim((string)$model->no_pendaftaran))) {
                    $model->no_pendaftaran = ($attempt < 4)
                        ? $generateNextNo($prefix, $attempt)
                        : ($prefix . strtoupper(bin2hex(random_bytes(3))));
                }
                try {
                    if ($model->save()) {
                        $saved = true;
                        break;
                    }
                    // Jika error hanya pada duplikasi no_pendaftaran, retry otomatis
                    if ($model->hasErrors('no_pendaftaran') && count($model->getErrors()) === 1) {
                        $model->clearErrors('no_pendaftaran');
                        continue;
                    }
                    break;
                } catch (\yii\db\IntegrityException $e) {
                    if ($attempt === 4) {
                        Yii::error('PPDB no_pendaftaran collision after retries: ' . $e->getMessage(), __METHOD__);
                        $model->addError('no_pendaftaran', 'Nomor pendaftaran bentrok. Silakan coba simpan kembali.');
                        break;
                    }
                }
            }

            if ($saved) {
                Yii::$app->session->setFlash('success', '✅ Pendaftar baru berhasil disimpan!');
                return $this->redirect(['view', 'id' => $model->id]);
            } else {
                foreach ($uploadedSavedFiles as $orphanFile) {
                    SecurityHelper::safeUnlink([$privateDir], $orphanFile);
                }
                Yii::$app->session->setFlash('error', '❌ Gagal menyimpan data. Silakan periksa kembali isian form.');
            }
        }
        return $this->render('create', ['model' => $model]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $idUnit = $this->resolveUnitScope();
        $origSantriId = $model->santri_id;
        $origToken = $model->token_daftar_ulang;
        $oldBerkas = [
            'berkas_kk' => $model->berkas_kk,
            'berkas_akta' => $model->berkas_akta,
            'berkas_rapor' => $model->berkas_rapor,
            'berkas_foto' => $model->berkas_foto,
            'berkas_ijazah' => $model->berkas_ijazah,
            'berkas_prestasi' => $model->berkas_prestasi,
        ];

        if ($model->load(Yii::$app->request->post())) {
            $model->santri_id = $origSantriId;
            $model->token_daftar_ulang = $origToken;
            if ($idUnit !== null) {
                $model->pilihan_unit_id = $idUnit;
            }

            $berkasFields = [
                'file_kk' => 'berkas_kk',
                'file_akta' => 'berkas_akta',
                'file_rapor' => 'berkas_rapor',
                'file_foto' => 'berkas_foto',
                'file_ijazah' => 'berkas_ijazah',
                'file_prestasi' => 'berkas_prestasi',
            ];
            // Restore old berkas values immediately against POST mass-assignment
            foreach ($oldBerkas as $colName => $oldVal) {
                $model->$colName = $oldVal;
            }

            $privateDir = SecurityHelper::getPrivateStorageDir('berkas_ppdb');
            $legacyDirs = [
                $privateDir,
                Yii::getAlias('@backend/web/uploads/berkas_ppdb'),
                Yii::getAlias('@frontend/web/uploads/berkas_ppdb'),
            ];

            $allowedBerkasExts = ['pdf', 'jpg', 'jpeg', 'png'];
            $allowedBerkasMimes = ['application/pdf', 'image/jpeg', 'image/png'];
            $allowedFotoExts = ['jpg', 'jpeg', 'png', 'webp'];
            $allowedFotoMimes = ['image/jpeg', 'image/png', 'image/webp'];

            foreach ($berkasFields as $fileAttr => $colName) {
                $file = \yii\web\UploadedFile::getInstance($model, $fileAttr);
                if ($file) {
                    $exts = ($fileAttr === 'file_foto') ? $allowedFotoExts : $allowedBerkasExts;
                    $mimes = ($fileAttr === 'file_foto') ? $allowedFotoMimes : $allowedBerkasMimes;

                    $res = SecurityHelper::validateUpload($file, $exts, $mimes, 5 * 1024 * 1024);
                    if (empty($res['valid'])) {
                        Yii::$app->session->setFlash('error', "Berkas {$fileAttr}: " . Html::encode($res['error'] ?? 'File tidak valid.'));
                        continue;
                    }

                    $ext = $res['ext'];
                    $prefixFile = 'ppdb_' . $model->id . '_' . str_replace('berkas_', '', $colName);
                    $newFilename = SecurityHelper::generateSafeFileName($prefixFile, $ext);
                    if ($file->saveAs($privateDir . DIRECTORY_SEPARATOR . $newFilename)) {
                        if (!empty($oldBerkas[$colName])) {
                            SecurityHelper::safeUnlink($legacyDirs, $oldBerkas[$colName]);
                        }
                        $model->$colName = $newFilename;
                    }
                }
            }

            try {
                if ($model->save()) {
                    if ($model->santri_id) {
                        $model->masukkanKeDatabaseSantri();
                    }
                    Yii::$app->session->setFlash('success', 'Data pendaftar berhasil diperbarui!');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (\yii\db\StaleObjectException $e) {
                Yii::$app->session->setFlash('error', 'Data telah diperbarui oleh pengguna lain. Silakan muat ulang halaman sebelum menyimpan perubahan.');
                return $this->redirect(['update', 'id' => $model->id]);
            }
        }
        return $this->render('update', ['model' => $model]);
    }

    public function actionView($id)
    {
        return $this->render('view', ['model' => $this->findModel($id)]);
    }

    public function actionDelete($id)
    {
        try {
            $model = $this->findModel($id);
            $nama = Html::encode($model->nama_lengkap ?? 'Pendaftar');
            $filesToDelete = [];
            foreach (['berkas_kk', 'berkas_akta', 'berkas_rapor', 'berkas_foto', 'berkas_ijazah', 'berkas_prestasi'] as $col) {
                if (!empty($model->$col)) {
                    $filesToDelete[] = $model->$col;
                }
            }
            if ($model->delete()) {
                $legacyDirs = [
                    SecurityHelper::getPrivateStorageDir('berkas_ppdb'),
                    Yii::getAlias('@backend/web/uploads/berkas_ppdb'),
                    Yii::getAlias('@frontend/web/uploads/berkas_ppdb'),
                ];
                foreach ($filesToDelete as $fileName) {
                    SecurityHelper::safeUnlink($legacyDirs, $fileName);
                }
                Yii::$app->session->setFlash('success', "✅ Data calon santri \"{$nama}\" berhasil dihapus.");
            } else {
                Yii::$app->session->setFlash('error', "❌ Gagal menghapus data pendaftar.");
            }
        } catch (\Exception $e) {
            Yii::error("Gagal menghapus pendaftar PPDB #{$id}: " . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus data pendaftar. Pastikan tidak ada data terkait yang masih aktif.");
        }
        return $this->redirect(['index']);
    }

    // ========================================================
    // 🌟 1. FITUR TERIMA SISWA & NOTIFIKASI WA OTOMATIS
    // ========================================================
    public function actionTerima($id)
    {
        $model = $this->findModel($id);

        // Cek kuota santri paket langganan SaaS sebelum menerima santri baru
        $alreadyHasSantri = !empty($model->santri_id) && \common\models\Santri::findOne((int)$model->santri_id) !== null;
        if (!$alreadyHasSantri && Yii::$app->has('tenantManager') && !Yii::$app->tenantManager->canAddStudent()) {
            Yii::$app->session->setFlash('error', '🛑 Batas kuota santri/siswa pada paket langganan Anda telah tercapai. Silakan tingkatkan paket langganan sebelum menerima calon santri baru.');
            return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
        }

        // Bungkus perubahan status, token daftar ulang, dan sinkronisasi database santri dalam 1 transaksi atomik
        try {
            $santri = Yii::$app->db->transaction(function () use ($model) {
                $model->status_pendaftaran = 'Diterima';
                $model->ensureToken();
                if (!$model->save(false)) {
                    throw new \RuntimeException('Gagal memperbarui status pendaftaran.');
                }
                return $model->masukkanKeDatabaseSantri();
            });
        } catch (\Throwable $e) {
            Yii::error("Gagal memproses penerimaan PPDB #{$id}: " . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', '❌ Gagal memproses penerimaan calon santri. Semua perubahan dibatalkan.');
            return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
        }

        $initialPass = $model->initialWaliPassword;

        // Kirim pesan notifikasi otomatis via WhatsApp Gateway (Fonnte)
        $resWa = $model->kirimNotifikasiWaPenerimaan($initialPass);
        $safeNama = Html::encode($model->nama_lengkap);
        $safeNis = Html::encode($santri->nis ?? '-');
        $safeHp = Html::encode($model->no_hp_ortu ?? '-');
        $passInfoHtml = '';
        if (!empty($initialPass)) {
            $safePass = Html::encode($initialPass);
            $passInfoHtml = "<br>• Akun Portal Wali Santri (tampil sekali): Username <code>{$safeNis}</code> | Password Awal: <code>{$safePass}</code>";
        }

        if ($resWa['success']) {
            Yii::$app->session->setFlash('success', "🎉 <b>Alhamdulillah!</b> Calon santri <b>{$safeNama}</b> berhasil <b>DITERIMA</b>.<br>• Data resmi masuk ke database santri dengan NIS: <b>{$safeNis}</b>.{$passInfoHtml}<br>• Notifikasi WhatsApp kelulusan &amp; link daftar ulang terkirim ke <b>{$safeHp}</b>.");
        } else {
            Yii::$app->session->setFlash('warning', "🎉 Calon santri <b>{$safeNama}</b> berhasil <b>DITERIMA</b> dan masuk database santri (NIS: <b>{$safeNis}</b>).{$passInfoHtml}<br>⚠️ Catatan WA Gateway: " . Html::encode($resWa['message'] ?? '') . ". Anda dapat mengirim ulang notifikasi WhatsApp sewaktu-waktu.");
        }

        return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
    }

    // ========================================================
    // 🌟 2. FITUR KIRIM ULANG NOTIFIKASI WA
    // ========================================================
    public function actionKirimWa($id)
    {
        $model = $this->findModel($id);
        if ($model->status_pendaftaran !== 'Diterima') {
            Yii::$app->session->setFlash('warning', "Calon santri ini belum berstatus 'Diterima'. Silakan klik tombol Terima Siswa terlebih dahulu.");
            return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
        }

        $userId = Yii::$app->user->id ?? 'guest';
        if (!SecurityHelper::checkRateLimit("ppdb_wa:{$userId}:{$model->id}", 3, 60)) {
            Yii::$app->session->setFlash('warning', "⏱️ Pengiriman pesan WhatsApp terlalu cepat. Silakan tunggu 1 menit sebelum mengirim ulang.");
            return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
        }

        $resWa = $model->kirimNotifikasiWaPenerimaan();
        $safeHp = Html::encode($model->no_hp_ortu ?? '-');

        if ($resWa['success']) {
            Yii::$app->session->setFlash('success', "✅ Pesan WhatsApp pemberitahuan kelulusan & tautan daftar ulang berhasil dikirimkan ulang ke nomor <b>{$safeHp}</b>.");
        } else {
            Yii::$app->session->setFlash('error', "❌ Gagal mengirimkan pesan WhatsApp: " . Html::encode($resWa['message'] ?? ''));
        }

        return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
    }

    // ========================================================
    // 🌟 3. FITUR VERIFIKASI BERKAS DAFTAR ULANG
    // ========================================================
    public function actionVerifikasiBerkas($id, $status = 'Terverifikasi')
    {
        $model = $this->findModel($id);
        $allowedStatuses = ['Belum Daftar Ulang', 'Menunggu Verifikasi', 'Terverifikasi', 'Ditolak'];
        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'Terverifikasi';
        }
        $model->status_daftar_ulang = $status;
        if ($model->save(false)) {
            $safeNama = Html::encode($model->nama_lengkap);
            $safeStatus = Html::encode($status);
            Yii::$app->session->setFlash('success', "Status berkas daftar ulang santri <b>{$safeNama}</b> diperbarui menjadi: <b>{$safeStatus}</b>.");
        } else {
            Yii::$app->session->setFlash('error', "Gagal memperbarui status berkas.");
        }
        return $this->redirect(SecurityHelper::safeRedirectBack(['view', 'id' => $model->id]));
    }

    // ========================================================
    // 🌟 4. FITUR DOWNLOAD / PREVIEW BERKAS
    // ========================================================
    public function actionDownloadBerkas($id, $jenis)
    {
        $allowedJenis = ['kk', 'akta', 'rapor', 'foto', 'ijazah', 'prestasi'];
        if (!in_array($jenis, $allowedJenis, true)) {
            throw new NotFoundHttpException('Jenis berkas tidak valid.');
        }

        $model = $this->findModel($id);
        $col = 'berkas_' . $jenis;
        if (empty($model->$col)) {
            throw new NotFoundHttpException('Berkas tidak ditemukan atau belum diunggah.');
        }

        $fileName = $model->$col;
        $filePath = SecurityHelper::resolveDocumentFile('berkas_ppdb', $fileName, [
            Yii::getAlias('@backend/web/uploads/berkas_ppdb'),
            Yii::getAlias('@frontend/web/uploads/berkas_ppdb'),
        ]);

        if (!$filePath) {
            throw new NotFoundHttpException('File fisik berkas tidak ditemukan di server.');
        }

        $safeDownloadName = SecurityHelper::sanitizeDownloadFilename($fileName, 'berkas_ppdb.pdf');
        $detectedMime = 'application/octet-stream';
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = (string)@finfo_file($finfo, $filePath);
                @finfo_close($finfo);
                if ($mime !== '') {
                    $detectedMime = $mime;
                }
            }
        }
        $inlineMimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
        $isInline = in_array($detectedMime, $inlineMimes, true);

        Yii::$app->response->headers->set('X-Content-Type-Options', 'nosniff');
        Yii::$app->response->headers->set('Content-Security-Policy', "default-src 'none'; sandbox");

        return Yii::$app->response->sendFile($filePath, $safeDownloadName, [
            'mimeType' => $isInline ? $detectedMime : 'application/octet-stream',
            'inline' => $isInline,
        ]);
    }

    // ========================================================
    // 🌟 FITUR EXPORT EXCEL (KUNCI ANTI BOCOR DATA)
    // ========================================================
    public function actionExportCsv()
    {
        $searchModel = new PendaftaranPpdbSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        
        // --- DETEKSI ROLE UNTUK EXPORT (FAIL-CLOSED) ---
        $idUnit = $this->resolveUnitScope();
        if ($idUnit !== null) {
            $dataProvider->query->andWhere(['pilihan_unit_id' => $idUnit]);
        }

        // Terapkan filter tahun PPDB (jika dikirim melalui query string)
        $rawTahun = Yii::$app->request->get('tahun');
        if ($rawTahun !== null && $rawTahun !== '' && ctype_digit((string)$rawTahun) && (int)$rawTahun >= 2000 && (int)$rawTahun <= 2100) {
            $dataProvider->query->andWhere(new \yii\db\Expression('EXTRACT(YEAR FROM tanggal_daftar) = :tahun', [':tahun' => (int)$rawTahun]));
        }

        $dataProvider->pagination = false; 
        $models = $dataProvider->models;

        // Eager-load peta UnitPendidikan sekali saja (hindari N+1 query di dalam loop)
        $unitMap = \yii\helpers\ArrayHelper::map(
            \common\models\UnitPendidikan::find()->select(['id', 'nama_unit'])->asArray()->all(),
            'id',
            'nama_unit'
        );

        $filename = 'Rekap_Pendaftar_PPDB_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);
        
        $output = fopen('php://output', 'w');
        fputs($output, "\xEF\xBB\xBF");
        fputcsv($output, ['No', 'No. Pendaftaran', 'Nama Lengkap', 'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 'Asal Sekolah', 'Unit Pilihan', 'Status Pendaftaran', 'No. WhatsApp', 'Kecamatan', 'Kabupaten', 'Provinsi', 'Prestasi']);

        $no = 1;
        foreach ($models as $model) {
            $unitName = 'Belum Milih';
            if ($model->pilihan_unit_id === 0 || $model->pilihan_unit_id === '0') {
                $unitName = 'Hanya Mondok';
            } elseif (!empty($model->pilihan_unit_id) && isset($unitMap[(int)$model->pilihan_unit_id])) {
                $unitName = $unitMap[(int)$model->pilihan_unit_id];
            }

            fputcsv($output, [
                $no++,
                SecurityHelper::sanitizeExcelCell($model->no_pendaftaran),
                SecurityHelper::sanitizeExcelCell($model->nama_lengkap),
                SecurityHelper::sanitizeExcelCell($model->jenis_kelamin),
                SecurityHelper::sanitizeExcelCell($model->tempat_lahir),
                SecurityHelper::sanitizeExcelCell($model->tanggal_lahir),
                SecurityHelper::sanitizeExcelCell($model->asal_sekolah),
                SecurityHelper::sanitizeExcelCell($unitName),
                SecurityHelper::sanitizeExcelCell($model->status_pendaftaran),
                SecurityHelper::sanitizeExcelCell($model->no_hp_ortu),
                SecurityHelper::sanitizeExcelCell($model->kecamatan),
                SecurityHelper::sanitizeExcelCell($model->kota_kabupaten),
                SecurityHelper::sanitizeExcelCell($model->provinsi),
                SecurityHelper::sanitizeExcelCell($model->prestasi),
            ]);
        }
        fclose($output);
        exit;
    }

    // ========================================================
    // 🌟 RESOLUSI SCOPE UNIT (FAIL-CLOSED UNTUK NON-GLOBAL)
    // ========================================================
    protected function resolveUnitScope(): ?int
    {
        $user = Yii::$app->user->identity;
        if (!$user) {
            throw new ForbiddenHttpException('Akses Ditolak: Sesi tidak valid.');
        }
        $role = strtolower($user->role ?? '');
        $isSuperAdmin = ($user->isSuperAdmin() || $user->isPengasuh() || $role === 'admin' || $role === '1');
        if ($isSuperAdmin) {
            return null;
        }
        $idUnit = (int)$user->getMappedUnitId();
        if ($idUnit <= 0) {
            throw new ForbiddenHttpException('Akses Ditolak: Akun Anda belum terpetakan ke unit pendidikan yang valid.');
        }
        return $idUnit;
    }

    // ========================================================
    // 🌟 PROTEKSI URL (MENCEGAH ADMIN NGETIK ID UNIT LAIN DI BROWSER)
    // ========================================================
    protected function findModel($id)
    {
        if (($model = PendaftaranPpdb::findOne($id)) !== null) {
            // --- PROTEKSI HARDCORE (Cek Otorisasi Data) ---
            $idUnit = $this->resolveUnitScope();
            if ($idUnit !== null && (int)$model->pilihan_unit_id !== $idUnit) {
                throw new ForbiddenHttpException('Akses Ditolak: Anda tidak memiliki wewenang untuk melihat atau mengubah data santri dari unit pendidikan lain.');
            }
            
            return $model;
        }
        throw new NotFoundHttpException('Data pendaftar tidak ditemukan.');
    }
}
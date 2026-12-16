<?php

namespace backend\controllers;

use Yii;
use common\models\Dapur;
use common\models\NilaiMadinRiwayat;
use common\models\Santri;
use common\models\SantriPulang;
use common\models\TahfidzSetoran;
use common\models\TahunAkademik;
use common\models\PenjengukanSantri;
use common\models\PelanggaranSantri;
use common\models\Presensi;
use common\models\Tagihan;
use common\models\RiwayatUangSaku;
use common\models\SantriSakit;
use common\models\SantriHaid;
use backend\models\SantriSearch;
use common\components\SecurityHelper;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;
use yii\helpers\Url;
use yii\helpers\Html;

/**
 * SantriController implements the CRUD actions for Santri model.
 */
class SantriController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => \yii\filters\AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'], // Harus sudah login
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!$user) {
                                return false;
                            }
                            $role = strtolower(trim((string)$user->role));
                            return (
                                $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || $user->isKepala()
                                || $user->isUnitAdmin()
                                || $role === 'admin'
                                || $role === 'superadmin'
                                || $role == 1
                                || $role === '1'
                                || strpos($role, 'admin_') !== false
                            );
                        }
                    ],
                    [
                        // Guru: akses read-only view/rapor/rapor-madin untuk santri di kelas/unit yang diajar
                        'actions' => ['view', 'rapor-madin', 'cetak-rapor', 'kelola-rapor', 'cetak-rapor-kemenag', 'download-berkas'], 
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!$user) {
                                return false;
                            }
                            $role = strtolower(trim((string)($user->role ?? '')));
                            return ($user->isGuru() || $role === 'guru');
                        }
                    ],
                    [
                        // Bendahara Pusat & Bendahara Madin/Pondok: diizinkan mengubah PIN E-Money Santri
                        'actions' => ['ubah-pin'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!$user) {
                                return false;
                            }
                            $role = strtolower(trim((string)$user->role));
                            $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();
                            $mappedUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : null;
                            return (
                                $user->isBendaharaPusat()
                                || in_array($role, ['bendahara_pusat', 'bendahara', 'bendahara_3', 'bendahara_madin', 'bendahara_pondok'], true)
                                || ($user->isBendaharaUnit() && $mappedUnitId !== null && (int)$mappedUnitId === $pesantrenUnitId)
                            );
                        }
                    ],
                    [
                        // 🌟 Scanner Cek Data Santri (Keamanan, Asrama, Guru, Admin)
                        'actions' => ['scan', 'cari-barcode'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!$user) return false;
                            $role = strtolower(trim((string)$user->role));
                            return $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || $user->isKepala()
                                || $user->isUnitAdmin()
                                || $user->isKeamanan()
                                || $user->isPetugasAsrama()
                                || $user->isGuru()
                                || $role === 'admin' 
                                || $role === 'superadmin' 
                                || $role == 1 
                                || $role === '1'
                                || strpos($role, 'admin_') === 0
                                || in_array($role, ['keamanan', 'petugas_keamanan', 'kamtib', 'petugas_asrama', 'piket_asrama', 'guru', 'pengasuh']);
                        }
                    ],
                ],
            ],
            'verbs' => [
                'class' => \yii\filters\VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'ubah-pin' => ['POST'],
                ],
            ],
        ];
    }
    /**
     * Lists all Santri models.
     */
public function actionIndex()
    {
        // 1. Panggil Model Pencarian (Semua logika filter unit/jabatan SUDAH diurus di sini)
        $searchModel = new \backend\models\SantriSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        // =========================================================
        // 2. PENCEGAT AKSI EXCEL (IKUTI FILTER HALAMAN)
        // =========================================================
        if (Yii::$app->request->get('export') === 'excel') {
            // PENTING: Matikan pagination agar SEMUA data yang terfilter ikut terambil, bukan cuma 20 baris pertama
            $dataProvider->pagination = false; 
            
            $filename = 'Data_Santri_Export_' . date('Ymd_His') . '.xls';
            header("Content-Type: application/vnd.ms-excel");
            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Cache-Control: max-age=0");
            
            return $this->renderPartial('export_excel', [
                'models' => $dataProvider->getModels(),
            ]);
        }

        // 3. Tampilkan ke Layar (View)
        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }
    /**
     * Displays a single Santri model.
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new Santri model.
     */
    public function actionCreate()
    {
        if (Yii::$app->has('tenantManager') && !Yii::$app->tenantManager->canAddStudent()) {
            Yii::$app->session->setFlash('error', 'Batas kuota santri/siswa untuk paket langganan Anda telah tercapai. Silakan tingkatkan paket langganan Anda.');
            return $this->redirect(['index']);
        }

        $model = new Santri();

        if ($model->load(Yii::$app->request->post())) {
            
            $user = Yii::$app->user->identity;
            
            // Ambil Mapped Unit ID secara aman
            $userUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : $user->unit_id;
            $roleUser = strtolower(trim((string)$user->role));
            
            // Ekstrak paksa jika unit_id user kosong tapi rolenya admin_x
            if (empty($userUnitId) && strpos($roleUser, 'admin_') === 0) {
                $userUnitId = (int)substr($roleUser, 6);
            }
            
            $isSuperadmin = ($user->isSuperAdmin() || $user->isPengasuh() || $user->role == 1 || $roleUser === 'admin' || $roleUser === 'superadmin');
            $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();
            $isAdminMadin = (!$isSuperadmin && ($roleUser === 'admin_3' || $roleUser === 'admin_madin' || $roleUser === 'admin_pondok' || (int)$userUnitId === $pesantrenUnitId));
            $isSekolahOnly = (Yii::$app->has('tenantManager') && Yii::$app->tenantManager->isSekolahOnly());

            // =======================================================
            // PROTEKSI ATRIBUT FINANSIAL & BERKAS DARI MASS-ASSIGNMENT
            // =======================================================
            $model->saldo_uang_saku = 0;
            $model->limit_harian_uang_saku = 0;
            $initialPin = (string)random_int(100000, 999999);
            $model->setPin($initialPin);
            $model->foto = null;
            $model->berkas_kk = null;
            $model->berkas_akta = null;
            $model->berkas_skl = null;
            $model->berkas_prestasi = null;
            $model->berkas_rapor = null;

            // =======================================================
            // FIX LOGIKA UNIT & RBAC TANGGAL MASUK PONDOK VS TAHUN MASUK SEKOLAH
            // =======================================================
            if ($isAdminMadin) {
                // KUNCI MATI ADMIN MADIN: Pastikan selalu "Hanya Mondok" (Kosong) dan tidak mengisi tahun masuk sekolah formal
                $model->unit_id = null;
                $model->kelas_id = null;
                $model->tahun_masuk_sekolah = null;
            } elseif (!$isSuperadmin) {
                // KUNCI MATI ADMIN FORMAL (MTs/MA/dll): Kunci ke unit sendiri & kelola tahun_masuk_sekolah (bukan tanggal masuk pondok)
                $model->unit_id = $userUnitId;
                if (empty($model->tahun_masuk_sekolah)) {
                    $model->tahun_masuk_sekolah = Santri::resolveActiveTahunMasukSekolah((int)$userUnitId);
                }
                if (!$isSekolahOnly) {
                    $model->tanggal_masuk = null;
                }
            } else {
                // Super Admin: bila memilih unit formal dan tahun_masuk_sekolah kosong, isi default tahun ajaran aktif
                if (!empty($model->unit_id) && (int)$model->unit_id !== $pesantrenUnitId && empty($model->tahun_masuk_sekolah)) {
                    $model->tahun_masuk_sekolah = Santri::resolveActiveTahunMasukSekolah((int)$model->unit_id);
                } elseif (empty($model->unit_id) || (int)$model->unit_id === $pesantrenUnitId) {
                    $model->tahun_masuk_sekolah = null;
                }
            }

            // =======================================================
            // PROSES UNGGAH FOTO BARU
            // =======================================================
            $allowedFotoExts = ['jpg', 'jpeg', 'png', 'webp'];
            $allowedFotoMimes = ['image/jpeg', 'image/png', 'image/webp'];
            $fileFoto = \yii\web\UploadedFile::getInstance($model, 'foto');
            if ($fileFoto) {
                $resFoto = SecurityHelper::validateUpload($fileFoto, $allowedFotoExts, $allowedFotoMimes, 5 * 1024 * 1024);
                if (!empty($resFoto['valid'])) {
                    $extFoto = $resFoto['ext'];
                    $namaFileBaru = SecurityHelper::generateSafeFileName('foto', $extFoto);
                    $folderPath = \Yii::getAlias('@backend/web/uploads/santri/');
                    
                    if (!is_dir($folderPath)) {
                        @mkdir($folderPath, 0755, true);
                    }

                    if ($fileFoto->saveAs($folderPath . $namaFileBaru)) {
                        $model->foto = $namaFileBaru; 
                    }
                } else {
                    Yii::$app->session->setFlash('error', 'Foto santri ditolak: ' . Html::encode($resFoto['error'] ?? 'Format foto tidak valid.'));
                }
            }

            // =======================================================
            // 🌟 UNGGAH BERKAS SANTRI (KK, AKTA, SKL, PRESTASI, RAPOR)
            // =======================================================
            $berkasMap = [
                'file_kk' => 'berkas_kk',
                'file_akta' => 'berkas_akta',
                'file_skl' => 'berkas_skl',
                'file_prestasi' => 'berkas_prestasi',
                'file_rapor' => 'berkas_rapor',
            ];
            $allowedBerkasExts = ['pdf', 'jpg', 'jpeg', 'png'];
            $allowedBerkasMimes = ['application/pdf', 'image/jpeg', 'image/png'];
            $privateBerkasDir = SecurityHelper::getPrivateStorageDir('berkas_santri');

            foreach ($berkasMap as $fileAttr => $colName) {
                $fileInst = \yii\web\UploadedFile::getInstance($model, $fileAttr);
                if ($fileInst) {
                    $resBerkas = SecurityHelper::validateUpload($fileInst, $allowedBerkasExts, $allowedBerkasMimes, 5 * 1024 * 1024);
                    if (!empty($resBerkas['valid'])) {
                        $extBerkas = $resBerkas['ext'];
                        $prefix = 'santri_' . str_replace('berkas_', '', $colName);
                        $newFileName = SecurityHelper::generateSafeFileName($prefix, $extBerkas);
                        if ($fileInst->saveAs($privateBerkasDir . DIRECTORY_SEPARATOR . $newFileName)) {
                            $model->$colName = $newFileName;
                        }
                    } else {
                        Yii::$app->session->setFlash('error', "Berkas {$fileAttr} ditolak: " . Html::encode($resBerkas['error'] ?? 'Format berkas tidak valid.'));
                    }
                }
            }

            if ($model->save()) {
                Yii::$app->session->setFlash(
                    'success',
                    "Data santri berhasil ditambahkan! PIN Awal Kantin/Bank Mini: <b>{$initialPin}</b> — catat &amp; sampaikan ke wali santri."
                );
                return $this->redirect(['view', 'id' => $model->id]);
            } else {
                Yii::$app->session->setFlash('error', 'Gagal menyimpan! Periksa kembali isian form.');
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id)
    {
        $user = Yii::$app->user->identity;
        $roleUser = strtolower(trim((string)($user->role ?? '')));
        if ($user && ($user->isGuru() || $roleUser === 'guru') && !$user->isSuperAdmin() && !$user->isUnitAdmin()) {
            throw new ForbiddenHttpException('Guru tidak memiliki wewenang untuk mengubah data induk santri.');
        }

        $model = $this->findModel($id);
        
        // =======================================================
        // SIMPAN JANGKAR: Ingat atribut sensitif asli sebelum load()
        // =======================================================
        $unitFormalAsli = $model->unit_id;
        $tanggalMasukAsli = $model->tanggal_masuk;
        $tahunMasukSekolahAsli = $model->tahun_masuk_sekolah;
        $fotoLama = $model->foto;
        $saldoAsli = $model->saldo_uang_saku;
        $limitAsli = $model->limit_harian_uang_saku;
        $pinAsli = $model->pin_transaksi;
        $berkasLama = [
            'berkas_kk' => $model->berkas_kk,
            'berkas_akta' => $model->berkas_akta,
            'berkas_skl' => $model->berkas_skl,
            'berkas_prestasi' => $model->berkas_prestasi,
            'berkas_rapor' => $model->berkas_rapor,
        ];

        if ($model->load(Yii::$app->request->post())) {
            
            // Pulihkan atribut finansial, PIN, foto, dan berkas agar tidak bisa dimanipulasi via POST mass-assignment
            $model->saldo_uang_saku = $saldoAsli;
            $model->limit_harian_uang_saku = $limitAsli;
            $model->pin_transaksi = $pinAsli;
            $model->foto = $fotoLama;
            foreach ($berkasLama as $colName => $oldVal) {
                $model->$colName = $oldVal;
            }

            $userUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : $user->unit_id;
            $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();
            $isSuperadmin = ($user->isSuperAdmin() || $user->isPengasuh() || $user->role == 1 || $roleUser === 'admin' || $roleUser === 'superadmin');
            $isAdminMadin = (!$isSuperadmin && ($roleUser === 'admin_3' || $roleUser === 'admin_madin' || $roleUser === 'admin_pondok' || (int)$userUnitId === $pesantrenUnitId));
            $isGuru = ($user->isGuru() || $roleUser === 'guru');
            $isSekolahOnly = (Yii::$app->has('tenantManager') && Yii::$app->tenantManager->isSekolahOnly());

            // =======================================================
            // ANTI-PEMBAJAKAN DATA (ANTI HIJACKING) + RBAC TANGGAL MASUK VS TAHUN MASUK SEKOLAH
            // =======================================================
            if ($isAdminMadin || $isGuru) {
                $model->unit_id = $unitFormalAsli;
                $model->tahun_masuk_sekolah = $tahunMasukSekolahAsli;
            } elseif (!$isSuperadmin) {
                $model->unit_id = $userUnitId;
                if (!$isSekolahOnly) {
                    $model->tanggal_masuk = $tanggalMasukAsli;
                }
            }

            // =======================================================
            // LOGIKA TAMBAHAN: PROSES UPDATE FOTO (GANTI/PERBARUI)
            // =======================================================
            $allowedFotoExts = ['jpg', 'jpeg', 'png', 'webp'];
            $allowedFotoMimes = ['image/jpeg', 'image/png', 'image/webp'];
            $fileFoto = \yii\web\UploadedFile::getInstance($model, 'foto');
            if ($fileFoto) {
                $resFoto = SecurityHelper::validateUpload($fileFoto, $allowedFotoExts, $allowedFotoMimes, 5 * 1024 * 1024);
                if (!empty($resFoto['valid'])) {
                    $extFoto = $resFoto['ext'];
                    $namaFileBaru = SecurityHelper::generateSafeFileName('foto', $extFoto);
                    $folderPath = \Yii::getAlias('@backend/web/uploads/santri/');

                    if (!is_dir($folderPath)) {
                        @mkdir($folderPath, 0755, true);
                    }

                    if ($fileFoto->saveAs($folderPath . $namaFileBaru)) {
                        $model->foto = $namaFileBaru;
                        if ($fotoLama) {
                            SecurityHelper::safeUnlink([\Yii::getAlias('@backend/web/uploads/santri')], $fotoLama);
                        }
                    }
                } else {
                    Yii::$app->session->setFlash('error', 'Foto santri ditolak: ' . Html::encode($resFoto['error'] ?? 'Format foto tidak valid.'));
                }
            }

            // =======================================================
            // 🌟 PROSES UPDATE BERKAS SANTRI (KK, AKTA, SKL, PRESTASI, RAPOR)
            // =======================================================
            $berkasMap = [
                'file_kk' => 'berkas_kk',
                'file_akta' => 'berkas_akta',
                'file_skl' => 'berkas_skl',
                'file_prestasi' => 'berkas_prestasi',
                'file_rapor' => 'berkas_rapor',
            ];
            $allowedBerkasExts = ['pdf', 'jpg', 'jpeg', 'png'];
            $allowedBerkasMimes = ['application/pdf', 'image/jpeg', 'image/png'];
            $privateBerkasDir = SecurityHelper::getPrivateStorageDir('berkas_santri');
            $legacyBerkasDirs = [
                $privateBerkasDir,
                \Yii::getAlias('@backend/web/uploads/berkas_santri'),
                \Yii::getAlias('@frontend/web/uploads/berkas_santri'),
            ];

            foreach ($berkasMap as $fileAttr => $colName) {
                $fileInst = \yii\web\UploadedFile::getInstance($model, $fileAttr);
                if ($fileInst) {
                    $resBerkas = SecurityHelper::validateUpload($fileInst, $allowedBerkasExts, $allowedBerkasMimes, 5 * 1024 * 1024);
                    if (!empty($resBerkas['valid'])) {
                        $extBerkas = $resBerkas['ext'];
                        $prefix = 'santri_' . $model->id . '_' . str_replace('berkas_', '', $colName);
                        $newFileName = SecurityHelper::generateSafeFileName($prefix, $extBerkas);
                        if ($fileInst->saveAs($privateBerkasDir . DIRECTORY_SEPARATOR . $newFileName)) {
                            if (!empty($berkasLama[$colName])) {
                                SecurityHelper::safeUnlink($legacyBerkasDirs, $berkasLama[$colName]);
                            }
                            $model->$colName = $newFileName;
                        }
                    } else {
                        Yii::$app->session->setFlash('error', "Berkas {$fileAttr} ditolak: " . Html::encode($resBerkas['error'] ?? 'Format berkas tidak valid.'));
                    }
                }
            }

            try {
                if ($model->save()) {
                    // Sinkronkan tahun_masuk_sekolah ke riwayat pendidikan aktif di unit yang sama (bila ada)
                    if (!empty($model->unit_id) && !empty($model->tahun_masuk_sekolah)) {
                        try {
                            \common\models\SantriRiwayatPendidikan::updateAll(
                                ['tahun_masuk_sekolah' => (int)$model->tahun_masuk_sekolah],
                                [
                                    'santri_id' => (int)$model->id,
                                    'unit_id' => (int)$model->unit_id,
                                    'status' => \common\models\SantriRiwayatPendidikan::STATUS_AKTIF,
                                ]
                            );
                        } catch (\Throwable $e) {}
                    }

                    if ($isGuru) {
                        Yii::$app->session->setFlash('success', '✅ Data santri berhasil diperbarui!');
                        return $this->redirect(['/sesi-absensi/portal-guru']);
                    }

                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (\yii\db\StaleObjectException $e) {
                Yii::$app->session->setFlash(
                    'error',
                    '⚠️ Data santri ini baru saja diubah oleh pengguna lain. Silakan muat ulang halaman dan periksa data terbaru sebelum menyimpan kembali.'
                );
                return $this->redirect(['update', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }
    /**
     * Deletes an existing Santri model.
     */
    public function actionDelete($id)
    {
        try {
            $model = $this->findModel($id);
            $nama = Html::encode($model->nama_lengkap ?? 'Santri');
            $model->delete();
            Yii::$app->session->setFlash('success', "✅ Data santri \"{$nama}\" berhasil dihapus.");
        } catch (\yii\db\IntegrityException $e) {
            Yii::$app->session->setFlash('error', "❌ Santri tidak dapat dihapus karena masih terkait dengan data presensi, riwayat tabungan/keuangan, kelas, atau nilai. Harap bersihkan data terkait terlebih dahulu.");
        } catch (\Exception $e) {
            Yii::error("Gagal menghapus santri #{$id}: " . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus santri. Silakan coba lagi atau hubungi administrator.");
        }

        return $this->redirect(['index']);
    }

    /**
     * Memeriksa apakah seorang guru berhak melihat/mengelola rapor santri tertentu
     */
    protected function canGuruAccessSantri($user, Santri $model): bool
    {
        $guru = $user->guru ?? \common\models\Guru::find()->where(['or', ['user_id' => $user->id], ['nip' => $user->username]])->one();
        if (!$guru) {
            return false;
        }

        // Kumpulkan seluruh kelas_id santri (formal, madin, dan anggota rombel KelasSantri)
        $kelasIds = array_filter([(int)$model->kelas_id, (int)$model->kelas_madin_id]);
        $rombelIds = \common\models\KelasSantri::find()
            ->select('kelas_id')
            ->where(['santri_id' => $model->id])
            ->column();
        foreach ($rombelIds as $kid) {
            if ((int)$kid > 0) {
                $kelasIds[] = (int)$kid;
            }
        }
        $kelasIds = array_values(array_unique($kelasIds));

        if (!empty($kelasIds)) {
            // Cek apakah guru adalah wali kelas (kelas.guru_id) dari kelas formal atau kelas madin santri
            $isWaliKelas = \common\models\Kelas::find()
                ->where(['id' => $kelasIds, 'guru_id' => $guru->id])
                ->exists();
            if ($isWaliKelas) {
                return true;
            }

            // Cek apakah guru mengampu mata pelajaran di kelas santri tersebut
            $isPengampuKelas = \common\models\Pengampu::find()
                ->where(['guru_id' => $guru->id, 'kelas_id' => $kelasIds])
                ->exists();
            if ($isPengampuKelas) {
                return true;
            }
        }

        return false;
    }

    // ========================================================
    // 🌟 FUNGSI PENCARIAN DATA (OTORISASI KETAT UNIT & GURU)
    // ========================================================
    protected function findModel($id)
    {
        $model = \common\models\Santri::findOne($id);

        if ($model !== null) {
            $user = \Yii::$app->user->identity;
            if (!$user) {
                throw new \yii\web\NotFoundHttpException('Data Santri tidak ditemukan atau Anda tidak berhak mengakses data ini.');
            }
            $role = strtolower(trim((string)$user->role));
            $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();

            // 1. Super Admin / Pengasuh / Kepala bebas akses semua unit
            if ($user->isSuperAdmin() || $user->isPengasuh() || $user->isKepala() || $role === 'admin' || $role === 'superadmin' || $role == 1 || $role === '1') {
                return $model;
            }

            // 1b. Bendahara Pusat & Bendahara Pondok/Madin khusus aksi ubah-pin
            if ($this->action && $this->action->id === 'ubah-pin') {
                $mappedUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : null;
                if (
                    $user->isBendaharaPusat()
                    || in_array($role, ['bendahara_pusat', 'bendahara', 'bendahara_3', 'bendahara_madin', 'bendahara_pondok'], true)
                    || ($user->isBendaharaUnit() && $mappedUnitId !== null && (int)$mappedUnitId === $pesantrenUnitId)
                ) {
                    return $model;
                }
            }

            // 2. Guru: Verifikasi bahwa santri berada di kelas yang diajar atau diwalikan oleh guru tersebut
            if ($user->isGuru() || $role === 'guru') {
                if ($this->canGuruAccessSantri($user, $model)) {
                    return $model;
                }
                throw new \yii\web\ForbiddenHttpException('Akses Ditolak: Santri ini tidak berada di kelas yang Anda ampu.');
            }

            // 3. Deteksi Unit ID Pengguna
            $userUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : (isset($user->unit_id) ? $user->unit_id : null);
            if (empty($userUnitId) && strpos($role, 'admin_') === 0) {
                $userUnitId = (int)substr($role, 6);
            }

            // 4. Admin Madin / Pesantren
            $isAdminMadin = ($role === 'admin_3' || $role === 'admin_madin' || $role === 'admin_pondok' || (int)$userUnitId === $pesantrenUnitId);
            if (!$isAdminMadin && !empty($userUnitId)) {
                $unitData = \common\models\UnitPendidikan::findOne($userUnitId);
                if ($unitData && preg_match('/madin|diniyah|pondok|pesantren/i', $unitData->nama_unit)) {
                    $isAdminMadin = true;
                }
            }

            if ($isAdminMadin) {
                $statusMukimClean = trim((string)$model->status_mukim);
                $isNonMukim = (strcasecmp($statusMukimClean, 'Non-Mukim') === 0);
                $isNotInMadinOrMukim = (empty($model->kelas_madin_id) && strcasecmp($statusMukimClean, 'Mukim') !== 0);
                if ($isNonMukim || $isNotInMadinOrMukim) {
                    throw new ForbiddenHttpException('Akses Ditolak: Admin Madin/Pondok tidak diperkenankan mengakses data santri Non-Mukim yang tidak terdaftar di kelas Madin.');
                }
                return $model;
            }

            // 5. Admin Unit Formal (MTs / MA / dll): Dibatasi hanya untuk santri di sekolah formalnya
            if ($user->isUnitAdmin() || strpos($role, 'admin_') !== false) {
                if ($userUnitId !== null && (int)$model->unit_id === (int)$userUnitId) {
                    return $model;
                }
            }
        }

        throw new \yii\web\NotFoundHttpException('Data Santri tidak ditemukan atau Anda tidak berhak mengakses data ini.');
    }

    // =========================================================
    // FITUR KENAIKAN KELAS & MUTASI KOLEKTIF (FULL INTEGRATION)
    // =========================================================
    public function actionKenaikanKelas()
    {
        $user = Yii::$app->user->identity;
        $roleUser = strtolower(trim((string)$user->role));
        $isSuperadmin = ($user->isSuperAdmin() || $user->isPengasuh() || $user->role == 1 || $roleUser === 'admin' || $roleUser === 'superadmin' || $roleUser === '1');
        $userUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : ($user->unit_id ?? null);
        if (empty($userUnitId) && strpos($roleUser, 'admin_') === 0) {
            $userUnitId = (int)substr($roleUser, 6);
        }

        $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();
        $isAdminMadin = (!$isSuperadmin && ($roleUser === 'admin_3' || $roleUser === 'admin_madin' || $roleUser === 'admin_pondok' || (int)$userUnitId === $pesantrenUnitId));
        $isAdminFormal = (!$isSuperadmin && !$isAdminMadin);

        $jenis_kelas = Yii::$app->request->get('jenis_kelas', 'formal'); 
        if ($isAdminFormal) {
            $jenis_kelas = 'formal';
        } elseif ($isAdminMadin) {
            $jenis_kelas = 'madin';
        } elseif (!in_array($jenis_kelas, ['formal', 'madin'], true)) {
            $jenis_kelas = 'formal';
        }

        $dari_kelas_id = Yii::$app->request->get('dari_kelas_id');
        if ($dari_kelas_id) {
            $cekKelasAsal = \common\models\Kelas::findOne($dari_kelas_id);
            if (!$cekKelasAsal) {
                $dari_kelas_id = null;
            } elseif ($jenis_kelas == 'madin' && (int)$cekKelasAsal->unit_id !== $pesantrenUnitId) {
                $dari_kelas_id = null;
            } elseif ($jenis_kelas == 'formal' && ((int)$cekKelasAsal->unit_id === $pesantrenUnitId || ($isAdminFormal && $userUnitId && (int)$cekKelasAsal->unit_id !== (int)$userUnitId))) {
                $dari_kelas_id = null;
            }
        }
        
        if (Yii::$app->request->isPost) {
            $selection = Yii::$app->request->post('selection'); 
            $ke_kelas_id = Yii::$app->request->post('ke_kelas_id');
            // Wajib kunci jenis_kelas berdasarkan role (jangan pernah percaya nilai POST dari unit admin)
            if ($isAdminFormal) {
                $jenis_kelas_post = 'formal';
            } elseif ($isAdminMadin) {
                $jenis_kelas_post = 'madin';
            } else {
                $rawJenisPost = (string)Yii::$app->request->post('jenis_kelas_post', $jenis_kelas);
                $jenis_kelas_post = in_array($rawJenisPost, ['formal', 'madin'], true) ? $rawJenisPost : 'formal';
            }
            $aksi_mutasi = Yii::$app->request->post('aksi_mutasi', 'pindah_kelas');

            if (empty($selection) || !is_array($selection)) {
                Yii::$app->session->setFlash('error', 'Gagal! Harap centang minimal 1 santri untuk diproses.');
                return $this->redirect(['kenaikan-kelas', 'dari_kelas_id' => $dari_kelas_id, 'jenis_kelas' => $jenis_kelas_post]);
            }

            $pk = \common\models\Santri::primaryKey()[0];
            $querySantri = \common\models\Santri::find()->where(['in', $pk, $selection]);
            if ($isAdminFormal && $userUnitId) {
                $querySantri->andWhere(['unit_id' => $userUnitId]);
            }
            $santris = $querySantri->all();

            if (empty($santris)) {
                Yii::$app->session->setFlash('error', 'Gagal! Tidak ada data santri yang valid atau Anda tidak memiliki izin mengakses santri ini.');
                return $this->redirect(['kenaikan-kelas', 'dari_kelas_id' => $dari_kelas_id, 'jenis_kelas' => $jenis_kelas_post]);
            }

            if ($aksi_mutasi === 'pindah_kelas') {
                if (empty($ke_kelas_id)) {
                    Yii::$app->session->setFlash('error', 'Gagal! Pastikan Anda memilih Kelas Tujuan untuk kenaikan / pemindahan.');
                    return $this->redirect(['kenaikan-kelas', 'dari_kelas_id' => $dari_kelas_id, 'jenis_kelas' => $jenis_kelas_post]);
                }

                if ($dari_kelas_id && (int)$ke_kelas_id === (int)$dari_kelas_id) {
                    Yii::$app->session->setFlash('error', 'Gagal! Kelas Tujuan tidak boleh sama dengan Kelas Asal.');
                    return $this->redirect(['kenaikan-kelas', 'dari_kelas_id' => $dari_kelas_id, 'jenis_kelas' => $jenis_kelas_post]);
                }

                $targetKelas = \common\models\Kelas::findOne($ke_kelas_id);
                if (!$targetKelas) {
                    Yii::$app->session->setFlash('error', 'Gagal! Kelas Tujuan tidak valid atau tidak ditemukan.');
                    return $this->redirect(['kenaikan-kelas', 'dari_kelas_id' => $dari_kelas_id, 'jenis_kelas' => $jenis_kelas_post]);
                }

                if ($isAdminFormal && $userUnitId && (int)$targetKelas->unit_id !== (int)$userUnitId) {
                    Yii::$app->session->setFlash('error', 'Gagal! Anda hanya dapat memindahkan santri ke kelas dalam unit sekolah Anda sendiri.');
                    return $this->redirect(['kenaikan-kelas', 'dari_kelas_id' => $dari_kelas_id, 'jenis_kelas' => $jenis_kelas_post]);
                }
                if (($isAdminMadin || $jenis_kelas_post === 'madin') && (int)$targetKelas->unit_id !== $pesantrenUnitId) {
                    Yii::$app->session->setFlash('error', 'Gagal! Kelas tujuan harus berupa kelas Madrasah Diniyah.');
                    return $this->redirect(['kenaikan-kelas', 'dari_kelas_id' => $dari_kelas_id, 'jenis_kelas' => $jenis_kelas_post]);
                }
                if ($jenis_kelas_post === 'formal' && (int)$targetKelas->unit_id === $pesantrenUnitId) {
                    Yii::$app->session->setFlash('error', 'Gagal! Kelas tujuan formal tidak boleh berupa kelas Madrasah Diniyah.');
                    return $this->redirect(['kenaikan-kelas', 'dari_kelas_id' => $dari_kelas_id, 'jenis_kelas' => $jenis_kelas_post]);
                }

                $berhasil = 0;
                try {
                    $berhasil = Yii::$app->db->transaction(function () use ($santris, $jenis_kelas_post, $ke_kelas_id, $dari_kelas_id, $targetKelas) {
                        $count = 0;
                        foreach ($santris as $santri) {
                            if ($jenis_kelas_post === 'madin') {
                                $santri->kelas_madin_id = (int)$ke_kelas_id;
                            } else {
                                $santri->kelas_id = (int)$ke_kelas_id;
                                if (!empty($targetKelas->unit_id)) {
                                    $santri->unit_id = (int)$targetKelas->unit_id;
                                }
                            }
                            $santri->is_naik_kelas = 1;

                            if ($santri->save(false)) {
                                // Sinkronisasi rombel KelasSantri
                                if ($dari_kelas_id) {
                                    \common\models\KelasSantri::deleteAll([
                                        'santri_id' => $santri->id,
                                        'kelas_id' => (int)$dari_kelas_id
                                    ]);
                                }

                                $cekAnggota = \common\models\KelasSantri::find()->where([
                                    'santri_id' => $santri->id,
                                    'kelas_id' => (int)$ke_kelas_id
                                ])->exists();

                                if (!$cekAnggota) {
                                    $anggotaBaru = new \common\models\KelasSantri();
                                    $anggotaBaru->santri_id = $santri->id;
                                    $anggotaBaru->kelas_id = (int)$ke_kelas_id;
                                    $anggotaBaru->tanggal_masuk = date('Y-m-d');
                                    $anggotaBaru->save(false);
                                }

                                $count++;
                            }
                        }
                        return $count;
                    });
                } catch (\Throwable $e) {
                    Yii::error('Kenaikan kelas pindah_kelas gagal: ' . $e->getMessage(), __METHOD__);
                    Yii::$app->session->setFlash('error', 'Terjadi kesalahan saat memproses kenaikan kelas. Semua perubahan dibatalkan.');
                    return $this->redirect(['kenaikan-kelas', 'dari_kelas_id' => $dari_kelas_id, 'jenis_kelas' => $jenis_kelas_post]);
                }

                $namaTarget = $targetKelas->nama_kelas . ($targetKelas->unit ? ' (' . $targetKelas->unit->nama_unit . ')' : '');
                Yii::$app->session->setFlash('success', "Alhamdulillah! Sebanyak {$berhasil} santri berhasil dinaikkan / dipindahkan ke {$namaTarget} dan disinkronisasikan ke rombel baru.");
                return $this->redirect(['kenaikan-kelas', 'dari_kelas_id' => $ke_kelas_id, 'jenis_kelas' => $jenis_kelas_post]);

            } elseif ($aksi_mutasi === 'lulus') {
                $berhasil = 0;
                $hasRiwayatTable = (Yii::$app->db->getTableSchema('santri_riwayat_pendidikan') !== null);
                $userId = Yii::$app->user->id;
                try {
                    $berhasil = Yii::$app->db->transaction(function () use ($santris, $jenis_kelas_post, $dari_kelas_id, $pesantrenUnitId, $hasRiwayatTable, $userId) {
                        $count = 0;
                        $todayDate = date('Y-m-d');
                        foreach ($santris as $santri) {
                            $origUnitId = ($jenis_kelas_post === 'madin') ? $pesantrenUnitId : (int)$santri->unit_id;
                            $origKelasId = ($jenis_kelas_post === 'madin') ? $santri->kelas_madin_id : $santri->kelas_id;
                            $origKelasObj = $origKelasId ? \common\models\Kelas::findOne($origKelasId) : null;

                            if ($jenis_kelas_post === 'madin') {
                                $santri->kelas_madin_id = null;
                            } else {
                                $santri->status_santri = 'Alumni';
                                $santri->status_aktif = 0;
                                $santri->kelas_id = null;
                            }
                            $santri->is_naik_kelas = 1;

                            if ($santri->save(false)) {
                                if ($dari_kelas_id) {
                                    \common\models\KelasSantri::deleteAll([
                                        'santri_id' => $santri->id,
                                        'kelas_id' => (int)$dari_kelas_id
                                    ]);
                                }

                                // Arsipkan riwayat pendidikan santri secara rapi saat lulus
                                if ($hasRiwayatTable && $origUnitId > 0) {
                                    $riwayatAktif = \common\models\SantriRiwayatPendidikan::find()
                                        ->where([
                                            'santri_id' => $santri->id,
                                            'unit_id' => $origUnitId,
                                            'status' => \common\models\SantriRiwayatPendidikan::STATUS_AKTIF,
                                        ])
                                        ->orderBy(['id' => SORT_DESC])
                                        ->one();

                                    $statusArsip = ($jenis_kelas_post === 'madin')
                                        ? \common\models\SantriRiwayatPendidikan::STATUS_LULUS
                                        : \common\models\SantriRiwayatPendidikan::STATUS_ALUMNI;

                                    if ($riwayatAktif) {
                                        $riwayatAktif->status = $statusArsip;
                                        $riwayatAktif->tanggal_selesai = $todayDate;
                                        if (empty($riwayatAktif->nama_kelas_snapshot) && $origKelasObj) {
                                            $riwayatAktif->nama_kelas_snapshot = $origKelasObj->nama_kelas;
                                        }
                                        $riwayatAktif->catatan = trim(($riwayatAktif->catatan ? $riwayatAktif->catatan . ' | ' : '') . 'Lulus via proses kelulusan massal (' . $todayDate . ')');
                                        $riwayatAktif->save(false);
                                    } else {
                                        $activeTa = \common\models\TahunAkademik::find()
                                            ->where(['unit_id' => $origUnitId, 'status_aktif' => 1])
                                            ->orderBy(['id' => SORT_DESC])
                                            ->one()
                                            ?: \common\models\TahunAkademik::find()->where(['status_aktif' => 1])->orderBy(['id' => SORT_DESC])->one();
                                        $unitObj = \common\models\UnitPendidikan::findOne($origUnitId);

                                        $riwayat = new \common\models\SantriRiwayatPendidikan();
                                        $riwayat->santri_id = $santri->id;
                                        $riwayat->unit_id = $origUnitId;
                                        $riwayat->kelas_id = $origKelasId ?: null;
                                        $riwayat->tahun_akademik_id = $activeTa ? $activeTa->id : null;
                                        $riwayat->tahun_ajaran = $activeTa ? (string)$activeTa->nama_tahun : (date('Y') . '/' . ((int)date('Y') + 1));
                                        $riwayat->jenjang = $unitObj ? (string)$unitObj->nama_unit : null;
                                        $riwayat->nama_kelas_snapshot = $origKelasObj ? (string)$origKelasObj->nama_kelas : null;
                                        $riwayat->status = $statusArsip;
                                        $riwayat->sumber = 'kenaikan_kelas';
                                        $riwayat->tanggal_selesai = $todayDate;
                                        $riwayat->tahun_masuk_sekolah = ($jenis_kelas_post !== 'madin' && !empty($santri->tahun_masuk_sekolah)) ? (int)$santri->tahun_masuk_sekolah : null;
                                        $riwayat->catatan = 'Arsip otomatis kelulusan massal (' . $todayDate . ')';
                                        $riwayat->created_by = $userId;
                                        $riwayat->save(false);
                                    }
                                }

                                $count++;
                            }
                        }
                        return $count;
                    });
                } catch (\Throwable $e) {
                    Yii::error('Kenaikan kelas lulus gagal: ' . $e->getMessage(), __METHOD__);
                    Yii::$app->session->setFlash('error', 'Terjadi kesalahan saat memproses kelulusan. Semua perubahan dibatalkan.');
                    return $this->redirect(['kenaikan-kelas', 'dari_kelas_id' => $dari_kelas_id, 'jenis_kelas' => $jenis_kelas_post]);
                }

                Yii::$app->session->setFlash('success', "Alhamdulillah! Sebanyak {$berhasil} santri berhasil diproses Kelulusan, riwayat pendidikan diarsipkan, dan status diperbarui.");
                return $this->redirect(['kenaikan-kelas', 'dari_kelas_id' => $dari_kelas_id, 'jenis_kelas' => $jenis_kelas_post]);

            } elseif ($aksi_mutasi === 'mutasi_keluar') {
                $berhasil = 0;
                try {
                    $berhasil = Yii::$app->db->transaction(function () use ($santris, $jenis_kelas_post, $dari_kelas_id) {
                        $count = 0;
                        foreach ($santris as $santri) {
                            $santri->status_santri = 'Mutasi Keluar';
                            $santri->status_aktif = 0;
                            if ($jenis_kelas_post === 'madin') {
                                $santri->kelas_madin_id = null;
                            } else {
                                $santri->kelas_id = null;
                            }

                            if ($santri->save(false)) {
                                if ($dari_kelas_id) {
                                    \common\models\KelasSantri::deleteAll([
                                        'santri_id' => $santri->id,
                                        'kelas_id' => (int)$dari_kelas_id
                                    ]);
                                }
                                $count++;
                            }
                        }
                        return $count;
                    });
                } catch (\Throwable $e) {
                    Yii::error('Kenaikan kelas mutasi_keluar gagal: ' . $e->getMessage(), __METHOD__);
                    Yii::$app->session->setFlash('error', 'Terjadi kesalahan saat memproses mutasi keluar. Semua perubahan dibatalkan.');
                    return $this->redirect(['kenaikan-kelas', 'dari_kelas_id' => $dari_kelas_id, 'jenis_kelas' => $jenis_kelas_post]);
                }

                Yii::$app->session->setFlash('success', "Sebanyak {$berhasil} santri berhasil diproses Mutasi Keluar (Status Non-Aktif).");
                return $this->redirect(['kenaikan-kelas', 'dari_kelas_id' => $dari_kelas_id, 'jenis_kelas' => $jenis_kelas_post]);
            }
        }

        $query = \common\models\Santri::find()->where(['status_aktif' => 1]);
        
        if ($dari_kelas_id) {
            $subQueryKs = \common\models\KelasSantri::find()->select('santri_id')->where(['kelas_id' => $dari_kelas_id]);
            if ($jenis_kelas == 'madin') {
                $query->andWhere(['or', ['kelas_madin_id' => $dari_kelas_id], ['id' => $subQueryKs]]);
            } else {
                $query->andWhere(['or', ['kelas_id' => $dari_kelas_id], ['id' => $subQueryKs]]);
            }
        } else {
            $query->andWhere('1=0'); 
        }

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'pagination' => false, 
            'sort' => ['defaultOrder' => ['nama_lengkap' => SORT_ASC]]
        ]);

        return $this->render('kenaikan-kelas', [
            'dataProvider' => $dataProvider,
            'dari_kelas_id' => $dari_kelas_id,
            'jenis_kelas' => $jenis_kelas,
        ]);
    }
    /**
     * Ambil TahunAkademik aktif untuk unit tertentu (fallback ke TahunAkademik aktif terbaru).
     */
    protected function resolveActiveTahunAkademik(?int $unitId = null): ?\common\models\TahunAkademik
    {
        if ($unitId !== null && $unitId > 0) {
            $ta = \common\models\TahunAkademik::find()
                ->where(['unit_id' => $unitId, 'status_aktif' => 1])
                ->orderBy(['id' => SORT_DESC])
                ->one();
            if ($ta) {
                return $ta;
            }
        }
        return \common\models\TahunAkademik::find()
            ->where(['status_aktif' => 1])
            ->orderBy(['id' => SORT_DESC])
            ->one();
    }

    /**
     * Filter query Nilai berdasarkan TahunAkademik aktif (tahun_akademik_id + semester bila tersedia).
     */
    protected function applyActiveTahunAkademikFilter(\yii\db\ActiveQuery $queryNilai, ?\common\models\TahunAkademik $activeTa): void
    {
        if (!$activeTa) {
            return;
        }
        $queryNilai->andWhere(['pengampu.tahun_akademik_id' => (int)$activeTa->id]);
        if (!empty($activeTa->semester)) {
            $semLower = strtolower(trim((string)$activeTa->semester));
            $queryNilai->andWhere([
                'or',
                ['pengampu.semester' => null],
                ['pengampu.semester' => ''],
                ['LOWER(TRIM(pengampu.semester))' => $semLower],
            ]);
        }
    }

    // =========================================================
    // FITUR CETAK RAPOR DINAMIS (FORMAL VS MADIN)
    // =========================================================
    public function actionCetakRapor($id, $type = 'formal')
    {
        $this->layout = 'blank'; 
        
        $santri = $this->findModel($id);
        $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();

        // Ambil data nilai berdasarkan parameter tipe rapor yang diminta + filter TahunAkademik aktif
        $queryNilai = \common\models\Nilai::find()
            ->joinWith('pengampu')
            ->where(['nilai.santri_id' => $santri->id]);

        if ($type === 'madin') {
            $queryNilai->andWhere(['pengampu.unit_id' => $pesantrenUnitId]);
            $activeTa = $this->resolveActiveTahunAkademik($pesantrenUnitId);
        } else {
            $queryNilai->andWhere(['!=', 'pengampu.unit_id', $pesantrenUnitId]);
            $activeTa = $this->resolveActiveTahunAkademik($santri->unit_id ? (int)$santri->unit_id : null);
        }
        $this->applyActiveTahunAkademikFilter($queryNilai, $activeTa);
        $daftarNilai = $queryNilai->all();

        return $this->render('cetak-rapor', [
            'santri' => $santri,
            'daftarNilai' => $daftarNilai,
            'type' => $type, // Kirim tipe rapor ke View
        ]);
    }
    // =========================================================
    // 1. HALAMAN DASHBOARD KELOLA RAPOR (MONITORING SEBELUM CETAK)
    // =========================================================
    public function actionKelolaRapor($id)
    {
        $santri = $this->findModel($id);
        $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();
        $activeTa = $this->resolveActiveTahunAkademik($santri->unit_id ? (int)$santri->unit_id : null);

        // Ambil Data Nilai Formal pada Tahun Akademik aktif
        $queryNilai = \common\models\Nilai::find()
            ->joinWith('pengampu')
            ->where(['nilai.santri_id' => $santri->id])
            ->andWhere(['!=', 'pengampu.unit_id', $pesantrenUnitId]);
        $this->applyActiveTahunAkademikFilter($queryNilai, $activeTa);
        $daftarNilai = $queryNilai->all();

        // Rentang tahun berjalan (atau tahun ajaran aktif) untuk hitung presensi
        $yearStart = date('Y') . '-01-01 00:00:00';
        $nextYearStart = ((int)date('Y') + 1) . '-01-01 00:00:00';
        if ($activeTa && preg_match('/^(\d{4})\s*\/\s*(\d{4})/', (string)$activeTa->nama_tahun, $m)) {
            $yearStart = $m[1] . '-07-01 00:00:00';
            $nextYearStart = $m[2] . '-07-01 00:00:00';
        }

        $qPresensiYear = \common\models\Presensi::find()
            ->where(['santri_id' => $santri->id])
            ->andWhere(['>=', 'waktu_scan', $yearStart])
            ->andWhere(['<', 'waktu_scan', $nextYearStart]);

        // Ambil Data Kehadiran (hitung semua varian S/Sakit, I/Izin, A/Alpa/Alfa pada tahun berjalan)
        $kehadiran = [
            'S' => (int)(clone $qPresensiYear)->andWhere(['in', 'status_kehadiran', ['S', 'Sakit']])->count(),
            'I' => (int)(clone $qPresensiYear)->andWhere(['in', 'status_kehadiran', ['I', 'Izin']])->count(),
            'A' => (int)(clone $qPresensiYear)->andWhere(['in', 'status_kehadiran', ['A', 'Alpa', 'Alfa']])->count(),
        ];

        return $this->render('kelola-rapor', [
            'santri' => $santri,
            'daftarNilai' => $daftarNilai,
            'kehadiran' => $kehadiran,
        ]);
    }

    // =========================================================
    // 2. MESIN CETAK RAPOR RESMI KEMENAG (FORMAT MTs YASPI)
    // =========================================================
    public function actionCetakRaporKemenag($id)
    {
        $this->layout = 'blank'; 
        
        $santri = $this->findModel($id);
        $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();
        $activeTa = $this->resolveActiveTahunAkademik($santri->unit_id ? (int)$santri->unit_id : null);
        
        // Ambil Data Nilai Formal pada Tahun Akademik aktif
        $queryNilai = \common\models\Nilai::find()
            ->joinWith('pengampu')
            ->where(['nilai.santri_id' => $santri->id])
            ->andWhere(['!=', 'pengampu.unit_id', $pesantrenUnitId]);
        $this->applyActiveTahunAkademikFilter($queryNilai, $activeTa);
        $daftarNilai = $queryNilai->all();

        // Tangkap data dari Form Kelola Rapor (POST)
        $postData = Yii::$app->request->post();
        
        return $this->render('cetak-rapor-kemenag', [
            'santri' => $santri,
            'daftarNilai' => $daftarNilai,
            'postData' => $postData, // Data ekstrakurikuler, catatan, kenaikan
        ]);
    }
    // ========================================================
    // 🌟 FUNGSI UNTUK MENGGANTI PIN E-MONEY SANTRI
    // ========================================================
    public function actionUbahPin($id)
    {
        $model = $this->findModel($id);

        if (Yii::$app->request->isPost) {
            $pinBaru = trim((string)Yii::$app->request->post('pin_baru', ''));
            $konfirmasiPin = trim((string)Yii::$app->request->post('konfirmasi_pin', ''));

            // Validasi 1: Apakah PIN dan Konfirmasi sama?
            if ($pinBaru !== $konfirmasiPin) {
                Yii::$app->session->setFlash('error', '❌ Gagal: Konfirmasi PIN tidak sama!');
            } 
            // Validasi 2: Apakah berupa 6 digit angka?
            elseif (strlen($pinBaru) !== 6 || !ctype_digit($pinBaru)) {
                Yii::$app->session->setFlash('error', '❌ Gagal: PIN harus persis 6 digit angka!');
            } 
            // Validasi Lolos -> Hash PIN & Simpan ke Database
            else {
                if (method_exists($model, 'setPin')) {
                    $model->setPin($pinBaru);
                } else {
                    $model->pin_transaksi = Yii::$app->security->generatePasswordHash($pinBaru);
                }
                if ($model->save(false, ['pin_transaksi'])) {
                    $user = Yii::$app->user->identity;
                    \common\models\AuditLog::record('ubah_pin', 'Santri', $model->id, null, [
                        'changed_by' => $user ? $user->username : 'system',
                    ]);
                    Yii::$app->session->setFlash('success', '✅ PIN E-Money berhasil diperbarui!');
                } else {
                    Yii::$app->session->setFlash('error', '❌ Terjadi kesalahan saat menyimpan ke database.');
                }
            }
        }

        // Kembali ke halaman sebelumnya secara aman
        return $this->redirect(SecurityHelper::safeRedirectBack(['view', 'id' => $id]));
    }

    public function actionRaporMadin($id)
    {
        // Cari data santri berdasarkan ID
        $model = $this->findModel($id);
        $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();

        // Daftar Tahun Ajaran untuk selector historis
        $taRecords = TahunAkademik::find()
            ->orderBy(['status_aktif' => SORT_DESC, 'id' => SORT_DESC])
            ->all();
        $tahunAjaranList = [];
        foreach ($taRecords as $ta) {
            $label = $ta->nama_tahun . ($ta->semester ? ' (' . $ta->semester . ')' : '');
            if ((int)$ta->status_aktif === 1) {
                $label .= ' - Aktif';
            }
            $tahunAjaranList[(int)$ta->id] = $label;
        }

        $activeTa = $this->resolveActiveTahunAkademik($pesantrenUnitId);
        $defaultTaId = $activeTa ? (int)$activeTa->id : (!empty($taRecords) ? (int)$taRecords[0]->id : 0);
        $defaultSem = ($activeTa && strcasecmp(trim((string)$activeTa->semester), 'Genap') === 0)
            ? NilaiMadinRiwayat::SEMESTER_GENAP
            : NilaiMadinRiwayat::SEMESTER_GANJIL;

        $req = Yii::$app->request;
        $tahunAjaranId = (int)$req->post('tahun_ajaran_id', $req->get('tahun_ajaran_id', $defaultTaId));
        if ($tahunAjaranId <= 0) {
            $tahunAjaranId = $defaultTaId;
        }
        $semesterRaw = trim((string)$req->post('semester', $req->get('semester', $defaultSem)));
        $semester = (strcasecmp($semesterRaw, NilaiMadinRiwayat::SEMESTER_GENAP) === 0)
            ? NilaiMadinRiwayat::SEMESTER_GENAP
            : NilaiMadinRiwayat::SEMESTER_GANJIL;

        $numericGradeCols = array_keys(NilaiMadinRiwayat::getStandardMapelLabels());
        $nonNegativeIntCols = [
            'absen_sakit_madin', 'absen_izin_madin', 'absen_alpha_madin',
            'madin_sakit', 'madin_izin', 'madin_alpha',
        ];
        $allowedRaporCols = array_merge(
            $numericGradeCols,
            $nonNegativeIntCols,
            [
                'tingkatan_quran', 'surat_terakhir', 'ayat_terakhir', 'predikat_quran',
                'sikap_akhlak', 'sikap_kerajinan', 'sikap_kebersihan',
                'catatan_ustadz', 'status_kenaikan_madin',
                'nilai_jamaah', 'ket_jamaah',
                'madin_adab', 'madin_disiplin', 'madin_rapi', 'madin_bersih', 'madin_catatan',
            ]
        );

        // Muat nilai historis dari nilai_madin_riwayat (fallback ke kolom santri jika belum ada riwayat pada periode ini)
        $riwayatMap = ($tahunAjaranId > 0)
            ? NilaiMadinRiwayat::getMapForPeriod((int)$model->id, $tahunAjaranId, $semester)
            : [];

        $nilaiMapelValues = [];
        foreach ($numericGradeCols as $mKey) {
            if (array_key_exists($mKey, $riwayatMap)) {
                $nilaiMapelValues[$mKey] = $riwayatMap[$mKey];
                if ($model->hasAttribute($mKey)) {
                    $model->$mKey = $riwayatMap[$mKey];
                }
            } elseif ($model->hasAttribute($mKey)) {
                $nilaiMapelValues[$mKey] = $model->$mKey;
            } else {
                $nilaiMapelValues[$mKey] = null;
            }
        }
        foreach ($nonNegativeIntCols as $aKey) {
            if (array_key_exists($aKey, $riwayatMap) && $model->hasAttribute($aKey)) {
                $model->$aKey = $riwayatMap[$aKey];
            }
        }

        if ($req->isPost) {
            $postSantri = $req->post('Santri', []);
            $postRiwayat = $req->post('NilaiMadinRiwayat', []);
            if (!is_array($postSantri)) {
                $postSantri = [];
            }
            if (!is_array($postRiwayat)) {
                $postRiwayat = [];
            }

            $updatedCols = [];
            $validationErrors = [];
            $riwayatToUpsert = [];

            // Proses nilai mapel historis (bisa dikirim dari NilaiMadinRiwayat[...] atau Santri[...])
            foreach ($numericGradeCols as $col) {
                $hasInput = array_key_exists($col, $postRiwayat) || array_key_exists($col, $postSantri);
                if (!$hasInput) {
                    continue;
                }
                $rawVal = array_key_exists($col, $postRiwayat) ? $postRiwayat[$col] : $postSantri[$col];
                if ($rawVal === '' || $rawVal === null) {
                    $riwayatToUpsert[$col] = null;
                    $nilaiMapelValues[$col] = null;
                    if ($model->hasAttribute($col)) {
                        $model->$col = null;
                        $updatedCols[] = $col;
                    }
                } elseif (!is_numeric($rawVal) || (float)$rawVal < 0 || (float)$rawVal > 100) {
                    $label = NilaiMadinRiwayat::getStandardMapelLabels()[$col] ?? $model->getAttributeLabel($col);
                    $validationErrors[] = $label . ' harus berupa angka antara 0 sampai 100.';
                    continue;
                } else {
                    $valInt = (int)round((float)$rawVal);
                    $riwayatToUpsert[$col] = $valInt;
                    $nilaiMapelValues[$col] = $valInt;
                    if ($model->hasAttribute($col)) {
                        $model->$col = $valInt;
                        $updatedCols[] = $col;
                    }
                }
            }

            // Proses kolom kehadiran & kepribadian Madin
            foreach ($allowedRaporCols as $col) {
                if (in_array($col, $numericGradeCols, true)) {
                    continue;
                }
                if (array_key_exists($col, $postSantri) && $model->hasAttribute($col)) {
                    $rawVal = $postSantri[$col];
                    if (in_array($col, $nonNegativeIntCols, true)) {
                        if ($rawVal === '' || $rawVal === null) {
                            $model->$col = 0;
                            $riwayatToUpsert[$col] = 0;
                        } elseif (!is_numeric($rawVal) || (int)$rawVal < 0) {
                            $validationErrors[] = $model->getAttributeLabel($col) . ' harus berupa bilangan bulat >= 0.';
                            continue;
                        } else {
                            $model->$col = (int)$rawVal;
                            $riwayatToUpsert[$col] = (int)$rawVal;
                        }
                    } else {
                        $model->$col = $rawVal;
                    }
                    $updatedCols[] = $col;
                }
            }

            if (!empty($validationErrors)) {
                Yii::$app->session->setFlash('error', 'Gagal menyimpan Rapor Madin: ' . Html::encode(implode(' ', $validationErrors)));
                return $this->render('rapor-madin', [
                    'model' => $model,
                    'tahunAjaranList' => $tahunAjaranList,
                    'tahunAjaranId' => $tahunAjaranId,
                    'semester' => $semester,
                    'nilaiMapelValues' => $nilaiMapelValues,
                ]);
            }

            $updatedBy = Yii::$app->user->id ?? null;
            $tx = Yii::$app->db->beginTransaction();
            try {
                // 1. Simpan ke nilai_madin_riwayat (histori per tahun ajaran & semester)
                if ($tahunAjaranId > 0 && !empty($riwayatToUpsert)) {
                    foreach ($riwayatToUpsert as $mKey => $mVal) {
                        NilaiMadinRiwayat::upsertNilai((int)$model->id, $tahunAjaranId, $semester, $mKey, $mVal, $updatedBy);
                    }
                }

                // 2. Sinkronkan ke kolom tabel santri demi kompatibilitas tampilan lama
                if (!empty($updatedCols)) {
                    $model->save(false, array_values(array_unique($updatedCols)));
                }

                $tx->commit();
                Yii::$app->session->setFlash('success', "Alhamdulillah! Data Rapor Madin (Semester {$semester}) berhasil disimpan ke riwayat nilai & profil santri.");
                return $this->redirect(['rapor-madin', 'id' => $model->id, 'tahun_ajaran_id' => $tahunAjaranId, 'semester' => $semester]);
            } catch (\Throwable $e) {
                $tx->rollBack();
                Yii::error('actionRaporMadin save failed: ' . $e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', 'Terjadi kesalahan saat menyimpan Rapor Madin. Silakan coba lagi.');
            }
        }

        // Tampilkan halaman form
        return $this->render('rapor-madin', [
            'model' => $model,
            'tahunAjaranList' => $tahunAjaranList,
            'tahunAjaranId' => $tahunAjaranId,
            'semester' => $semester,
            'nilaiMapelValues' => $nilaiMapelValues,
        ]);
    }

    /**
     * Halaman Scanner Cek Profil & Data Lengkap Santri
     */
    public function actionScan()
    {
        return $this->render('scan', [
            'initialBarcode' => Yii::$app->request->get('barcode', ''),
        ]);
    }

    /**
     * AJAX Endpoint untuk mencari data santri berdasarkan barcode / NIS
     */
    public function actionCariBarcode()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $barcode = trim((string)Yii::$app->request->post('barcode', ''));
        if (empty($barcode)) {
            $barcode = trim((string)Yii::$app->request->get('barcode', ''));
        }

        if (empty($barcode)) {
            return [
                'success' => false,
                'message' => 'Barcode atau NIS tidak boleh kosong!',
                'status_suara' => 'error'
            ];
        }

        $querySantri = Santri::find()
            ->where(['or',
                ['barcode' => $barcode],
                ['nis' => $barcode],
                ['nisn' => $barcode],
            ]);

        $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();
        $user = Yii::$app->user->identity;
        $role = strtolower(trim((string)($user->role ?? '')));
        $isSuperAdmin = $user && ($user->isSuperAdmin() || $user->isPengasuh() || $user->isKepala() || $role === 'admin' || $role === 'superadmin' || $role == 1 || $role === '1');
        if ($user && !$isSuperAdmin && ($user->isUnitAdmin() || strpos($role, 'admin_') === 0)) {
            $userUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : ($user->unit_id ?? (int)substr($role, 6));
            if ($userUnitId && (int)$userUnitId !== $pesantrenUnitId) {
                $querySantri->andWhere(['unit_id' => (int)$userUnitId]);
            }
        }

        $santri = $querySantri->one();

        if (!$santri) {
            return [
                'success' => false,
                'message' => 'Santri dengan barcode / NIS "' . Html::encode($barcode) . '" tidak ditemukan!',
                'status_suara' => 'error'
            ];
        }

        // MED-11: Enforce class/unit scope for guru roles on barcode lookup
        if ($user && !$isSuperAdmin && !$user->isUnitAdmin() && ($user->isGuru() || $role === 'guru')) {
            if (!$this->canGuruAccessSantri($user, $santri)) {
                return [
                    'success' => false,
                    'message' => 'Akses ditolak: Santri ini tidak berada di kelas atau unit pendidikan yang Anda ampu.',
                    'status_suara' => 'error'
                ];
            }
        }

        $isRedactedRole = $user && !$isSuperAdmin && !$user->isUnitAdmin() && (
            $user->isGuru()
            || $user->isKeamanan()
            || $user->isPetugasAsrama()
            || in_array($role, ['guru', 'keamanan', 'petugas_keamanan', 'kamtib', 'petugas_asrama', 'piket_asrama', 'petugas_komplek'], true)
        );

        // 1. Cek Status Izin Pulang
        $izinPulang = SantriPulang::find()
            ->where(['santri_id' => $santri->id, 'status' => SantriPulang::STATUS_SEDANG_PULANG])
            ->orderBy(['id' => SORT_DESC])
            ->one();

        $infoPulang = null;
        if ($izinPulang) {
            $today = date('Y-m-d');
            $isTerlambat = ($today > $izinPulang->tanggal_kembali_rencana);
            $infoPulang = [
                'id' => $izinPulang->id,
                'nomor_surat' => $izinPulang->nomor_surat ?: ('SKP-' . $izinPulang->id),
                'tanggal_pulang' => date('d M Y', strtotime($izinPulang->tanggal_pulang)),
                'tanggal_kembali_rencana' => date('d M Y', strtotime($izinPulang->tanggal_kembali_rencana)),
                'alasan' => $izinPulang->alasan,
                'nama_penjemput' => $izinPulang->nama_penjemput ?: '-',
                'no_telp_penjemput' => $izinPulang->no_telp_penjemput ?: '-',
                'status' => $isTerlambat ? 'Terlambat Kembali' : 'Sedang Pulang',
                'is_terlambat' => $isTerlambat,
            ];
        }

        // 2. Cek Status Penjengukan Aktif
        $kunjunganAktif = PenjengukanSantri::find()
            ->where(['santri_id' => $santri->id, 'status' => PenjengukanSantri::STATUS_SEDANG_MENJENGUK])
            ->orderBy(['id' => SORT_DESC])
            ->one();

        $infoKunjungan = null;
        if ($kunjunganAktif) {
            $infoKunjungan = [
                'id' => $kunjunganAktif->id,
                'nomor_kunjungan' => $kunjunganAktif->nomor_kunjungan,
                'nama_penjenguk' => $kunjunganAktif->nama_penjenguk,
                'hubungan' => $kunjunganAktif->hubungan,
                'no_hp' => $kunjunganAktif->no_hp,
                'waktu_masuk' => date('d M Y, H:i', strtotime($kunjunganAktif->waktu_masuk)) . ' WIB',
                'durasi' => $kunjunganAktif->getDurasiKunjungan(),
                'jumlah_pengunjung' => $kunjunganAktif->jumlah_pengunjung,
                'keperluan' => $kunjunganAktif->keperluan,
                'barang_titipan' => $kunjunganAktif->barang_titipan,
            ];
        }

        // 3. Riwayat Penjengukan Terakhir
        $riwayatKunjunganRaw = PenjengukanSantri::find()
            ->where(['santri_id' => $santri->id])
            ->orderBy(['id' => SORT_DESC])
            ->limit(5)
            ->all();

        $riwayatKunjungan = [];
        foreach ($riwayatKunjunganRaw as $rk) {
            $riwayatKunjungan[] = [
                'nomor' => $rk->nomor_kunjungan,
                'penjenguk' => $rk->nama_penjenguk,
                'hubungan' => $rk->hubungan ?: 'Wali',
                'waktu' => date('d M Y, H:i', strtotime($rk->waktu_masuk)),
                'waktu_keluar' => $rk->waktu_keluar ? date('d M Y, H:i', strtotime($rk->waktu_keluar)) : '-',
                'status' => $rk->status === PenjengukanSantri::STATUS_SEDANG_MENJENGUK ? 'Sedang Menjenguk' : 'Selesai',
                'keperluan' => $rk->keperluan ?: '-',
                'barang' => $rk->barang_titipan ?: '-',
            ];
        }

        // 4. Riwayat Pelanggaran & Poin Takzir Lengkap
        $poinPelanggaran = (int)PelanggaranSantri::find()
            ->where(['santri_id' => $santri->id])
            ->sum('poin');

        $allPelanggaranRaw = PelanggaranSantri::find()
            ->where(['santri_id' => $santri->id])
            ->orderBy(['tanggal_pelanggaran' => SORT_DESC, 'id' => SORT_DESC])
            ->all();

        $allPelanggaran = [];
        foreach ($allPelanggaranRaw as $rp) {
            $tglStr = date('d M Y', strtotime($rp->tanggal_pelanggaran));
            $wktStr = $rp->waktu_pelanggaran ? ($tglStr . ' ' . $rp->waktu_pelanggaran) : $tglStr;
            $allPelanggaran[] = [
                'id' => $rp->id,
                'nomor' => $rp->nomor_pelanggaran ?: ('PLG-' . $rp->id),
                'tanggal' => $tglStr,
                'waktu' => $wktStr,
                'judul' => $rp->judul_pelanggaran,
                'pelanggaran' => $rp->judul_pelanggaran,
                'kategori' => $rp->kategori_pelanggaran ?: 'Umum',
                'tingkat' => $rp->tingkat_pelanggaran ?: 'Ringan',
                'poin' => (int)$rp->poin,
                'hukuman' => $rp->tindakan_hukuman ?: '-',
                'tindakan' => $rp->tindakan_hukuman ?: '-',
                'status' => $rp->status_penyelesaian ?: 'Belum Selesai',
                'keterangan' => $rp->keterangan ?: '-',
            ];
        }

        // Evaluasi Level Kedisiplinan
        if ($poinPelanggaran == 0) {
            $levelDisiplin = ['label' => 'Teladan & Tertib', 'badge' => 'badge-success', 'icon' => 'fa-award', 'desc' => 'Tidak memiliki catatan pelanggaran'];
        } elseif ($poinPelanggaran <= 20) {
            $levelDisiplin = ['label' => 'Pembinaan Ringan', 'badge' => 'badge-info', 'icon' => 'fa-info-circle', 'desc' => 'Perlu bimbingan wali kamar'];
        } elseif ($poinPelanggaran <= 50) {
            $levelDisiplin = ['label' => 'Peringatan 1 (Sedang)', 'badge' => 'badge-warning text-dark', 'icon' => 'fa-exclamation-triangle', 'desc' => 'Dikenakan takzir & pemantauan'];
        } elseif ($poinPelanggaran <= 100) {
            $levelDisiplin = ['label' => 'Peringatan 2 (Berat)', 'badge' => 'badge-danger', 'icon' => 'fa-exclamation-circle', 'desc' => 'Panggilan orang tua & surat peringatan'];
        } else {
            $levelDisiplin = ['label' => 'Sidang Pengasuh (Kritis)', 'badge' => 'badge-dark', 'icon' => 'fa-skull-crossbones', 'desc' => 'Terancam skorsing / dikeluarkan'];
        }

        // 5. Statistik Keuangan (Saldo Uang Saku, Limit, Mutasi & Tagihan SPP)
        $saldoUangSaku = (float)$santri->saldo_uang_saku;
        $limitHarian = (float)($santri->limit_harian_uang_saku ?? 0);
        $cekLimit = method_exists($santri, 'cekBisaTransaksiUangSaku') ? $santri->cekBisaTransaksiUangSaku(0) : ['bisa' => true, 'sisa' => $limitHarian];
        $sisaLimit = isset($cekLimit['sisa']) ? (float)$cekLimit['sisa'] : $limitHarian;
        $terpakaiHariIni = $limitHarian > 0 ? max(0, $limitHarian - $sisaLimit) : 0;

        $totalUangMasuk = (float)RiwayatUangSaku::find()
            ->where(['santri_id' => $santri->id, 'jenis_transaksi' => 'Masuk'])
            ->sum('nominal') ?: 0;
        $totalUangKeluar = (float)RiwayatUangSaku::find()
            ->where(['santri_id' => $santri->id, 'jenis_transaksi' => 'Keluar'])
            ->sum('nominal') ?: 0;

        $mutasiRaw = RiwayatUangSaku::find()
            ->where(['santri_id' => $santri->id])
            ->orderBy(['id' => SORT_DESC])
            ->limit(15)
            ->all();
        $riwayatMutasi = [];
        foreach ($mutasiRaw as $mt) {
            $riwayatMutasi[] = [
                'id' => $mt->id,
                'waktu' => date('d M Y, H:i', strtotime($mt->created_at)),
                'jenis' => $mt->jenis_transaksi,
                'nominal' => (float)$mt->nominal,
                'catatan' => $mt->keterangan ?: ($mt->jenis_transaksi === 'Masuk' ? 'Top-Up Saldo' : 'Belanja Kantin / Tarik Tunai'),
                'keterangan' => $mt->keterangan ?: ($mt->jenis_transaksi === 'Masuk' ? 'Top-Up Saldo' : 'Belanja Kantin / Tarik Tunai'),
            ];
        }

        // Tagihan SPP Santri
        $allTagihanRaw = Tagihan::find()
            ->where(['santri_id' => $santri->id])
            ->orderBy(['jatuh_tempo' => SORT_DESC, 'id' => SORT_DESC])
            ->all();

        $totalNominalTagihan = 0;
        $totalTagihanLunas = 0;
        $totalTagihanBelum = 0;
        $countTagihanLunas = 0;
        $countTagihanBelum = 0;
        $daftarTagihan = [];

        foreach ($allTagihanRaw as $tg) {
            $nominalTg = (float)$tg->nominal;
            $terbayarTg = method_exists($tg, 'getTotalTerbayar') ? (float)$tg->getTotalTerbayar() : 0;
            $sisaTg = method_exists($tg, 'getSisaTagihan') ? (float)$tg->getSisaTagihan() : ($nominalTg - $terbayarTg);
            $totalNominalTagihan += $nominalTg;
            $totalTagihanLunas += $terbayarTg;
            $totalTagihanBelum += $sisaTg;

            if ($tg->status_tagihan === 'Lunas' || $sisaTg <= 0) {
                $countTagihanLunas++;
            } else {
                $countTagihanBelum++;
            }

            $daftarTagihan[] = [
                'id' => $tg->id,
                'nama' => $tg->jenis_tagihan ?: 'Biaya Pendidikan',
                'jenis' => $tg->jenis_tagihan ?: 'Biaya Pendidikan',
                'nominal' => $nominalTg,
                'total' => $nominalTg,
                'terbayar' => $terbayarTg,
                'sisa' => $sisaTg,
                'jatuh_tempo' => $tg->jatuh_tempo ? date('d M Y', strtotime($tg->jatuh_tempo)) : '-',
                'status' => ($sisaTg <= 0 || $tg->status_tagihan === 'Lunas') ? 'Lunas' : ($terbayarTg > 0 ? 'Cicilan' : 'Belum Bayar'),
            ];
        }

        // 6. Absensi & Kehadiran (Presensi)
        $presensiTotal = (int)Presensi::find()->where(['santri_id' => $santri->id])->count();
        $presensiHadir = (int)Presensi::find()->where(['santri_id' => $santri->id, 'status_kehadiran' => ['H', 'Hadir']])->count();
        $presensiSakit = (int)Presensi::find()->where(['santri_id' => $santri->id, 'status_kehadiran' => ['S', 'Sakit']])->count();
        $presensiIzin = (int)Presensi::find()->where(['santri_id' => $santri->id, 'status_kehadiran' => ['I', 'Izin']])->count();
        $presensiAlpa = (int)Presensi::find()->where(['santri_id' => $santri->id, 'status_kehadiran' => ['A', 'Alpa']])->count();
        $persenHadir = $presensiTotal > 0 ? round(($presensiHadir / $presensiTotal) * 100, 1) : 100;

        $presensiRaw = Presensi::find()
            ->where(['santri_id' => $santri->id])
            ->orderBy(['id' => SORT_DESC])
            ->limit(10)
            ->all();
        $riwayatPresensi = [];
        foreach ($presensiRaw as $pr) {
            $riwayatPresensi[] = [
                'id' => $pr->id,
                'waktu' => $pr->waktu_scan ? date('d M Y, H:i', strtotime($pr->waktu_scan)) : '-',
                'status' => $pr->status_kehadiran,
                'keterangan' => $pr->keterangan ?: '-',
            ];
        }

        // 7. Kesehatan & Rekam Medis UKS
        $santriSakitRaw = SantriSakit::find()
            ->where(['santri_id' => $santri->id])
            ->orderBy(['tanggal_mulai' => SORT_DESC, 'id' => SORT_DESC])
            ->all();
        $daftarSakit = [];
        foreach ($santriSakitRaw as $ss) {
            $daftarSakit[] = [
                'id' => $ss->id,
                'tanggal_mulai' => date('d M Y', strtotime($ss->tanggal_mulai)),
                'tanggal_selesai' => $ss->tanggal_selesai ? date('d M Y', strtotime($ss->tanggal_selesai)) : null,
                'status' => $ss->status ?: 'Sembuh',
                'keluhan' => $ss->keluhan ?: '-',
                'diagnosa' => $ss->diagnosa ?: '-',
                'suhu' => $ss->suhu_tubuh ?: null,
                'obat' => $ss->obat_tindakan ?: '-',
                'tindakan' => $ss->obat_tindakan ?: '-',
                'keterangan' => $ss->keterangan ?: '-',
            ];
        }

        // Catatan Haid (Santriwati)
        $daftarHaid = [];
        if ($santri->jenis_kelamin === 'P' || $santri->jenis_kelamin === 'Perempuan') {
            $santriHaidRaw = SantriHaid::find()
                ->where(['santri_id' => $santri->id])
                ->orderBy(['tanggal_mulai' => SORT_DESC, 'id' => SORT_DESC])
                ->limit(5)
                ->all();
            foreach ($santriHaidRaw as $sh) {
                $daftarHaid[] = [
                    'id' => $sh->id,
                    'tanggal_mulai' => date('d M Y', strtotime($sh->tanggal_mulai)),
                    'tanggal_selesai' => $sh->tanggal_selesai ? date('d M Y', strtotime($sh->tanggal_selesai)) : null,
                    'status' => $sh->status ?: 'Selesai Haid',
                    'keterangan' => $sh->keterangan ?: '-',
                ];
            }
        }

        // 8. Riwayat Izin Pulang Lengkap
        $semuaIzinPulangRaw = SantriPulang::find()
            ->where(['santri_id' => $santri->id])
            ->orderBy(['tanggal_pulang' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(10)
            ->all();
        $daftarIzinPulang = [];
        foreach ($semuaIzinPulangRaw as $ip) {
            $isTerlambat = false;
            if (in_array($ip->status, [SantriPulang::STATUS_SEDANG_PULANG, SantriPulang::STATUS_TERLAMBAT], true)) {
                if ($ip->status === SantriPulang::STATUS_TERLAMBAT) {
                    $isTerlambat = true;
                } elseif (!empty($ip->tanggal_kembali_rencana)) {
                    $rencanaTime = strtotime($ip->tanggal_kembali_rencana . ' ' . ($ip->jam_kembali_rencana ?: '23:59:59'));
                    $isTerlambat = (time() > $rencanaTime);
                }
            }
            $daftarIzinPulang[] = [
                'id' => $ip->id,
                'nomor_surat' => $ip->nomor_surat ?: ('SKP-' . $ip->id),
                'tanggal_pulang' => date('d M Y', strtotime($ip->tanggal_pulang)) . ($ip->jam_pulang ? (' ' . $ip->jam_pulang) : ''),
                'rencana_kembali' => date('d M Y', strtotime($ip->tanggal_kembali_rencana)) . ($ip->jam_kembali_rencana ? (' ' . $ip->jam_kembali_rencana) : ''),
                'tanggal_kembali' => $ip->tanggal_kembali_aktual ? (date('d M Y', strtotime($ip->tanggal_kembali_aktual)) . ($ip->jam_kembali_aktual ? (' ' . $ip->jam_kembali_aktual) : '')) : null,
                'alasan' => $ip->alasan ?: '-',
                'penjemput' => $ip->nama_penjemput ?: '-',
                'kontak_penjemput' => $ip->no_telp_penjemput ?: '-',
                'status' => $ip->status,
                'is_terlambat' => $isTerlambat,
            ];
        }

        // 9. Prestasi & Program
        $prestasiListRaw = (new \yii\db\Query())
            ->from('prestasi_siswa')
            ->where(['santri_id' => $santri->id])
            ->orderBy(['id' => SORT_DESC])
            ->all();
        $daftarPrestasi = [];
        foreach ($prestasiListRaw as $pst) {
            $daftarPrestasi[] = [
                'id' => $pst['id'] ?? null,
                'nama_kegiatan' => $pst['nama_prestasi'] ?? ($pst['nama_kegiatan'] ?? '-'),
                'capaian' => $pst['tingkat'] ?? ($pst['capaian'] ?? 'Internal'),
                'tahun' => $pst['tahun'] ?? '-',
                'keterangan' => $pst['keterangan'] ?? '-',
            ];
        }

        // 10. Lama Mondok
        $lamaMondok = '-';
        if (!empty($santri->tanggal_masuk)) {
            $tglM = new \DateTime($santri->tanggal_masuk);
            $now = new \DateTime();
            $diff = $tglM->diff($now);
            $thn = $diff->y; $bln = $diff->m; $hr = $diff->d;
            if ($tglM <= $now) {
                $tArr = [];
                if ($thn > 0) $tArr[] = $thn . ' Tahun';
                if ($bln > 0) $tArr[] = $bln . ' Bulan';
                if (empty($tArr)) $tArr[] = $hr . ' Hari';
                $lamaMondok = implode(' ', $tArr);
            }
        }

        // Foto santri
        $fotoUrl = 'https://ui-avatars.com/api/?name=' . urlencode($santri->nama_lengkap) . '&background=087443&color=ffffff&size=256&bold=true';
        if (!empty($santri->foto)) {
            if (strpos($santri->foto, 'http') === 0) {
                $fotoUrl = $santri->foto;
            } else {
                $fotoRel = ltrim((string)$santri->foto, '/');
                $fotoUrl = (strpos($fotoRel, 'uploads/') === 0)
                    ? (Yii::getAlias('@web') . '/' . $fotoRel)
                    : (Yii::getAlias('@web') . '/uploads/santri/' . $fotoRel);
            }
        }

        // Atribut Aman & Lengkap
        $ayahPekerjaan = $santri->hasAttribute('ayah_pekerjaan') ? $santri->ayah_pekerjaan : ($santri->pekerjaan_ayah ?? '-');
        $ibuPekerjaan = $santri->hasAttribute('ibu_pekerjaan') ? $santri->ibu_pekerjaan : ($santri->pekerjaan_ibu ?? '-');
        $santriNik = $santri->hasAttribute('nik') ? $santri->nik : ($santri->kode_santri ?: '-');
        $santriNoKk = $santri->hasAttribute('no_kk') ? $santri->no_kk : '-';

        // Hitung capaian juz tahfidz dari tabel tahfidz_setoran (fallback ke tingkatan_quran)
        $maxJuzTahfidz = null;
        try {
            $maxJuzTahfidz = TahfidzSetoran::find()
                ->where(['santri_id' => $santri->id])
                ->max('juz');
        } catch (\Throwable $e) {
            $maxJuzTahfidz = null;
        }
        $juzHafalVal = ($maxJuzTahfidz !== null && (int)$maxJuzTahfidz > 0)
            ? ('Juz ' . (int)$maxJuzTahfidz)
            : ($santri->tingkatan_quran ?: '-');

        // Format data santri lengkap
        $dataSantri = [
            'id' => $santri->id,
            'nis' => $santri->nis,
            'nisn' => $santri->nisn ?: '-',
            'nik' => $santriNik,
            'no_kk' => $santriNoKk,
            'barcode' => $santri->barcode ?: $santri->nis,
            'nama' => $santri->nama_lengkap,
            'jenis_kelamin' => $santri->jenis_kelamin === 'L' ? 'Laki-laki' : ($santri->jenis_kelamin === 'P' ? 'Perempuan' : $santri->jenis_kelamin),
            'tempat_lahir' => $santri->tempat_lahir ?: '-',
            'tanggal_lahir' => !empty($santri->tanggal_lahir) ? date('d M Y', strtotime($santri->tanggal_lahir)) : '-',
            'alamat' => $santri->alamat_lengkap ?: '-',
            'foto' => $fotoUrl,
            'unit' => $santri->unit ? $santri->unit->nama_unit : '-',
            'kelas' => $santri->kelas ? $santri->kelas->nama_kelas : '-',
            'wali_kelas' => ($santri->kelas && $santri->kelas->guru) ? $santri->kelas->guru->nama_lengkap : '-',
            'komplek' => $santri->komplek ?: 'Komplek Utama',
            'kamar' => $santri->kamar ?: '-',
            'status_mukim' => $santri->status_mukim ?: 'Mukim',
            'status_santri' => $santri->status_santri ?: 'Santri Biasa',
            'status_aktif' => (int)$santri->status_aktif === 1 ? 'Aktif' : 'Non-Aktif',
            'tanggal_masuk' => !empty($santri->tanggal_masuk) ? date('d M Y', strtotime($santri->tanggal_masuk)) : '-',
            'lama_mondok' => $lamaMondok,
            'nama_ayah' => $santri->nama_ayah ?: '-',
            'pekerjaan_ayah' => $ayahPekerjaan,
            'nama_ibu' => $santri->nama_ibu ?: '-',
            'pekerjaan_ibu' => $ibuPekerjaan,
            'no_telepon_wali' => $santri->no_telepon_wali ?: '-',
            'anak_ke' => $santri->anak_ke ?: '-',
            'jumlah_saudara' => $santri->jumlah_saudara ?: '-',
            'cita_cita' => '-',
            'hobi' => '-',
            'golongan_darah' => '-',
            'is_tahfidz' => (bool)$santri->is_tahfidz,
            'riwayat_penyakit' => $santri->riwayat_penyakit ?: 'Tidak Ada',
            'info_pulang' => $infoPulang,
            'info_kunjungan' => $infoKunjungan,
            'riwayat_kunjungan' => $riwayatKunjungan,
            'poin_pelanggaran' => $poinPelanggaran,
            'riwayat_pelanggaran' => array_slice($allPelanggaran, 0, 3),

            // 🌟 OBYEK STATISTIK & DATA KOMPREHENSIF 🌟
            'statistik' => [
                'keuangan' => [
                    'saldo' => $saldoUangSaku,
                    'saldo_uang_saku' => $saldoUangSaku,
                    'limit_harian' => $limitHarian,
                    'terpakai_hari_ini' => $terpakaiHariIni,
                    'sisa_kuota_hari_ini' => $limitHarian > 0 ? $sisaLimit : null,
                    'total_masuk' => $totalUangMasuk,
                    'total_uang_masuk' => $totalUangMasuk,
                    'total_keluar' => $totalUangKeluar,
                    'total_uang_keluar' => $totalUangKeluar,
                    'mutasi' => $riwayatMutasi,
                    'riwayat_mutasi' => $riwayatMutasi,
                    'spp' => [
                        'total_tagihan' => $totalNominalTagihan,
                        'terbayar' => $totalTagihanLunas,
                        'sisa' => $totalTagihanBelum,
                        'status' => ($totalTagihanBelum <= 0) ? 'Lunas' : ($totalTagihanLunas > 0 ? 'Cicilan' : 'Ada Tunggakan'),
                        'jumlah_lunas' => $countTagihanLunas,
                        'jumlah_belum' => $countTagihanBelum,
                        'daftar' => $daftarTagihan,
                    ],
                    'tagihan' => [
                        'total_nominal' => $totalNominalTagihan,
                        'total_lunas' => $totalTagihanLunas,
                        'total_belum_lunas' => $totalTagihanBelum,
                        'count_lunas' => $countTagihanLunas,
                        'count_belum_lunas' => $countTagihanBelum,
                        'status_keseluruhan' => ($totalTagihanBelum <= 0) ? 'Lunas Penuh' : ($totalTagihanLunas > 0 ? 'Sedang Dicicil' : 'Ada Tunggakan'),
                        'daftar' => $daftarTagihan,
                    ]
                ],
                'absensi' => [
                    'total' => $presensiTotal,
                    'total_presensi' => $presensiTotal,
                    'hadir' => $presensiHadir,
                    'sakit' => $presensiSakit,
                    'izin' => $presensiIzin,
                    'alpa' => $presensiAlpa,
                    'persentase' => $persenHadir,
                    'persentase_hadir' => $persenHadir,
                    'daftar' => $riwayatPresensi,
                    'riwayat' => $riwayatPresensi,
                ],
                'pelanggaran' => [
                    'total_poin' => $poinPelanggaran,
                    'total_kasus' => count($allPelanggaran),
                    'jumlah_kasus' => count($allPelanggaran),
                    'level_disiplin' => $levelDisiplin,
                    'evaluasi' => [
                        'level' => $levelDisiplin['label'],
                        'deskripsi' => $levelDisiplin['desc'],
                        'warna' => strpos($levelDisiplin['badge'], 'success') !== false ? 'success' : (strpos($levelDisiplin['badge'], 'warning') !== false ? 'warning' : (strpos($levelDisiplin['badge'], 'info') !== false ? 'info' : 'danger')),
                    ],
                    'daftar' => $allPelanggaran,
                ],
                'kesehatan' => [
                    'penyakit_bawaan' => $santri->riwayat_penyakit ?: 'Tidak Ada',
                    'riwayat_penyakit' => $santri->riwayat_penyakit ?: 'Tidak Ada',
                    'total_sakit' => count($daftarSakit),
                    'daftar_sakit' => $daftarSakit,
                    'rekam_sakit' => $daftarSakit,
                    'total_haid' => count($daftarHaid),
                    'daftar_haid' => $daftarHaid,
                    'rekam_haid' => $daftarHaid,
                ],
                'perizinan' => [
                    'total_pulang' => count($daftarIzinPulang),
                    'daftar_pulang' => $daftarIzinPulang,
                    'izin_pulang' => $daftarIzinPulang,
                    'total_kunjungan' => count($riwayatKunjungan),
                    'daftar_kunjungan' => $riwayatKunjungan,
                    'kunjungan' => $riwayatKunjungan,
                ],
                'prestasi' => [
                    'kategori' => $santri->kategori_prestasi ?: '-',
                    'prestasi_utama' => $santri->prestasi ?: '-',
                    'is_tahfidz' => (bool)$santri->is_tahfidz,
                    'juz_hafal' => $juzHafalVal,
                    'daftar' => $daftarPrestasi,
                    'daftar_piagam' => $daftarPrestasi,
                ],
                'akademik' => [
                    'unit' => $santri->unit ? $santri->unit->nama_unit : '-',
                    'kelas' => $santri->kelas ? $santri->kelas->nama_kelas : '-',
                    'wali_kelas' => ($santri->kelas && $santri->kelas->guru) ? $santri->kelas->guru->nama_lengkap : '-',
                    'status_mukim' => $santri->status_mukim ?: 'Mukim',
                    'komplek' => $santri->komplek ?: 'Komplek Utama',
                    'kamar' => $santri->kamar ?: '-',
                    'tanggal_masuk' => !empty($santri->tanggal_masuk) ? date('d M Y', strtotime($santri->tanggal_masuk)) : '-',
                    'lama_mondok' => $lamaMondok,
                ],
                'biodata_lengkap' => [
                    'nik' => $santriNik,
                    'no_kk' => $santriNoKk,
                    'anak_ke' => $santri->anak_ke ?: '-',
                    'golongan_darah' => '-',
                    'hobi' => '-',
                    'cita_cita' => '-',
                    'alamat_lengkap' => $santri->alamat_lengkap ?: '-',
                    'ayah' => [
                        'nama' => $santri->nama_ayah ?: '-',
                        'pekerjaan' => $ayahPekerjaan,
                    ],
                    'ibu' => [
                        'nama' => $santri->nama_ibu ?: '-',
                        'pekerjaan' => $ibuPekerjaan,
                    ],
                ],
            ],

            'url_kunjungan' => Url::to(['/penjengukan-santri/scanner', 'barcode' => $santri->barcode ?: $santri->nis]),
            'url_izin_pulang' => Url::to(['/santri-pulang/create', 'santri_id' => $santri->id]),
            'url_detail' => Url::to(['/santri/view', 'id' => $santri->id]),
        ];

        // Redaksi data sensitif (keuangan, rekam medis/haid, NIK, No KK) untuk Guru & Petugas Keamanan
        if (!empty($isRedactedRole)) {
            $dataSantri['nik'] = '***';
            $dataSantri['no_kk'] = '***';
            $dataSantri['riwayat_penyakit'] = 'Dirahasiakan';
            $dataSantri['statistik']['biodata_lengkap']['nik'] = '***';
            $dataSantri['statistik']['biodata_lengkap']['no_kk'] = '***';
            $dataSantri['statistik']['keuangan'] = [
                'restricted' => true,
                'saldo' => 0,
                'saldo_uang_saku' => 0,
                'limit_harian' => 0,
                'terpakai_hari_ini' => 0,
                'sisa_kuota_hari_ini' => null,
                'total_masuk' => 0,
                'total_uang_masuk' => 0,
                'total_keluar' => 0,
                'total_uang_keluar' => 0,
                'mutasi' => [],
                'riwayat_mutasi' => [],
                'spp' => [
                    'total_tagihan' => 0,
                    'terbayar' => 0,
                    'sisa' => 0,
                    'status' => 'Dirahasiakan',
                    'jumlah_lunas' => 0,
                    'jumlah_belum' => 0,
                    'daftar' => [],
                ],
                'tagihan' => [
                    'total_nominal' => 0,
                    'total_lunas' => 0,
                    'total_belum_lunas' => 0,
                    'count_lunas' => 0,
                    'count_belum_lunas' => 0,
                    'status_keseluruhan' => 'Dirahasiakan',
                    'daftar' => [],
                ],
            ];
            $dataSantri['statistik']['kesehatan'] = [
                'restricted' => true,
                'penyakit_bawaan' => 'Dirahasiakan',
                'riwayat_penyakit' => 'Dirahasiakan',
                'total_sakit' => count($daftarSakit),
                'daftar_sakit' => [],
                'rekam_sakit' => [],
                'total_haid' => 0,
                'daftar_haid' => [],
                'rekam_haid' => [],
            ];
        }

        return [
            'success' => true,
            'message' => 'Data santri berhasil ditemukan!',
            'status_suara' => 'success',
            'santri' => $dataSantri,
        ];
    }

    /**
     * 🌟 UNDUH / PREVIEW DOKUMEN BERKAS SANTRI
     */
    public function actionDownloadBerkas($id, $jenis)
    {
        $allowedJenis = ['kk', 'akta', 'skl', 'prestasi', 'rapor'];
        if (!in_array($jenis, $allowedJenis, true)) {
            throw new NotFoundHttpException('Jenis berkas tidak valid.');
        }

        $model = $this->findModel($id);
        $col = 'berkas_' . $jenis;
        if (empty($model->$col)) {
            throw new NotFoundHttpException('Berkas tidak ditemukan atau belum diunggah.');
        }

        $fileName = $model->$col;
        $filePath = SecurityHelper::resolveDocumentFile('berkas_santri', $fileName, [
            Yii::getAlias('@backend/web/uploads/berkas_santri'),
            Yii::getAlias('@frontend/web/uploads/berkas_santri'),
        ]);

        if (!$filePath) {
            throw new NotFoundHttpException('File fisik berkas tidak ditemukan di server.');
        }

        $safeDownloadName = SecurityHelper::sanitizeDownloadFilename($fileName, 'berkas_santri.pdf');
        return SecurityHelper::sendSafeFile($filePath, $safeDownloadName, true);
    }

    /**
     * 🌟 PENEMPATAN MASSAL (KOMPLEK, KAMAR, DAPUR, TINGKATAN AL-QUR'AN)
     * Khusus SuperAdmin, Admin, dan Admin Madin/Pondok.
     */
    public function actionBulkPenempatan()
    {
        $user = Yii::$app->user->identity;
        if (!$user) {
            throw new ForbiddenHttpException('Anda harus login terlebih dahulu.');
        }
        $role = strtolower(trim((string)$user->role));
        $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();
        $mappedUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : ($user->unit_id ?? null);
        $isSuperAdmin = ($user->isSuperAdmin() || $user->isPengasuh() || in_array($role, ['admin', 'superadmin', '1'], true));
        $isAdminMadin = ($role === 'admin_3' || $role === 'admin_madin' || $role === 'admin_pondok' || ($mappedUnitId !== null && (int)$mappedUnitId === $pesantrenUnitId));

        if (!$isSuperAdmin && !$isAdminMadin) {
            throw new ForbiddenHttpException('Akses Ditolak: Penempatan massal hanya tersedia untuk SuperAdmin, Admin, dan Admin Madin/Pondok.');
        }

        $req = Yii::$app->request;
        $komplekOptions = Santri::getKomplekOptions();
        $tingkatanOptions = Santri::getTingkatanQuranOptions();
        $dapurOptions = [];
        foreach (Dapur::find()->where(['status_aktif' => Dapur::STATUS_AKTIF])->orderBy(['nama_dapur' => SORT_ASC])->all() as $d) {
            $dapurOptions[(int)$d->id] = $d->nama_dapur;
        }

        if ($req->isPost) {
            $selection = $req->post('selection', []);
            if (!is_array($selection) || empty($selection)) {
                Yii::$app->session->setFlash('error', 'Harap pilih minimal 1 santri aktif terlebih dahulu.');
                return $this->redirect(['bulk-penempatan']);
            }

            $ids = array_values(array_unique(array_filter(array_map('intval', $selection), function ($v) {
                return $v > 0;
            })));
            if (empty($ids)) {
                Yii::$app->session->setFlash('error', 'Daftar ID santri tidak valid.');
                return $this->redirect(['bulk-penempatan']);
            }

            $komplek = trim((string)$req->post('komplek', ''));
            $kamar = trim((string)$req->post('kamar', ''));
            $dapurRaw = trim((string)$req->post('dapur_id', ''));
            $tingkatan = trim((string)$req->post('tingkatan_quran', ''));

            $updates = [];
            if ($komplek !== '') {
                if (!array_key_exists($komplek, $komplekOptions)) {
                    Yii::$app->session->setFlash('error', 'Pilihan komplek tidak valid.');
                    return $this->redirect(['bulk-penempatan']);
                }
                $updates['komplek'] = $komplek;
            }
            if ($kamar !== '') {
                $updates['kamar'] = mb_substr($kamar, 0, 100);
            }
            if ($dapurRaw !== '') {
                $dapurId = (int)$dapurRaw;
                if (!array_key_exists($dapurId, $dapurOptions)) {
                    Yii::$app->session->setFlash('error', 'Pilihan dapur tidak valid.');
                    return $this->redirect(['bulk-penempatan']);
                }
                $updates['dapur_id'] = $dapurId;
            }
            if ($tingkatan !== '') {
                $updates['tingkatan_quran'] = $tingkatan;
            }

            if (empty($updates)) {
                Yii::$app->session->setFlash('error', 'Isi minimal satu kolom penempatan (Komplek, Kamar, Dapur, atau Tingkatan Al-Qur\'an).');
                return $this->redirect(['bulk-penempatan']);
            }

            $tx = Yii::$app->db->beginTransaction();
            try {
                $affected = Santri::updateAll($updates, [
                    'and',
                    ['id' => $ids],
                    ['status_aktif' => 1],
                ]);
                $tx->commit();
                Yii::$app->session->setFlash('success', "Alhamdulillah! Penempatan massal berhasil diperbarui untuk {$affected} santri aktif.");
            } catch (\Throwable $e) {
                $tx->rollBack();
                Yii::error('actionBulkPenempatan failed: ' . $e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', 'Terjadi kesalahan saat menyimpan penempatan massal.');
            }
            return $this->redirect(['bulk-penempatan']);
        }

        $q = trim((string)$req->get('q', ''));
        $filterKomplek = trim((string)$req->get('filter_komplek', ''));
        $filterDapur = trim((string)$req->get('filter_dapur', ''));

        $query = Santri::find()
            ->with(['dapur', 'unit', 'kelas'])
            ->where(['status_aktif' => 1])
            ->andWhere(['or', ['is', 'status_mukim', null], ['!=', 'status_mukim', 'Non-Mukim']])
            ->orderBy(['nama_lengkap' => SORT_ASC]);

        if ($q !== '') {
            $query->andWhere(['or', ['ilike', 'nama_lengkap', $q], ['ilike', 'nis', $q], ['ilike', 'kamar', $q]]);
        }
        if ($filterKomplek !== '') {
            $query->andWhere(['komplek' => $filterKomplek]);
        }
        if ($filterDapur !== '' && is_numeric($filterDapur)) {
            $query->andWhere(['dapur_id' => (int)$filterDapur]);
        }

        $santris = $query->limit(300)->all();

        return $this->render('bulk-penempatan', [
            'santris' => $santris,
            'komplekOptions' => $komplekOptions,
            'dapurOptions' => $dapurOptions,
            'tingkatanOptions' => $tingkatanOptions,
            'q' => $q,
            'filterKomplek' => $filterKomplek,
            'filterDapur' => $filterDapur,
        ]);
    }

    /**
     * 🌟 IMPORT DATA SANTRI MASSAL VIA CSV
     * Khusus SuperAdmin / Admin.
     */
    public function actionImportCsv()
    {
        $user = Yii::$app->user->identity;
        if (!$user) {
            throw new ForbiddenHttpException('Anda harus login terlebih dahulu.');
        }
        $role = strtolower(trim((string)$user->role));
        $isSuperAdmin = ($user->isSuperAdmin() || in_array($role, ['admin', 'superadmin', '1'], true));
        if (!$isSuperAdmin) {
            throw new ForbiddenHttpException('Akses Ditolak: Fitur Import CSV Santri hanya tersedia untuk SuperAdmin / Admin.');
        }

        $req = Yii::$app->request;

        // Unduh Template CSV
        if ((int)$req->get('template', 0) === 1) {
            $headers = [
                'nis', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir',
                'status_mukim', 'komplek', 'kamar', 'nama_ayah', 'nama_ibu', 'no_telepon_wali', 'alamat_lengkap',
            ];
            $sample = [
                '20260001', 'Ahmad Fauzi', 'L', 'Demak', '2012-05-14',
                'Mukim', 'Rohmatullah', 'Kamar 01', 'Bapak Ahmad', 'Ibu Siti', '081234567890', 'Jl. Pesantren No. 1',
            ];
            $fp = fopen('php://temp', 'r+');
            fputcsv($fp, $headers);
            fputcsv($fp, $sample);
            rewind($fp);
            $csvContent = stream_get_contents($fp);
            fclose($fp);

            return Yii::$app->response->sendContentAsFile($csvContent, 'template_import_santri.csv', [
                'mimeType' => 'text/csv; charset=UTF-8',
                'inline' => false,
            ]);
        }

        $importSummary = null;
        $rowErrors = [];

        if ($req->isPost) {
            $file = \yii\web\UploadedFile::getInstanceByName('csv_file');
            if (!$file) {
                Yii::$app->session->setFlash('error', 'Harap pilih file CSV terlebih dahulu.');
                return $this->redirect(['import-csv']);
            }

            $ext = strtolower((string)$file->extension);
            if ($ext !== 'csv' || $file->size > 5 * 1024 * 1024) {
                Yii::$app->session->setFlash('error', 'File harus berformat .csv dengan ukuran maksimal 5 MB.');
                return $this->redirect(['import-csv']);
            }

            $handle = fopen($file->tempName, 'r');
            if ($handle === false) {
                Yii::$app->session->setFlash('error', 'Gagal membaca file CSV yang diunggah.');
                return $this->redirect(['import-csv']);
            }

            // Deteksi delimiter (koma vs titik koma) dan hapus UTF-8 BOM
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                fclose($handle);
                Yii::$app->session->setFlash('error', 'File CSV kosong.');
                return $this->redirect(['import-csv']);
            }
            $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
            $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
            $headerRow = array_map(function ($h) {
                return strtolower(trim((string)$h));
            }, str_getcsv($firstLine, $delimiter));

            $requiredHeaders = ['nis', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir'];
            $missingHeaders = array_diff($requiredHeaders, $headerRow);
            if (!empty($missingHeaders)) {
                fclose($handle);
                Yii::$app->session->setFlash('error', 'Header CSV wajib memuat kolom: ' . Html::encode(implode(', ', $missingHeaders)));
                return $this->redirect(['import-csv']);
            }

            $tx = Yii::$app->db->beginTransaction();
            $createdCount = 0;
            $lineNum = 1;
            try {
                while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                    $lineNum++;
                    if (count(array_filter($row, function ($v) { return trim((string)$v) !== ''; })) === 0) {
                        continue;
                    }

                    $data = [];
                    foreach ($headerRow as $idx => $colName) {
                        $data[$colName] = isset($row[$idx]) ? trim((string)$row[$idx]) : '';
                    }

                    $santri = new Santri();
                    $santri->nis = $data['nis'] ?? '';
                    $santri->nama_lengkap = $data['nama_lengkap'] ?? '';
                    $jk = strtoupper(substr((string)($data['jenis_kelamin'] ?? ''), 0, 1));
                    $santri->jenis_kelamin = in_array($jk, ['L', 'P'], true) ? $jk : '';
                    $santri->tempat_lahir = $data['tempat_lahir'] ?? '';
                    $santri->tanggal_lahir = $data['tanggal_lahir'] ?? '';
                    $santri->status_mukim = !empty($data['status_mukim']) ? $data['status_mukim'] : 'Mukim';
                    $santri->komplek = !empty($data['komplek']) ? $data['komplek'] : null;
                    $santri->kamar = !empty($data['kamar']) ? $data['kamar'] : null;
                    $santri->nama_ayah = !empty($data['nama_ayah']) ? $data['nama_ayah'] : null;
                    $santri->nama_ibu = !empty($data['nama_ibu']) ? $data['nama_ibu'] : null;
                    $santri->no_telepon_wali = !empty($data['no_telepon_wali']) ? $data['no_telepon_wali'] : null;
                    $santri->alamat_lengkap = !empty($data['alamat_lengkap']) ? $data['alamat_lengkap'] : null;
                    $santri->status_aktif = 1;
                    $santri->saldo_uang_saku = 0;
                    $santri->limit_harian_uang_saku = 0;
                    $santri->setPin((string)random_int(100000, 999999));

                    if (!$santri->validate() || !$santri->save(false)) {
                        $errs = [];
                        foreach ($santri->getFirstErrors() as $attr => $msg) {
                            $errs[] = "{$attr}: {$msg}";
                        }
                        $rowErrors[] = "Baris {$lineNum} (NIS: " . ($santri->nis ?: '-') . "): " . implode('; ', $errs);
                        continue;
                    }
                    $createdCount++;
                }
                fclose($handle);

                if (!empty($rowErrors)) {
                    $tx->rollBack();
                    Yii::$app->session->setFlash('error', 'Import dibatalkan karena ditemukan ' . count($rowErrors) . ' baris tidak valid. Perbaiki CSV dan unggah kembali.');
                } else {
                    $tx->commit();
                    $importSummary = $createdCount;
                    Yii::$app->session->setFlash('success', "Alhamdulillah! Berhasil mengimpor {$createdCount} data santri baru ke database.");
                }
            } catch (\Throwable $e) {
                if (is_resource($handle)) {
                    fclose($handle);
                }
                $tx->rollBack();
                Yii::error('actionImportCsv failed: ' . $e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', 'Terjadi kesalahan sistem saat mengimpor CSV. Semua perubahan dibatalkan.');
            }
        }

        return $this->render('import-csv', [
            'importSummary' => $importSummary,
            'rowErrors' => $rowErrors,
        ]);
    }
}
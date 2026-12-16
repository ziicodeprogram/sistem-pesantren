<?php

namespace backend\controllers;

use Yii;
use common\components\SecurityHelper;
use common\models\ModulAjar;
use backend\models\ModulAjarSearch;
use common\models\Guru;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\TooManyRequestsHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\web\UploadedFile;
use yii\helpers\FileHelper;
use yii\helpers\Html;

class ModulAjarController extends Controller
{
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
                        'actions' => ['share', 'download'],
                        'allow' => true,
                        'roles' => ['?', '@'],
                    ],
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function () {
                            $user = Yii::$app->user->identity;
                            if (!$user) {
                                return false;
                            }
                            return $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || $user->isUnitAdmin()
                                || $user->isKepala()
                                || $user->isGuru();
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    protected function getCurrentGuru()
    {
        $user = Yii::$app->user->identity;
        if (!$user) return null;
        if (!empty($user->guru_id)) {
            $guru = Guru::findOne($user->guru_id);
            if ($guru) return $guru;
        }
        return Guru::find()->where(['nip' => $user->username])->one();
    }

    protected function isGlobalAdmin(): bool
    {
        $user = Yii::$app->user->identity;
        return $user && ($user->isSuperAdmin() || $user->isPengasuh());
    }

    protected function isPrivileged(): bool
    {
        $user = Yii::$app->user->identity;
        if (!$user) return false;
        return $user->isSuperAdmin() || $user->isPengasuh() || $user->isUnitAdmin();
    }

    protected function getScopedUnitId(): ?int
    {
        $user = Yii::$app->user->identity;
        if (!$user || $this->isGlobalAdmin()) {
            return null;
        }
        $u = $user->getMappedUnitId();
        if ($u !== null && $u > 0) {
            return (int)$u;
        }
        $guru = $this->getCurrentGuru();
        if ($guru && !empty($guru->unit_id)) {
            return (int)$guru->unit_id;
        }
        return null;
    }

    /**
     * Checks whether the current user can manage (update/delete) a specific ModulAjar record.
     */
    protected function canManageModel(ModulAjar $model): bool
    {
        $user = Yii::$app->user->identity;
        if (!$user) {
            return false;
        }
        if ($this->isGlobalAdmin()) {
            return true;
        }
        $guru = $this->getCurrentGuru();
        if ($guru && (int)$model->guru_id === (int)$guru->id) {
            return true;
        }
        if ($user->isUnitAdmin()) {
            $unitId = $this->getScopedUnitId();
            return $unitId !== null && !empty($model->unit_id) && (int)$model->unit_id === $unitId;
        }
        return false;
    }

    /**
     * Checks whether the current user (or guest) can view/download a specific ModulAjar record.
     */
    protected function assertCanAccessModel(ModulAjar $model, bool $isPublicEndpoint = false): void
    {
        $user = Yii::$app->user->identity;
        $isGlobal = $this->isGlobalAdmin();

        // Unit Admin/Kepala cannot cross-read another unit's modules in backend views
        if ($user && !$isGlobal && ($user->isUnitAdmin() || $user->isKepala())) {
            $unitId = $this->getScopedUnitId();
            if ($unitId !== null && !empty($model->unit_id) && (int)$model->unit_id !== $unitId) {
                throw new ForbiddenHttpException('Akses ditolak. Anda hanya dapat mengakses modul ajar pada unit pendidikan Anda.');
            }
        }

        if ($model->status_publikasi === ModulAjar::STATUS_DRAFT) {
            if (!$user || !$this->canManageModel($model)) {
                throw new ForbiddenHttpException(
                    $isPublicEndpoint
                        ? 'Materi ini berstatus privat atau draft dan belum dibagikan secara publik oleh guru.'
                        : 'Modul ajar ini bersifat privat dan hanya dapat diakses oleh guru penyusun atau admin unit terkait.'
                );
            }
        }
    }

    /**
     * Lists all ModulAjar models.
     */
    public function actionIndex()
    {
        ModulAjar::ensureSchema();
        $searchModel = new ModulAjarSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        $guru = $this->getCurrentGuru();
        $isPrivileged = $this->isPrivileged();
        $tab = $this->request->get('tab', ($guru ? 'saya' : 'semua'));

        $unitId = $this->getScopedUnitId();

        if ($tab === 'saya' && $guru) {
            $dataProvider->query->andWhere(['guru_id' => $guru->id]);
        } else {
            $tab = 'semua';
            if (!$isPrivileged) {
                // Guru/Kepala hanya bisa melihat yang berstatus publik
                $dataProvider->query->andWhere(['status_publikasi' => ModulAjar::STATUS_PUBLIK]);
            }
            if ($unitId !== null) {
                $dataProvider->query->andWhere(['or', ['unit_id' => $unitId], ['is', 'unit_id', null]]);
            }
        }

        // Stats counts (Anti-bocor data statistik lintas unit)
        $queryTotal = ModulAjar::find();
        if ($unitId !== null) {
            $queryTotal->andWhere(['or', ['unit_id' => $unitId], ['is', 'unit_id', null]]);
        }
        $totalModul = $queryTotal->count();
        $modulSaya = $guru ? ModulAjar::find()->where(['guru_id' => $guru->id])->count() : 0;
        $totalUnduhan = (int)(clone $queryTotal)->sum('jumlah_unduh');

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'guru' => $guru,
            'isPrivileged' => $isPrivileged,
            'tab' => $tab,
            'totalModul' => $totalModul,
            'modulSaya' => $modulSaya,
            'totalUnduhan' => $totalUnduhan,
        ]);
    }

    /**
     * Displays a single ModulAjar model.
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        $guru = $this->getCurrentGuru();
        $this->assertCanAccessModel($model, false);

        return $this->render('view', [
            'model' => $model,
            'isOwner' => ($guru && (int)$model->guru_id === (int)$guru->id),
            'isPrivileged' => $this->canManageModel($model),
        ]);
    }

    /**
     * Creates a new ModulAjar model.
     */
    public function actionCreate()
    {
        ModulAjar::ensureSchema();
        $model = new ModulAjar();
        $guru = $this->getCurrentGuru();
        $isPrivileged = $this->isPrivileged();

        if (!$guru && !$isPrivileged) {
            Yii::$app->session->setFlash('error', 'Hanya akun guru atau admin yang memiliki hak akses untuk mengunggah modul ajar.');
            return $this->redirect(['index']);
        }

        $unitId = $this->getScopedUnitId();
        if ($guru) {
            $model->guru_id = $guru->id;
            $model->unit_id = $guru->unit_id ?: $unitId;
        } elseif ($unitId !== null) {
            $model->unit_id = $unitId;
        }

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                // SEC-05: Never allow client POST to tamper with server-managed file/counter fields
                $model->file_path = null;
                $model->file_nama_asli = null;
                $model->file_ukuran = null;
                $model->jumlah_unduh = 0;

                // Anti-bocor: kunci kepemilikan dan unit jika bukan global admin
                if (!$this->isGlobalAdmin()) {
                    if ($guru && !$isPrivileged) {
                        $model->guru_id = $guru->id;
                        if (!empty($guru->unit_id)) {
                            $model->unit_id = $guru->unit_id;
                        }
                    } elseif ($unitId !== null) {
                        $model->unit_id = $unitId;
                    }
                }

                $privateDir = SecurityHelper::getPrivateStorageDir('modul-ajar');
                $savedFileName = null;
                $file = UploadedFile::getInstance($model, 'file_dokumen');
                if ($file) {
                    $validation = SecurityHelper::validateUpload(
                        $file,
                        ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx'],
                        SecurityHelper::documentMimes(),
                        15 * 1024 * 1024
                    );
                    if (empty($validation['valid'])) {
                        Yii::$app->session->setFlash('error', Html::encode($validation['error'] ?? 'Format berkas tidak valid.'));
                        return $this->render('create', [
                            'model' => $model,
                            'guru' => $guru,
                            'isPrivileged' => $isPrivileged,
                        ]);
                    }

                    $fileName = SecurityHelper::generateSafeFileName('modul', $validation['ext']);
                    $filePath = $privateDir . DIRECTORY_SEPARATOR . $fileName;

                    if (!$file->saveAs($filePath)) {
                        Yii::$app->session->setFlash('error', 'Gagal menyimpan berkas modul ajar ke server.');
                        return $this->render('create', [
                            'model' => $model,
                            'guru' => $guru,
                            'isPrivileged' => $isPrivileged,
                        ]);
                    }
                    $savedFileName = $fileName;
                    $model->file_path = $fileName;
                    $model->file_nama_asli = basename((string)$file->name);
                    $model->file_ukuran = (int)$file->size;
                }

                if ($model->save()) {
                    Yii::$app->session->setFlash('success', '<b>Alhamdulillah!</b> Modul Ajar "<b>' . Html::encode($model->judul) . '</b>" berhasil disimpan ke dalam sistem.');
                    return $this->redirect(['view', 'id' => $model->id]);
                }

                // Cleanup orphan upload if DB save failed
                if ($savedFileName !== null) {
                    SecurityHelper::safeUnlink([$privateDir], $savedFileName);
                }
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
            'guru' => $guru,
            'isPrivileged' => $isPrivileged,
        ]);
    }

    /**
     * Updates an existing ModulAjar model.
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $guru = $this->getCurrentGuru();
        $isPrivileged = $this->isPrivileged();

        if (!$this->canManageModel($model)) {
            throw new ForbiddenHttpException('Anda tidak memiliki izin untuk mengubah modul ajar ini.');
        }

        $oldFilePath = $model->file_path;
        $oldNamaAsli = $model->file_nama_asli;
        $oldUkuran = $model->file_ukuran;
        $oldJumlahUnduh = $model->jumlah_unduh;
        $oldUnitId = $model->unit_id;
        $oldGuruId = $model->guru_id;

        if ($this->request->isPost && $model->load($this->request->post())) {
            // SEC-05: Always restore server-managed fields before processing a validated upload
            $model->file_path = $oldFilePath;
            $model->file_nama_asli = $oldNamaAsli;
            $model->file_ukuran = $oldUkuran;
            $model->jumlah_unduh = $oldJumlahUnduh;

            $unitId = $this->getScopedUnitId();
            if (!$this->isGlobalAdmin()) {
                if ($guru && !$isPrivileged) {
                    $model->guru_id = $oldGuruId;
                    if (!empty($guru->unit_id)) {
                        $model->unit_id = $guru->unit_id;
                    }
                } elseif ($unitId !== null) {
                    $model->unit_id = $unitId;
                } else {
                    $model->unit_id = $oldUnitId;
                }
            }

            $privateDir = SecurityHelper::getPrivateStorageDir('modul-ajar');
            $legacyUploadDir = Yii::getAlias('@backend/web/uploads/modul-ajar');
            $newSavedFileName = null;
            $file = UploadedFile::getInstance($model, 'file_dokumen');
            if ($file) {
                $validation = SecurityHelper::validateUpload(
                    $file,
                    ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx'],
                    SecurityHelper::documentMimes(),
                    15 * 1024 * 1024
                );
                if (empty($validation['valid'])) {
                    Yii::$app->session->setFlash('error', Html::encode($validation['error'] ?? 'Format berkas tidak valid.'));
                    return $this->render('update', [
                        'model' => $model,
                        'guru' => $guru,
                        'isPrivileged' => $isPrivileged,
                    ]);
                }

                $fileName = SecurityHelper::generateSafeFileName('modul', $validation['ext']);
                $filePath = $privateDir . DIRECTORY_SEPARATOR . $fileName;

                if (!$file->saveAs($filePath)) {
                    Yii::$app->session->setFlash('error', 'Gagal menyimpan berkas modul ajar baru ke server.');
                    return $this->render('update', [
                        'model' => $model,
                        'guru' => $guru,
                        'isPrivileged' => $isPrivileged,
                    ]);
                }
                $newSavedFileName = $fileName;
                $model->file_path = $fileName;
                $model->file_nama_asli = basename((string)$file->name);
                $model->file_ukuran = (int)$file->size;
            }

            if ($model->save()) {
                if ($newSavedFileName !== null && !empty($oldFilePath)) {
                    SecurityHelper::safeUnlink([$privateDir, $legacyUploadDir], $oldFilePath);
                }
                Yii::$app->session->setFlash('success', 'Modul ajar "<b>' . Html::encode($model->judul) . '</b>" berhasil diperbarui.');
                return $this->redirect(['view', 'id' => $model->id]);
            }

            // Cleanup orphan upload if DB save failed
            if ($newSavedFileName !== null) {
                SecurityHelper::safeUnlink([$privateDir], $newSavedFileName);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'guru' => $guru,
            'isPrivileged' => $isPrivileged,
        ]);
    }

    /**
     * Halaman publik untuk melihat dan mengunduh materi yang dibagikan guru lewat link.
     */
    public function actionShare($id)
    {
        if (Yii::$app->user->isGuest) {
            $ip = (string)(Yii::$app->request->userIP ?: 'unknown');
            if (!SecurityHelper::checkRateLimit('modul_share:' . $ip, 60, 60)) {
                throw new TooManyRequestsHttpException('Terlalu banyak permintaan. Silakan coba lagi beberapa saat.');
            }
        }

        $model = $this->findModel($id);
        $this->assertCanAccessModel($model, true);

        return $this->render('share', [
            'model' => $model,
        ]);
    }

    /**
     * Unduh file modul dan update counter jumlah unduhan.
     */
    public function actionDownload($id)
    {
        $ip = (string)(Yii::$app->request->userIP ?: 'unknown');
        if (Yii::$app->user->isGuest) {
            if (!SecurityHelper::checkRateLimit('modul_download:' . $ip, 30, 60)) {
                throw new TooManyRequestsHttpException('Batas unduhan sementara tercapai. Silakan coba lagi nanti.');
            }
        }

        $model = $this->findModel($id);
        $this->assertCanAccessModel($model, true);

        $fallbackRoute = Yii::$app->user->isGuest ? ['share', 'id' => $model->id] : ['view', 'id' => $model->id];

        if (empty($model->file_path)) {
            Yii::$app->session->setFlash('warning', 'Modul ini tidak memiliki berkas dokumen langsung untuk diunduh.');
            return $this->redirect($fallbackRoute);
        }

        $fullPath = SecurityHelper::resolveDocumentFile('modul-ajar', $model->file_path, [
            Yii::getAlias('@backend/web/uploads/modul-ajar'),
        ]);
        if ($fullPath === null) {
            Yii::$app->session->setFlash('error', 'Berkas fisik modul tidak ditemukan di server.');
            return $this->redirect($fallbackRoute);
        }

        // SEC-37: Throttle download counter increment per IP + modul ID (10 min window)
        $shouldCount = true;
        if (Yii::$app->has('cache') && Yii::$app->cache) {
            $cntKey = 'modul_dl_cnt_' . $model->id . '_' . sha1($ip);
            if (Yii::$app->cache->get($cntKey)) {
                $shouldCount = false;
            } else {
                Yii::$app->cache->set($cntKey, 1, 600);
            }
        }
        if ($shouldCount) {
            $model->updateCounters(['jumlah_unduh' => 1]);
        }

        $downloadName = SecurityHelper::sanitizeDownloadFilename(
            (string)($model->file_nama_asli ?: basename($fullPath)),
            basename($fullPath)
        );
        return SecurityHelper::sendSafeFile($fullPath, $downloadName, false);
    }

    /**
     * Deletes an existing ModulAjar model.
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        if (!$this->canManageModel($model)) {
            throw new ForbiddenHttpException('Anda tidak memiliki hak untuk menghapus modul ajar ini.');
        }

        $privateDir = SecurityHelper::getPrivateStorageDir('modul-ajar', false);
        $legacyUploadDir = Yii::getAlias('@backend/web/uploads/modul-ajar');
        $filePathToDelete = $model->file_path;
        $judul = $model->judul;

        if ($model->delete()) {
            if (!empty($filePathToDelete)) {
                SecurityHelper::safeUnlink([$privateDir, $legacyUploadDir], $filePathToDelete);
            }
            Yii::$app->session->setFlash('success', 'Modul Ajar "<b>' . Html::encode($judul) . '</b>" berhasil dihapus.');
        }

        return $this->redirect(['index']);
    }

    /**
     * Finds the ModulAjar model based on its primary key value.
     */
    protected function findModel($id)
    {
        if (($model = ModulAjar::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Modul ajar yang diminta tidak ditemukan.');
    }
}

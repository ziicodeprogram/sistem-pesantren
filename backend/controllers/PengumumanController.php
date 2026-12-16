<?php

namespace backend\controllers;

use Yii;
use common\models\Pengumuman;
use common\components\SecurityHelper;
use yii\helpers\Html;
use yii\data\ActiveDataProvider;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\UploadedFile;
use yii\filters\VerbFilter;

class PengumumanController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => \yii\filters\AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['portal', 'view', 'download-pdf'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                    [
                        'actions' => ['index', 'create', 'update', 'delete'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            return $user && $this->isAdminPengumuman($user);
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

    private function isAdminPengumuman($user): bool
    {
        if (!$user) {
            return false;
        }
        $role = strtolower(trim((string)$user->role));
        return (
            $user->isSuperAdmin()
            || $user->isPengasuh()
            || $user->isKepala()
            || $user->isUnitAdmin()
            || $role === 'superadmin'
            || $role === 'admin'
            || $role === '1'
            || $role === 'pengasuh'
            || strpos($role, 'admin_') === 0
            || strpos($role, 'kepala') === 0
        );
    }

    // Helper Ekstrak Unit ID
    private function getUserUnitId()
    {
        $user = Yii::$app->user->identity;
        $role = strtolower(trim((string)$user->role));

        if (
            $user->isSuperAdmin()
            || $user->isPengasuh()
            || $user->isBendaharaPusat()
            || $user->isKasir()
            || $user->isKeamanan()
            || $user->isPetugasAsrama()
            || $user->isDapur()
            || $user->isUks()
            || $user->isEditorWeb()
            || in_array($role, ['superadmin', '1', 'admin', 'pengasuh', 'bendahara_pusat', 'kasir', 'keamanan', 'petugas_keamanan', 'kamtib', 'petugas_asrama', 'dapur', 'uks', 'editor_web'], true)
        ) {
            return null; // Global / lintas unit
        }

        if (strpos($role, 'admin_') === 0) {
            $angka = str_replace('admin_', '', $role);
            if (is_numeric($angka)) return (int)$angka;
        }

        if ($user->isWali()) {
            $santri = \common\models\Santri::findByUser($user);
            return ($santri && !empty($santri->unit_id)) ? (int)$santri->unit_id : null;
        }

        if ($user->isGuru()) {
            if (!empty($user->unit_id) && (int)$user->unit_id > 0) {
                return (int)$user->unit_id;
            }
            if ($user->guru && !empty($user->guru->unit_id)) {
                return (int)$user->guru->unit_id;
            }
            return null;
        }

        $mapped = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : ($user->unit_id ?? null);
        return ($mapped !== null && (int)$mapped > 0) ? (int)$mapped : null;
    }

    /**
     * Memeriksa apakah user termasuk staf internal (guru, bendahara, keamanan, asrama, dapur, uks, editor_web, kasir)
     * agar tidak salah diklasifikasikan sebagai walisantri.
     */
    private function isInternalStaff($user): bool
    {
        if (!$user) {
            return false;
        }
        $role = strtolower(trim((string)($user->role ?? '')));
        if ($user->isWali()) {
            return false;
        }
        return (
            $user->isGuru()
            || $user->isBendahara()
            || $user->isKasir()
            || $user->isKeamanan()
            || $user->isPetugasAsrama()
            || $user->isDapur()
            || $user->isUks()
            || $user->isEditorWeb()
            || in_array($role, ['guru', 'kasir', 'keamanan', 'petugas_keamanan', 'kamtib', 'petugas_asrama', 'dapur', 'uks', 'editor_web'], true)
            || strpos($role, 'bendahara_') === 0
        );
    }

    /**
     * Daftar target_role yang boleh dilihat user pada portal/view/download-pdf.
     * Mengembalikan null jika boleh melihat semua target_role (Admin/Pengasuh/Kepala).
     */
    private function getAllowedTargetRoles($user): ?array
    {
        if ($this->isAdminPengumuman($user)) {
            return null;
        }
        if ($this->isInternalStaff($user)) {
            return ['Semua', 'guru'];
        }
        if ($user && $user->isWali()) {
            return ['Semua', 'walisantri'];
        }
        return ['Semua'];
    }

    // 🌟 Kelola Pengumuman (Khusus Admin)
    public function actionIndex()
    {
        $unitId = $this->getUserUnitId();
        $isSuperAdmin = ($unitId === null);
        $allUnits = \common\models\UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all();

        // Parameter Filter
        $q = trim((string)Yii::$app->request->get('q', ''));
        $targetRoleFilter = trim((string)Yii::$app->request->get('target_role', ''));
        $unitFilter = Yii::$app->request->get('unit_id', '');

        // Scope Query Dasar
        $baseScopeQuery = Pengumuman::find();
        if ($unitId !== null) {
            $baseScopeQuery->andWhere(['or', ['unit_id' => $unitId], ['unit_id' => null]]);
        }

        // Statistik KPI Ringkasan
        $totalPengumuman = (int)(clone $baseScopeQuery)->count();
        $totalGuru = (int)(clone $baseScopeQuery)->andWhere(['target_role' => 'guru'])->count();
        $totalWali = (int)(clone $baseScopeQuery)->andWhere(['target_role' => 'walisantri'])->count();
        $totalSemua = (int)(clone $baseScopeQuery)->andWhere(['target_role' => 'Semua'])->count();
        $totalPdf = (int)(clone $baseScopeQuery)->andWhere(['and', ['not', ['file_pdf' => null]], ['!=', 'file_pdf', '']])->count();

        // Query Utama dengan Filter
        $query = clone $baseScopeQuery;

        $selectedUnitId = null;
        if (!$isSuperAdmin) {
            $selectedUnitId = $unitId;
        } else {
            if ($unitFilter !== '' && $unitFilter !== 'all') {
                $selectedUnitId = (int)$unitFilter;
                $query->andWhere(['unit_id' => $selectedUnitId]);
            }
        }

        if ($targetRoleFilter !== '' && $targetRoleFilter !== 'all') {
            $query->andWhere(['target_role' => $targetRoleFilter]);
        }

        if ($q !== '') {
            $isPgsql = Yii::$app->db->driverName === 'pgsql';
            $likeOp = $isPgsql ? 'ilike' : 'like';
            $query->andWhere(['or', [$likeOp, 'judul', $q], [$likeOp, 'deskripsi', $q]]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query->orderBy(['id' => SORT_DESC]),
            'pagination' => ['pageSize' => 15],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'q' => $q,
            'targetRoleFilter' => $targetRoleFilter,
            'selectedUnitId' => $selectedUnitId,
            'unitFilter' => $unitFilter,
            'allUnits' => $allUnits,
            'isSuperAdmin' => $isSuperAdmin,
            'totalPengumuman' => $totalPengumuman,
            'totalGuru' => $totalGuru,
            'totalWali' => $totalWali,
            'totalSemua' => $totalSemua,
            'totalPdf' => $totalPdf,
        ]);
    }

    // 🌟 Halaman Baca Pengumuman (Untuk Staf Internal & Wali Santri)
    public function actionPortal()
    {
        $user = Yii::$app->user->identity;
        $unitId = $this->getUserUnitId();

        $query = \common\models\Pengumuman::find();

        // ========================================================
        // 🚀 FIX KEBOCORAN ROLE: Klasifikasi Admin / Staf Internal / Wali Santri
        // ========================================================
        $allowedTargets = $this->getAllowedTargetRoles($user);
        if ($allowedTargets !== null) {
            $query->andWhere(['in', 'target_role', $allowedTargets]);
        }
        // ========================================================

        // Filter berdasarkan Unit Pendidikan
        if ($unitId !== null) {
            $query->andWhere(['or', ['unit_id' => $unitId], ['unit_id' => null]]);
        }

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => $query->orderBy(['id' => SORT_DESC]),
            'pagination' => ['pageSize' => 15],
        ]);

        return $this->render('portal', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Validasi izin baca satu pengumuman berdasarkan unit_id & target_role.
     *
     * @throws ForbiddenHttpException
     */
    private function assertCanReadPengumuman(Pengumuman $model, $user): void
    {
        $unitId = $this->getUserUnitId();

        if ($unitId !== null && $model->unit_id !== null && (int)$model->unit_id !== (int)$unitId) {
            throw new ForbiddenHttpException('Anda tidak berhak melihat pengumuman dari unit lain.');
        }

        $allowedTargets = $this->getAllowedTargetRoles($user);
        if ($allowedTargets !== null && !in_array((string)$model->target_role, $allowedTargets, true)) {
            throw new ForbiddenHttpException('Anda tidak memiliki izin untuk melihat pengumuman ini.');
        }
    }

    public function actionView($id)
    {
        $model = $this->findModel($id);
        $user = Yii::$app->user->identity;
        $this->assertCanReadPengumuman($model, $user);

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Unduh / tampilkan lampiran PDF pengumuman secara aman dengan kontrol akses role & unit.
     */
    public function actionDownloadPdf($id)
    {
        $model = $this->findModel($id);
        $user = Yii::$app->user->identity;
        $this->assertCanReadPengumuman($model, $user);

        if (empty($model->file_pdf)) {
            throw new NotFoundHttpException('Lampiran PDF tidak tersedia untuk pengumuman ini.');
        }

        $filePath = SecurityHelper::resolveDocumentFile('pengumuman', $model->file_pdf, [
            Yii::getAlias('@backend/web/uploads/pengumuman'),
        ]);
        if (!$filePath) {
            throw new NotFoundHttpException('File lampiran PDF tidak ditemukan di server.');
        }

        $safeName = SecurityHelper::sanitizeDownloadFilename($model->file_pdf, 'pengumuman.pdf');
        return SecurityHelper::sendSafeFile($filePath, $safeName, true);
    }

    public function actionCreate()
    {
        $model = new Pengumuman();
        $unitId = $this->getUserUnitId();

        if ($unitId !== null) {
            $model->unit_id = $unitId;
        }

        if ($model->load(Yii::$app->request->post())) {
            // Cegah mass-assignment terhadap file_pdf dan paksa unit_id bila bukan superadmin
            $model->file_pdf = null;
            if ($unitId !== null) {
                $model->unit_id = $unitId;
            }

            $model->pdf_file = UploadedFile::getInstance($model, 'pdf_file');

            if ($model->pdf_file) {
                $res = SecurityHelper::validateUpload($model->pdf_file, ['pdf'], ['application/pdf'], 5 * 1024 * 1024);
                if (empty($res['valid'])) {
                    Yii::$app->session->setFlash('error', 'Lampiran PDF ditolak: ' . Html::encode($res['error'] ?? 'Format PDF tidak valid.'));
                    return $this->render('create', [
                        'model' => $model,
                    ]);
                }
                $dir = Yii::getAlias('@backend/web/uploads/pengumuman/');
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }

                $fileName = SecurityHelper::generateSafeFileName('PENGUMUMAN', $res['ext']);
                if ($model->pdf_file->saveAs($dir . $fileName)) {
                    $model->file_pdf = $fileName;
                }
            }

            $model->created_by = Yii::$app->user->id;

            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Pengumuman baru berhasil diterbitkan!');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $unitId = $this->getUserUnitId();
        if ($unitId !== null && ($model->unit_id === null || (int)$model->unit_id !== (int)$unitId)) {
            throw new ForbiddenHttpException('Anda tidak berhak mengubah pengumuman global atau milik unit lain.');
        }

        $oldPdf = $model->file_pdf;

        if ($model->load(Yii::$app->request->post())) {
            // Pertahankan file_pdf asli sebelum cek upload baru
            $model->file_pdf = $oldPdf;
            if ($unitId !== null) {
                $model->unit_id = $unitId;
            }

            $model->pdf_file = UploadedFile::getInstance($model, 'pdf_file');

            if ($model->pdf_file) {
                $res = SecurityHelper::validateUpload($model->pdf_file, ['pdf'], ['application/pdf'], 5 * 1024 * 1024);
                if (empty($res['valid'])) {
                    Yii::$app->session->setFlash('error', 'Lampiran PDF ditolak: ' . Html::encode($res['error'] ?? 'Format PDF tidak valid.'));
                    return $this->render('update', [
                        'model' => $model,
                    ]);
                }
                $dir = Yii::getAlias('@backend/web/uploads/pengumuman/');
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }

                $fileName = SecurityHelper::generateSafeFileName('PENGUMUMAN', $res['ext']);
                if ($model->pdf_file->saveAs($dir . $fileName)) {
                    if (!empty($oldPdf)) {
                        SecurityHelper::safeUnlink([Yii::getAlias('@backend/web/uploads/pengumuman')], $oldPdf);
                    }
                    $model->file_pdf = $fileName;
                }
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Pengumuman berhasil diperbarui!');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id)
    {
        try {
            $model = $this->findModel($id);
            $unitId = $this->getUserUnitId();
            if ($unitId !== null && ($model->unit_id === null || (int)$model->unit_id !== (int)$unitId)) {
                throw new ForbiddenHttpException('Anda tidak berhak menghapus pengumuman global atau milik unit lain.');
            }

            $judul = Html::encode($model->judul ?? 'Pengumuman');
            if (!empty($model->file_pdf)) {
                SecurityHelper::safeUnlink([Yii::getAlias('@backend/web/uploads/pengumuman')], $model->file_pdf);
            }
            $model->delete();
            Yii::$app->session->setFlash('success', "✅ Pengumuman \"{$judul}\" berhasil dihapus.");
        } catch (ForbiddenHttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            Yii::error("Gagal menghapus pengumuman #{$id}: " . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus pengumuman.");
        }

        return $this->redirect(['index']);
    }

    protected function findModel($id)
    {
        if (($model = Pengumuman::findOne($id)) !== null) {
            return $model;
        }
        throw new NotFoundHttpException('Halaman pengumuman tidak ditemukan.');
    }
}
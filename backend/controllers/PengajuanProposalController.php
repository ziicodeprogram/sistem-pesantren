<?php
namespace backend\controllers;

use Yii;
use common\models\PengajuanProposal;
use common\components\SecurityHelper;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\web\UploadedFile;
use yii\data\ActiveDataProvider;

class PengajuanProposalController extends Controller
{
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
                            return $user && !$user->isWali();
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'delete' => ['POST'],
                    'proses-keputusan' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Helper identifikasi user, role, unit, dan wewenang keputusan
     */
    private function getUserContext()
    {
        $user = Yii::$app->user->identity;
        $role = strtolower(trim((string)($user->role ?? '')));
        $isSuperadmin = ($user->isSuperAdmin() || $user->isPengasuh() || $user->isBendaharaPusat() || $role === 'admin' || $role == 1 || $role === '1' || $role === 'superadmin' || $role === 'pengasuh' || $role === 'bendahara_pusat');
        
        $userUnitId = null;
        if (!$isSuperadmin) {
            if (strpos($role, 'admin_') === 0) {
                $userUnitId = (int)substr($role, 6);
            } elseif (strpos($role, 'bendahara_') === 0) {
                $userUnitId = (int)substr($role, 10);
            } elseif (in_array($role, ['petugas_asrama', 'dapur', 'keamanan', 'piket_asrama', 'admin_pondok', 'admin_madin', 'bendahara_madin', 'bendahara_pondok'])) {
                $userUnitId = $user->resolvePesantrenUnitId() ?: 3;
            } elseif (!empty($user->guru) && !empty($user->guru->unit_id)) {
                $userUnitId = (int)$user->guru->unit_id;
            } elseif (!empty($user->unit_id)) {
                $userUnitId = (int)$user->unit_id;
            } elseif (method_exists($user, 'getMappedUnitId')) {
                $userUnitId = $user->getMappedUnitId();
            }
        }
        
        $isKepala = ($isSuperadmin || $user->isKepala() || $user->isUnitAdmin() || $role === 'kepala_madrasah' || $role === 'kepala' || strpos($role, 'admin_') === 0);
        
        return [$user, $role, $isSuperadmin, $userUnitId, $isKepala];
    }

    // 🌟 HALAMAN DAFTAR PROPOSAL
    public function actionIndex()
    {
        [$user, $role, $isSuperadmin, $userUnitId, $isKepala] = $this->getUserContext();

        $query = PengajuanProposal::find()->orderBy(['id' => SORT_DESC]);

        if (!$isSuperadmin) {
            if ($isKepala && $userUnitId) {
                // Admin unit / Kepala madrasah hanya melihat proposal unitnya sendiri ATAU yang diajukannya sendiri
                $query->andWhere(['or', ['unit_id' => $userUnitId], ['pemohon_id' => $user->id]]);
            } else {
                // Guru/staf hanya dapat melihat proposal milik dirinya sendiri
                $query->andWhere(['or', ['pemohon_id' => $user->id], ['created_by' => $user->username]]);
            }
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 20],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'isKepala' => $isKepala,
            'isSuperadmin' => $isSuperadmin,
        ]);
    }

    // 🌟 HALAMAN PENGAJUAN (UNTUK GURU/STAF)
    public function actionCreate()
    {
        [$user, $role, $isSuperadmin, $userUnitId, $isKepala] = $this->getUserContext();
        $model = new PengajuanProposal();
        $oldFile = $model->file_lampiran;

        if ($model->load(Yii::$app->request->post())) {
            $post = Yii::$app->request->post();
            // Restore file_lampiran so POST mass-assignment cannot spoof filenames
            $model->file_lampiran = $oldFile;

            // Auto Generate Nomor Pengajuan (Contoh: PRD-082026-001)
            $prefix = "PRD-" . date('mY') . "-";
            $lastData = PengajuanProposal::find()->where(['like', 'no_pengajuan', $prefix])->orderBy(['id' => SORT_DESC])->one();
            $urut = $lastData ? ((int)substr($lastData->no_pengajuan, -3)) + 1 : 1;
            $model->no_pengajuan = $prefix . str_pad($urut, 3, "0", STR_PAD_LEFT);
            
            // Set Data Default
            $model->tanggal_pengajuan = date('Y-m-d');
            $model->status_pengajuan = 'Menunggu';
            $model->created_by = $user->username;
            $model->pemohon_id = $user->id ?? 0;

            // Kunci unit_id agar tidak bocor
            if (!$isSuperadmin) {
                $model->unit_id = $userUnitId;
            } elseif (empty($model->unit_id)) {
                $model->unit_id = $userUnitId;
            }

            // Bersihkan Titik Rupiah dari Inputan Nominal (Rp 1.000.000 jadi 1000000)
            if (isset($post['PengajuanProposal']['total_dana'])) {
                $model->total_dana = (float)str_replace(['Rp', '.', ' '], '', $post['PengajuanProposal']['total_dana']);
            }

            // Eksekusi Upload File Lampiran Proposal ke Private Storage
            $file = UploadedFile::getInstance($model, 'file_lampiran');
            if ($file) {
                $allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'zip', 'jpg', 'jpeg', 'png'];
                $res = SecurityHelper::validateUpload($file, $allowedExts, SecurityHelper::documentMimes(), 10 * 1024 * 1024);
                if (empty($res['valid'])) {
                    Yii::$app->session->setFlash('error', 'Lampiran proposal ditolak: ' . Html::encode($res['error'] ?? 'Format berkas tidak valid.'));
                    return $this->render('create', [
                        'model' => $model,
                        'isSuperadmin' => $isSuperadmin,
                    ]);
                }
                $ext = $res['ext'];
                $fileName = SecurityHelper::generateSafeFileName('proposal', $ext);
                $privateDir = SecurityHelper::getPrivateStorageDir('proposal');
                if ($file->saveAs($privateDir . DIRECTORY_SEPARATOR . $fileName)) {
                    $model->file_lampiran = $fileName;
                }
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', '✅ Proposal berhasil diajukan! Menunggu tinjauan Kepala Madrasah/Pimpinan.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'isSuperadmin' => $isSuperadmin,
        ]);
    }

    // 🌟 HALAMAN DETAIL & PANEL REVIEW
    public function actionView($id)
    {
        [$user, $role, $isSuperadmin, $userUnitId, $isKepala] = $this->getUserContext();
        $model = $this->findModel($id);

        // Validasi Otoritas Akses (Cegah Kebocoran Antar Unit/Role - Fail Closed)
        if (!$isSuperadmin) {
            $isOwner = ($model->pemohon_id == $user->id || $model->created_by === $user->username);
            if ($isKepala) {
                $sameUnit = ($userUnitId !== null && $model->unit_id !== null && (int)$model->unit_id === (int)$userUnitId);
                if (!$sameUnit && !$isOwner) {
                    throw new ForbiddenHttpException('Anda tidak berhak mengakses proposal dari unit lain.');
                }
            } else {
                if (!$isOwner) {
                    throw new ForbiddenHttpException('Anda hanya dapat mengakses proposal yang Anda ajukan sendiri.');
                }
            }
        }

        // Tentukan apakah user punya wewenang menyetujui proposal ini (Fail-Closed unit check)
        $canReview = false;
        if ($isSuperadmin) {
            $canReview = true;
        } elseif ($isKepala && $userUnitId !== null && $model->unit_id !== null && (int)$model->unit_id === (int)$userUnitId) {
            $canReview = true;
        }

        return $this->render('view', [
            'model' => $model,
            'isKepala' => $canReview,
        ]);
    }

    // 🌟 UNDUH LAMPIRAN PROPOSAL SECARA TEROTENTIKASI
    public function actionDownload($id)
    {
        [$user, $role, $isSuperadmin, $userUnitId, $isKepala] = $this->getUserContext();
        $model = $this->findModel($id);

        if (!$isSuperadmin) {
            $isOwner = ($model->pemohon_id == $user->id || $model->created_by === $user->username);
            $sameUnitKepala = ($isKepala && $userUnitId !== null && $model->unit_id !== null && (int)$model->unit_id === (int)$userUnitId);
            if (!$isOwner && !$sameUnitKepala) {
                throw new ForbiddenHttpException('Anda tidak berhak mengunduh lampiran proposal ini.');
            }
        }

        if (empty($model->file_lampiran)) {
            throw new NotFoundHttpException('Lampiran proposal tidak ditemukan.');
        }

        $filePath = SecurityHelper::resolveDocumentFile('proposal', $model->file_lampiran, [
            Yii::getAlias('@backend/web/uploads/proposal'),
        ]);

        if (!$filePath) {
            throw new NotFoundHttpException('File fisik lampiran proposal tidak ditemukan.');
        }

        $downloadName = SecurityHelper::sanitizeDownloadFilename($model->file_lampiran, 'proposal.pdf');
        return SecurityHelper::sendSafeFile($filePath, $downloadName, true);
    }
    
    // 🌟 AKSI KUNCI: PANEL KEPUTUSAN KEPALA MADRASAH / PIMPINAN (FAIL-CLOSED SEC-23)
    public function actionProsesKeputusan($id)
    {
        [$user, $role, $isSuperadmin, $userUnitId, $isKepala] = $this->getUserContext();
        $model = $this->findModel($id);
        
        $canApprove = $isSuperadmin || ($isKepala && $userUnitId !== null && $model->unit_id !== null && (int)$model->unit_id === (int)$userUnitId);
        if (!$canApprove) {
            throw new ForbiddenHttpException('Anda tidak memiliki wewenang untuk memproses keputusan proposal ini.');
        }

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post();
            $keputusan = $post['keputusan'] ?? ''; // 'Disetujui', 'Ditolak', 'Revisi'
            $catatan = $post['catatan'] ?? '';

            if (in_array($keputusan, ['Disetujui', 'Ditolak', 'Revisi'], true)) {
                $model->status_pengajuan = $keputusan;
                $model->catatan_kepala = $catatan;
                $model->tanggal_keputusan = date('Y-m-d H:i:s');
                $model->disetujui_oleh = $user->username;

                if ($model->save()) {
                    $safeKeputusan = Html::encode($keputusan);
                    Yii::$app->session->setFlash('success', "✅ Proposal telah berhasil di-<b>{$safeKeputusan}</b>!");
                } else {
                    Yii::$app->session->setFlash('error', "❌ Gagal memproses keputusan.");
                }
            }
        }
        return $this->redirect(['view', 'id' => $model->id]);
    }

    public function actionDelete($id)
    {
        [$user, $role, $isSuperadmin, $userUnitId, $isKepala] = $this->getUserContext();
        $model = $this->findModel($id);

        $isOwner = ($model->pemohon_id == $user->id || $model->created_by === $user->username);
        $sameUnitKepala = ($isKepala && $userUnitId !== null && $model->unit_id !== null && (int)$model->unit_id === (int)$userUnitId);
        if (!$isSuperadmin && !$isOwner && !$sameUnitKepala) {
            throw new ForbiddenHttpException('Anda tidak diizinkan menghapus proposal ini.');
        }

        if (!$isSuperadmin && $model->status_pengajuan !== 'Menunggu') {
            throw new ForbiddenHttpException('Proposal yang telah diproses tidak dapat dihapus.');
        }

        try {
            if (!empty($model->file_lampiran)) {
                SecurityHelper::safeUnlink([
                    SecurityHelper::getPrivateStorageDir('proposal'),
                    Yii::getAlias('@backend/web/uploads/proposal'),
                ], $model->file_lampiran);
            }
            $noPengajuan = Html::encode($model->no_pengajuan ?? 'Proposal');
            $model->delete();
            Yii::$app->session->setFlash('success', "✅ Proposal {$noPengajuan} berhasil dihapus.");
        } catch (\Exception $e) {
            Yii::error("Gagal menghapus proposal #{$id}: " . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus proposal.");
        }

        return $this->redirect(['index']);
    }

    protected function findModel($id)
    {
        if (($model = PengajuanProposal::findOne($id)) !== null) {
            return $model;
        }
        throw new NotFoundHttpException('Data proposal tidak ditemukan.');
    }
}
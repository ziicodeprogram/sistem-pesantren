<?php

namespace backend\controllers;

use Yii;
use common\components\SecurityHelper;
use common\models\Kantin;
use common\models\KantinSearch;
use common\models\User;
use common\models\RiwayatUangSaku;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

/**
 * KantinController mengelola CRUD dan monitoring operasional kantin-kantin pesantren.
 */
class KantinController extends Controller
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
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!($user instanceof User)) {
                                return false;
                            }

                            // 🛡️ 1. CEK PAKET LANGGANAN TENANT (FITUR KANTIN)
                            $tenantManager = Yii::$app->tenantManager ?? null;
                            if ($tenantManager && !$tenantManager->hasFeature('kantin')) {
                                return false;
                            }

                            if ($user->isSuperAdmin() || $user->isPengasuh() || $user->isBendaharaPusat()) {
                                return true;
                            }
                            $role = $user->getRoleLower();
                            // 🛡️ 2. HANYA ROLE PUSAT / YAYASAN / PESANTREN (TIDAK BOLEH ADMIN/BENDAHARA SEKOLAH FORMAL)
                            $pesantrenUnitId = User::resolvePesantrenUnitId();
                            $allowedPesantrenRoles = ['bendahara_' . $pesantrenUnitId, 'admin_' . $pesantrenUnitId, 'bendahara_pondok', 'admin_pondok', 'bendahara_madin', 'admin_madin', 'bendahara_3', 'admin_3'];
                            return in_array($role, $allowedPesantrenRoles, true);
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'toggle-status' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Validasi sebelum menjalankan action untuk memberikan respon error yang jelas
     */
    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        $tenantManager = Yii::$app->tenantManager ?? null;
        if ($tenantManager && !$tenantManager->hasFeature('kantin')) {
            throw new \yii\web\ForbiddenHttpException('Fitur Manajemen Kantin & E-Money tidak aktif pada paket langganan Anda. Silakan tingkatkan paket langganan Anda ke Pesantren Digital & E-Money atau Yayasan Terpadu.');
        }

        $user = Yii::$app->user->identity;
        if ($user) {
            $role = strtolower(trim((string)$user->role));
            // Tolak akses jika role unit sekolah formal
            if (in_array($role, ['admin_1', 'admin_2', 'bendahara_1', 'bendahara_2', 'guru'], true)) {
                throw new \yii\web\ForbiddenHttpException('Akses Ditolak: Anda berstatus Administrator / Bendahara Sekolah Formal dan tidak memiliki izin mengelola Unit Kantin Pesantren/Yayasan.');
            }
        }

        return true;
    }

    /**
     * Menampilkan daftar seluruh kantin dan statistik ringkasan keuangan
     */
    public function actionIndex()
    {
        $searchModel = new KantinSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        $dataProvider->query->with(['user']);

        // Hitung statistik global kantin
        $totalKantinAktif = Kantin::find()->where(['status_aktif' => 1])->count();
        $totalSemuaKantin = Kantin::find()->count();

        $totalOmzetGlobal = (float) RiwayatUangSaku::find()
            ->where(['jenis_transaksi' => 'Keluar'])
            ->andWhere(['not', ['kantin_id' => null]])
            ->sum('nominal') ?: 0;

        // Pencairan dari distribusi dana kategori unit kantin
        $kantinNames = Kantin::find()->select('nama_kantin')->column();
        $pencairanQuery = (new \yii\db\Query())->from('distribusi_dana');
        if (!empty($kantinNames)) {
            $pencairanQuery->where(['or',
                ['ilike', 'kategori_unit', 'kantin'],
                ['in', 'kategori_unit', $kantinNames]
            ]);
        } else {
            $pencairanQuery->where(['ilike', 'kategori_unit', 'kantin']);
        }
        $totalPencairanGlobal = (float) $pencairanQuery->sum('nominal') ?: 0;

        $totalSisaSaldoGlobal = $totalOmzetGlobal - $totalPencairanGlobal;

        // Preload omzet & jumlah transaksi semua kantin pada halaman aktif dalam 1 query GROUP BY
        $pageModels = $dataProvider->getModels();
        $kantinStatsMap = Kantin::getStatsMap(array_map(static function ($m) {
            return (int)$m->id;
        }, $pageModels));

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'totalKantinAktif' => $totalKantinAktif,
            'totalSemuaKantin' => $totalSemuaKantin,
            'totalOmzetGlobal' => $totalOmzetGlobal,
            'totalPencairanGlobal' => $totalPencairanGlobal,
            'totalSisaSaldoGlobal' => $totalSisaSaldoGlobal,
            'kantinStatsMap' => $kantinStatsMap,
        ]);
    }

    /**
     * Menampilkan profil detail kantin, akun kasir, dan riwayat transaksinya
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        $recentTransactions = $model->getRecentTransactions(20);

        return $this->render('view', [
            'model' => $model,
            'recentTransactions' => $recentTransactions,
        ]);
    }

    /**
     * Membuat kantin baru dan opsional membuat akun login kasirnya secara otomatis
     */
    public function actionCreate()
    {
        $model = new Kantin();
        $model->status_aktif = 1;

        if ($model->load(Yii::$app->request->post())) {
            $transaction = Yii::$app->db->beginTransaction();
            try {
                // Skenario A: Otomatis Buat Akun Kasir Baru
                if ($model->create_user_kasir) {
                    // MED-09: Enforce SaaS tenant max_users quota before creating kasir account
                    $tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
                    if ($tenantManager && !$tenantManager->canAddUser()) {
                        $transaction->rollBack();
                        $model->addError('kasir_username', 'Kuota akun pengguna pada paket langganan Anda telah mencapai batas maksimal. Tidak dapat membuat akun kasir baru.');
                        return $this->render('create', ['model' => $model]);
                    }

                    if (empty($model->kasir_username)) {
                        $transaction->rollBack();
                        $model->addError('kasir_username', 'Username kasir wajib diisi jika membuat akun kasir otomatis.');
                        return $this->render('create', ['model' => $model]);
                    }

                    if (empty($model->kasir_password) || mb_strlen((string)$model->kasir_password) < 8) {
                        $transaction->rollBack();
                        $model->addError('kasir_password', 'Password kasir wajib diisi minimal 8 karakter.');
                        return $this->render('create', ['model' => $model]);
                    }

                    $kasirUsername = strtolower(trim((string)$model->kasir_username));
                    // Cek username duplikat
                    $existingUser = User::findOne(['username' => $kasirUsername]);
                    if ($existingUser) {
                        $transaction->rollBack();
                        $model->addError('kasir_username', 'Username kasir sudah digunakan oleh akun lain. Silakan pilih username lain.');
                        return $this->render('create', ['model' => $model]);
                    }

                    $kasir = new User();
                    $kasir->scenario = User::SCENARIO_CREATE;
                    $kasir->username = $kasirUsername;
                    $kasir->email = !empty($model->kasir_email) ? trim((string)$model->kasir_email) : $kasir->username . '@pesantren.com';
                    $kasir->role = 'kasir';
                    $kasir->status = User::STATUS_ACTIVE;
                    $kasir->new_password = (string)$model->kasir_password;

                    if (!$kasir->validate()) {
                        $errorMsg = implode(', ', $kasir->getFirstErrors());
                        $model->addError('kasir_username', 'Gagal membuat akun kasir: ' . $errorMsg);
                        $transaction->rollBack();
                        return $this->render('create', ['model' => $model]);
                    }

                    $kasir->setPassword($kasir->new_password);
                    $kasir->generateAuthKey();

                    if (!$kasir->save(false)) {
                        $model->addError('kasir_username', 'Gagal menyimpan akun kasir baru.');
                        $transaction->rollBack();
                        return $this->render('create', ['model' => $model]);
                    }

                    $model->user_id = $kasir->id;
                } elseif (!empty($model->user_id)) {
                    // Validasi jika memilih akun user existing: wajib strictly role 'kasir' (SEC-02)
                    $selectedUser = User::findOne((int)$model->user_id);
                    if (!$selectedUser || !$selectedUser->isKasir()) {
                        $transaction->rollBack();
                        $model->addError('user_id', 'Akun yang ditautkan ke kantin wajib memiliki role kasir.');
                        return $this->render('create', ['model' => $model]);
                    }
                }

                if ($model->save()) {
                    $transaction->commit();
                    Yii::$app->session->setFlash('success', "✅ Berhasil menambahkan kantin baru: <b>" . Html::encode($model->nama_kantin) . "</b>.");
                    return $this->redirect(['view', 'id' => $model->id]);
                } else {
                    $transaction->rollBack();
                }
            } catch (\Throwable $e) {
                $transaction->rollBack();
                Yii::error('Gagal membuat kantin: ' . $e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', "Terjadi kesalahan saat menyimpan data kantin. Silakan coba lagi.");
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Memperbarui informasi kantin dan opsional reset password kasirnya
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $origUserId = $model->user_id;

        if ($model->load(Yii::$app->request->post())) {
            // SEC-02: Cegah pembajakan akun lain melalui manipulasi user_id kantin
            if ($model->user_id != $origUserId) {
                if (!empty($origUserId)) {
                    // Jangan izinkan mengganti user_id kantin yang sudah tertaut ke akun lain
                    $model->user_id = $origUserId;
                } elseif (!empty($model->user_id)) {
                    $candidateUser = User::findOne((int)$model->user_id);
                    if (!$candidateUser || !$candidateUser->isKasir()) {
                        $model->user_id = $origUserId;
                        $model->addError('user_id', 'Akun yang ditautkan ke kantin wajib memiliki role kasir.');
                        return $this->render('update', ['model' => $model]);
                    }
                }
            }

            $transaction = Yii::$app->db->beginTransaction();
            try {
                // Skenario Reset Password Akun Kasir (SEC-02: hanya untuk role strictly 'kasir' & min 8 karakter)
                if (!empty($model->reset_password)) {
                    if (mb_strlen((string)$model->reset_password) < 8) {
                        $transaction->rollBack();
                        $model->addError('reset_password', 'Password baru kasir minimal 8 karakter.');
                        return $this->render('update', ['model' => $model]);
                    }

                    $targetUser = $model->user_id ? User::findOne((int)$model->user_id) : null;
                    if (!$targetUser || !$targetUser->isKasir() || strtolower(trim((string)$targetUser->role)) !== 'kasir') {
                        $transaction->rollBack();
                        Yii::$app->session->setFlash('error', '❌ Reset password ditolak: akun terkait bukan akun kasir yang valid.');
                        return $this->render('update', ['model' => $model]);
                    }

                    $targetUser->setPassword((string)$model->reset_password);
                    $targetUser->generateAuthKey();
                    $targetUser->save(false, ['password_hash', 'auth_key', 'updated_at']);
                    Yii::$app->session->setFlash('info', "🔑 Password akun kasir <b>" . Html::encode($targetUser->username) . "</b> berhasil diperbarui!");
                }

                if ($model->save()) {
                    $transaction->commit();
                    Yii::$app->session->setFlash('success', "✅ Data kantin <b>" . Html::encode($model->nama_kantin) . "</b> berhasil diperbarui.");
                    return $this->redirect(['view', 'id' => $model->id]);
                } else {
                    $transaction->rollBack();
                }
            } catch (\Throwable $e) {
                $transaction->rollBack();
                Yii::error('Gagal memperbarui kantin #' . $id . ': ' . $e->getMessage(), __METHOD__);
                Yii::$app->session->setFlash('error', "Terjadi kesalahan saat memperbarui data kantin.");
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Mengubah status operasional kantin (Aktif <-> Nonaktif)
     */
    public function actionToggleStatus($id)
    {
        $model = $this->findModel($id);
        $model->status_aktif = ($model->status_aktif == 1) ? 0 : 1;
        $model->save(false);

        $statusText = ($model->status_aktif == 1) ? 'diaktifkan' : 'dinonaktifkan';
        Yii::$app->session->setFlash('info', "Status kantin <b>" . Html::encode($model->nama_kantin) . "</b> berhasil {$statusText}.");

        return $this->redirect(SecurityHelper::safeRedirectBack(['index']));
    }

    /**
     * Menghapus kantin dengan perlindungan integritas data keuangan
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        // Periksa apakah ada riwayat transaksi terkait
        $countTrx = $model->getTotalTransaksi();
        if ($countTrx > 0) {
            Yii::$app->session->setFlash('warning', "⚠️ Kantin <b>" . Html::encode($model->nama_kantin) . "</b> tidak dapat dihapus permanen karena memiliki <b>{$countTrx} data transaksi keuangan</b>. Silakan nonaktifkan statusnya agar tetap tercatat dalam pembukuan.");
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $nama = Html::encode($model->nama_kantin);
        $model->delete();

        Yii::$app->session->setFlash('success', "🗑️ Kantin <b>{$nama}</b> berhasil dihapus dari sistem.");
        return $this->redirect(['index']);
    }

    /**
     * Mencari model Kantin berdasarkan ID
     */
    protected function findModel($id)
    {
        if (($model = Kantin::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Halaman atau kantin yang dicari tidak ditemukan.');
    }
}

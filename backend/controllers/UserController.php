<?php

namespace backend\controllers;

use Yii;
use common\components\SecurityHelper;
use common\models\User;
use backend\models\UserSearch;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

/**
 * UserController implements the CRUD actions for User model.
 */
class UserController extends Controller
{
    /**
     * @inheritDoc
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
                            return ($user instanceof User) && $user->isSuperAdmin();
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'generate-santri' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $searchModel = new UserSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    public function actionCreate()
    {
        $model = new User();
        $model->scenario = User::SCENARIO_CREATE;

        if ($model->load(Yii::$app->request->post())) {
            // MED-09: Enforce SaaS tenant max_users quota before creating a new user
            $tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
            if ($tenantManager && !$tenantManager->canAddUser()) {
                $activeTenant = $tenantManager->getActiveTenant();
                $maxUsers = ($activeTenant && $activeTenant->plan) ? (int)$activeTenant->plan->max_users : 0;
                $limitText = $maxUsers > 0 ? " ({$maxUsers} akun aktif)" : '';
                Yii::$app->session->setFlash('error', "🛑 Kuota pengguna pada paket langganan Anda telah mencapai batas maksimal{$limitText}. Silakan tingkatkan paket langganan untuk menambah akun baru.");
                return $this->redirect(['index']);
            }

            // Validasi peran terhadap paket langganan tenant
            if ($tenantManager) {
                $planCategory = $tenantManager->getPlanCategory();
                $role = strtolower(trim((string)$model->role));
                if ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN) {
                    if (in_array($role, ['admin_1', 'admin_2', 'bendahara_1', 'bendahara_2'], true)) {
                        $model->addError('role', 'Role unit sekolah formal tidak diizinkan pada paket langganan Khusus Pesantren.');
                        return $this->render('create', ['model' => $model]);
                    }
                } elseif ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH) {
                    if (in_array($role, ['admin_3', 'bendahara_3', 'dapur', 'petugas_asrama', 'piket_asrama', 'pengasuh', 'keamanan'], true)) {
                        $model->addError('role', 'Role unit pesantren/asrama tidak diizinkan pada paket langganan Khusus Sekolah.');
                        return $this->render('create', ['model' => $model]);
                    }
                }
            }

            $model->status = User::STATUS_ACTIVE;

            // Validasi dulu sebelum hashing password (BUG-20)
            if ($model->validate()) {
                $model->setPassword($model->new_password);
                $model->generateAuthKey();
                if ($model->save(false)) {
                    Yii::$app->session->setFlash('success', 'Akun Pengguna berhasil dibuat!');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldStatus = (int)$model->status;
        $wasSuperAdmin = $model->isSuperAdmin();
        $model->scenario = User::SCENARIO_ADMIN_UPDATE;

        if ($model->load(Yii::$app->request->post())) {
            $newRoleLower = strtolower(trim((string)$model->role));
            $willBeSuperAdmin = in_array($newRoleLower, ['1', 'admin', 'superadmin'], true);
            $willBeActive = ((int)$model->status === User::STATUS_ACTIVE);

            // Cegah SuperAdmin menurunkan hak akses atau menonaktifkan akun sendiri
            if ((int)$model->id === (int)Yii::$app->user->id) {
                if (!$willBeSuperAdmin) {
                    $model->addError('role', 'Anda tidak dapat menurunkan hak akses Super Administrator akun Anda sendiri.');
                    return $this->render('update', ['model' => $model]);
                }
                if (!$willBeActive) {
                    $model->addError('status', 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang aktif digunakan.');
                    return $this->render('update', ['model' => $model]);
                }
            }

            // Cegah menurunkan atau menonaktifkan SuperAdmin aktif terakhir di sistem
            if ($wasSuperAdmin && $oldStatus === User::STATUS_ACTIVE && (!$willBeSuperAdmin || !$willBeActive)) {
                $otherActiveSuperAdmins = (int)User::find()
                    ->where(['status' => User::STATUS_ACTIVE])
                    ->andWhere(['in', 'LOWER(TRIM(role))', ['1', 'admin', 'superadmin']])
                    ->andWhere(['!=', 'id', $model->id])
                    ->count();
                if ($otherActiveSuperAdmins < 1) {
                    $errAttr = !$willBeSuperAdmin ? 'role' : 'status';
                    $model->addError($errAttr, 'Tidak dapat menurunkan hak akses atau menonaktifkan Super Administrator aktif terakhir di sistem.');
                    return $this->render('update', ['model' => $model]);
                }
            }

            $tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
            // MED-09: Block reactivating an inactive/deleted user if active user quota is already full
            if ($oldStatus !== User::STATUS_ACTIVE && (int)$model->status === User::STATUS_ACTIVE && $tenantManager && !$tenantManager->canAddUser()) {
                $model->addError('status', 'Kuota pengguna aktif pada paket langganan Anda telah mencapai batas maksimal. Tidak dapat mengaktifkan akun tambahan.');
                return $this->render('update', ['model' => $model]);
            }

            // Validasi peran terhadap paket langganan tenant
            if ($tenantManager) {
                $planCategory = $tenantManager->getPlanCategory();
                $role = strtolower(trim((string)$model->role));
                if ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN) {
                    if (in_array($role, ['admin_1', 'admin_2', 'bendahara_1', 'bendahara_2'], true)) {
                        $model->addError('role', 'Role unit sekolah formal tidak diizinkan pada paket langganan Khusus Pesantren.');
                        return $this->render('update', ['model' => $model]);
                    }
                } elseif ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH) {
                    if (in_array($role, ['admin_3', 'bendahara_3', 'dapur', 'petugas_asrama', 'piket_asrama', 'pengasuh', 'keamanan'], true)) {
                        $model->addError('role', 'Role unit pesantren/asrama tidak diizinkan pada paket langganan Khusus Sekolah.');
                        return $this->render('update', ['model' => $model]);
                    }
                }
            }

            // Validasi dulu sebelum hashing password (BUG-20)
            if ($model->validate()) {
                if (!empty($model->new_password)) {
                    $model->setPassword($model->new_password);
                    $model->generateAuthKey();
                }

                if ($model->save(false)) {
                    Yii::$app->session->setFlash('success', 'Akun Pengguna berhasil diperbarui!');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id)
    {
        if ((int)$id === (int)Yii::$app->user->id) {
            Yii::$app->session->setFlash('error', '❌ Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif digunakan.');
            return $this->redirect(['index']);
        }
        try {
            $model = $this->findModel($id);
            if ($model->isSuperAdmin() && (int)$model->status === User::STATUS_ACTIVE) {
                $otherActiveSuperAdmins = (int)User::find()
                    ->where(['status' => User::STATUS_ACTIVE])
                    ->andWhere(['in', 'LOWER(TRIM(role))', ['1', 'admin', 'superadmin']])
                    ->andWhere(['!=', 'id', $model->id])
                    ->count();
                if ($otherActiveSuperAdmins < 1) {
                    Yii::$app->session->setFlash('error', '❌ Tidak dapat menghapus Super Administrator aktif terakhir di sistem.');
                    return $this->redirect(['index']);
                }
            }
            $username = Html::encode($model->username ?? 'User');
            $model->delete();
            Yii::$app->session->setFlash('success', "✅ Akun pengguna \"{$username}\" berhasil dihapus.");
        } catch (\yii\db\IntegrityException $e) {
            Yii::$app->session->setFlash('error', "❌ User tidak dapat dihapus karena masih terikat dengan data aktivitas di sistem.");
        } catch (\Throwable $e) {
            Yii::error('Gagal menghapus akun user #' . $id . ': ' . $e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus akun pengguna. Silakan coba lagi atau periksa log sistem.");
        }

        return $this->redirect(['index']);
    }

    protected function findModel($id)
    {
        if (($model = User::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
    // =========================================================================
    // 🚀 FITUR GENERATE AKUN WALI / SANTRI MASSAL
    // =========================================================================
    public function actionGenerateSantri()
    {
        // MED-09: Enforce SaaS tenant max_users quota before bulk user generation
        $tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
        $remainingQuota = null;
        if ($tenantManager) {
            if (!$tenantManager->canAddUser()) {
                Yii::$app->session->setFlash('error', '🛑 Kuota akun pengguna pada paket langganan Anda sudah penuh. Tidak dapat men-generate akun Wali Santri baru.');
                return $this->redirect(['index']);
            }
            $activeTenant = $tenantManager->getActiveTenant();
            if ($activeTenant && $activeTenant->plan) {
                $currentActiveUsers = (int)Yii::$app->db->createCommand(
                    'SELECT COUNT(*) FROM "user" WHERE status = :st',
                    [':st' => User::STATUS_ACTIVE]
                )->queryScalar();
                $remainingQuota = max(0, (int)$activeTenant->plan->max_users - $currentActiveUsers);
            }
        }

        // 1. Cari santri aktif yang NIS-nya belum terdaftar di tabel User (PostgreSQL-safe quoted table)
        $santriBelumPunyaAkun = \common\models\Santri::find()
            ->alias('s')
            ->leftJoin('{{%user}} u', 'u.username = s.nis')
            ->where(['s.status_aktif' => 1])
            ->andWhere(['u.id' => null])
            ->all();

        if (empty($santriBelumPunyaAkun)) {
            Yii::$app->session->setFlash('warning', '👍 Semua santri aktif saat ini sudah memiliki akun.');
            return $this->redirect(['index']);
        }

        $jumlahSukses = 0;
        $stoppedByQuota = false;
        $generatedAccounts = [];
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $maxIdx = strlen($alphabet) - 1;

        // 2. Looping dan buatkan akun dengan password acak 10 karakter unik per santri (SEC-36)
        foreach ($santriBelumPunyaAkun as $santri) {
            if (($remainingQuota !== null && $jumlahSukses >= $remainingQuota) || ($tenantManager && !$tenantManager->canAddUser())) {
                $stoppedByQuota = true;
                break;
            }

            $nis = trim((string)$santri->nis);
            if ($nis === '') {
                continue;
            }

            $plainPassword = '';
            for ($i = 0; $i < 10; $i++) {
                $plainPassword .= $alphabet[random_int(0, $maxIdx)];
            }

            $user = new User();
            $user->scenario = User::SCENARIO_CREATE;
            $user->username = $nis;
            $user->email = strtolower(preg_replace('/[^a-zA-Z0-9._\-]/', '', $nis)) . '@santri.pesantren.local';
            $user->new_password = $plainPassword;
            $user->role = 'walisantri';
            $user->unit_id = $santri->unit_id;
            $user->status = User::STATUS_ACTIVE;

            if ($user->validate()) {
                $user->setPassword($plainPassword);
                $user->generateAuthKey();
                if ($user->save(false)) {
                    $jumlahSukses++;
                    $generatedAccounts[] = [
                        'username' => $nis,
                        'nama_lengkap' => (string)($santri->nama_lengkap ?? ''),
                        'temp_password' => $plainPassword,
                    ];
                    if ($santri->hasAttribute('user_id')) {
                        $santri->user_id = $user->id;
                        $santri->save(false, ['user_id']);
                    }
                }
            }
        }

        $credentialSummaryHtml = '';
        if (!empty($generatedAccounts)) {
            Yii::$app->session->set('__generated_santri_accounts', $generatedAccounts);
            $downloadUrl = \yii\helpers\Url::to(['download-generated-santri']);
            $previewRows = array_slice($generatedAccounts, 0, 20);
            $rowsHtml = '';
            foreach ($previewRows as $acc) {
                $rowsHtml .= '<tr>'
                    . '<td><code>' . Html::encode($acc['username']) . '</code></td>'
                    . '<td>' . Html::encode($acc['nama_lengkap']) . '</td>'
                    . '<td><code>' . Html::encode($acc['temp_password']) . '</code></td>'
                    . '</tr>';
            }
            $moreNote = count($generatedAccounts) > 20
                ? '<div class="small mt-1">...dan ' . (count($generatedAccounts) - 20) . ' akun lainnya (unduh CSV untuk daftar lengkap).</div>'
                : '';
            $credentialSummaryHtml = '<div class="mt-2">'
                . '<div class="mb-2"><strong>Kredensial Sementara (Hanya Ditampilkan Sekali):</strong> '
                . '<a href="' . Html::encode($downloadUrl) . '" class="btn btn-sm btn-dark ml-2"><i class="fas fa-download mr-1"></i> Unduh CSV Kredensial (Sekali Pakai)</a></div>'
                . '<div class="table-responsive"><table class="table table-sm table-bordered bg-white text-dark mb-0">'
                . '<thead><tr><th>Username (NIS)</th><th>Nama Santri</th><th>Password Sementara</th></tr></thead>'
                . '<tbody>' . $rowsHtml . '</tbody></table></div>'
                . $moreNote
                . '</div>';
        }

        if ($stoppedByQuota) {
            Yii::$app->session->setFlash('warning', "⚠️ Berhasil men-generate {$jumlahSukses} akun Wali Santri baru, lalu dihentikan otomatis karena kuota akun pengguna paket langganan Anda telah mencapai batas maksimal." . $credentialSummaryHtml);
        } else {
            Yii::$app->session->setFlash('success', "✅ Berhasil men-generate {$jumlahSukses} akun Wali Santri baru dengan password acak unik 10 karakter per santri. Segera simpan atau unduh kredensial di bawah sebelum menutup halaman ini." . $credentialSummaryHtml);
        }
        return $this->redirect(['index']);
    }

    /**
     * Unduh satu kali (one-time) daftar kredensial sementara hasil generate akun wali santri massal.
     */
    public function actionDownloadGeneratedSantri()
    {
        $accounts = Yii::$app->session->remove('__generated_santri_accounts');
        if (empty($accounts) || !is_array($accounts)) {
            Yii::$app->session->setFlash('warning', 'Daftar kredensial sementara sudah diunduh atau kedaluwarsa.');
            return $this->redirect(['index']);
        }

        $filename = 'kredensial_walisantri_' . date('Ymd_His') . '.csv';
        Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;
        Yii::$app->response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        Yii::$app->response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
        Yii::$app->response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate');

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['Username (NIS)', 'Nama Santri', 'Password Sementara']);
        foreach ($accounts as $row) {
            $sanitize = static function ($val): string {
                $s = (string)$val;
                if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'" . $s;
                }
                return $s;
            };
            fputcsv($fh, [
                $sanitize($row['username'] ?? ''),
                $sanitize($row['nama_lengkap'] ?? ''),
                $sanitize($row['temp_password'] ?? ''),
            ]);
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }
}
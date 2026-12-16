<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\VerbFilter;
use backend\models\SaasLoginForm;
use common\models\saas\SaasAuditLog;

/**
 * SaasAuthController - Autentikasi Mandiri Khusus Pengelola Platform Cendekia SaaS
 * Sama sekali tidak menggunakan atau mempengaruhi sesi login SIAKAD Darul Hikmah / Tenant.
 */
class SaasAuthController extends Controller
{
    public $layout = 'saas-auth';

    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Halaman Login Super Admin SaaS
     */
    public function actionLogin()
    {
        if (!Yii::$app->saasAdmin->isGuest) {
            return $this->redirect(['/saas/index']);
        }

        $model = new SaasLoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            $saasAdmin = Yii::$app->saasAdmin->identity;
            Yii::$app->session->set('_post_login_splash', [
                'username' => $saasAdmin ? $saasAdmin->username : 'Super Admin',
                'role_label' => 'Super Admin Platform',
                'brand_title' => 'Cendekia Multi-Tenant SaaS Platform',
                'logo_url' => null,
            ]);
            Yii::$app->session->setFlash('success', 'Selamat datang di Cendekia SaaS Platform Control Panel.');
            return $this->redirect(['/saas/index']);
        }

        $model->password = '';
        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /**
     * Logout Super Admin SaaS
     */
    public function actionLogout()
    {
        $admin = Yii::$app->saasAdmin->identity;
        if ($admin) {
            SaasAuditLog::log('SAAS_ADMIN_LOGOUT', "Super Admin '{$admin->username}' logout dari panel SaaS.", null, null, $admin->id);
        }
        Yii::$app->saasAdmin->logout();

        Yii::$app->session->setFlash('info', 'Anda telah keluar dari Cendekia SaaS Control Panel.');
        return $this->redirect(['/saas-auth/login']);
    }
}

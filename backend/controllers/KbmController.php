<?php
namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

/**
 * Legacy KBM controller — dialihkan ke Portal Guru Terpadu (`sesi-absensi/portal-guru`).
 */
class KbmController extends Controller
{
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
                            if (!$user) return false;
                            return $user->isSuperAdmin() || $user->isPengasuh() || $user->isUnitAdmin() || $user->isGuru();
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

    public function actionIndex()
    {
        Yii::$app->session->setFlash('info', 'Halaman KBM lama telah dipindahkan ke Portal Guru Terpadu.');
        return $this->redirect(['sesi-absensi/portal-guru']);
    }

    public function actionKelas($id = null)
    {
        Yii::$app->session->setFlash('info', 'Absensi KBM kini dikelola melalui Portal Guru Terpadu.');
        return $this->redirect(['sesi-absensi/portal-guru']);
    }
}
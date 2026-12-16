<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\TooManyRequestsHttpException;
use yii\filters\AccessControl;
use common\components\WilayahHelper;
use common\components\SecurityHelper;

/**
 * WilayahController melayani AJAX cascading dropdown wilayah Indonesia
 */
class WilayahController extends Controller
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
                    ],
                ],
            ],
        ];
    }

    /**
     * Set format response ke JSON & Rate Limiting
     */
    public function beforeAction($action)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!parent::beforeAction($action)) {
            return false;
        }
        $userId = Yii::$app->user->id ?? (Yii::$app->request->userIP ?: 'guest');
        if (!SecurityHelper::checkRateLimit("wilayah_be:{$userId}", 120, 60)) {
            throw new TooManyRequestsHttpException('Terlalu banyak permintaan data wilayah. Silakan coba sesaat lagi.');
        }
        return true;
    }

    /**
     * Ambil daftar provinsi di Indonesia
     */
    public function actionProvinces()
    {
        return WilayahHelper::getProvinces();
    }

    /**
     * Ambil daftar kabupaten/kota berdasarkan province_id
     */
    public function actionRegencies($province_id)
    {
        $province_id = trim((string)$province_id);
        if (!ctype_digit($province_id) || strlen($province_id) > 10) {
            return [];
        }
        return WilayahHelper::getRegencies($province_id);
    }

    /**
     * Ambil daftar kecamatan berdasarkan regency_id
     */
    public function actionDistricts($regency_id)
    {
        $regency_id = trim((string)$regency_id);
        if (!ctype_digit($regency_id) || strlen($regency_id) > 10) {
            return [];
        }
        return WilayahHelper::getDistricts($regency_id);
    }

    /**
     * Ambil daftar desa/kelurahan berdasarkan district_id
     */
    public function actionVillages($district_id)
    {
        $district_id = trim((string)$district_id);
        if (!ctype_digit($district_id) || strlen($district_id) > 15) {
            return [];
        }
        return WilayahHelper::getVillages($district_id);
    }
}

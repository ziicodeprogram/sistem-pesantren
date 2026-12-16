<?php

namespace backend\controllers;

use Yii;
use common\models\TingkatanQuran;
use common\models\User;
use yii\data\ActiveDataProvider;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\helpers\Html;

/**
 * TingkatanQuranController mengelola data master jenjang mengaji Al-Qur'an santri
 */
class TingkatanQuranController extends Controller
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
                            if (Yii::$app->has('tenantManager') && !Yii::$app->tenantManager->allowsPesantrenFeatures()) {
                                return false; // Modul Al-Qur'an hanya untuk Pesantren dan Yayasan
                            }
                            $user = Yii::$app->user->identity;
                            if (!$user) return false;

                            $pesantrenUnitId = User::resolvePesantrenUnitId();
                            return $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || in_array($user->getRoleLower(), ['admin_pondok', 'admin_madin'], true)
                                || ($user->isUnitAdmin() && (int)$user->getMappedUnitId() === $pesantrenUnitId);
                        }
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

    public function beforeAction($action)
    {
        TingkatanQuran::ensureSchema();
        return parent::beforeAction($action);
    }

    /**
     * Daftar Tingkatan Al-Qur'an
     */
    public function actionIndex()
    {
        $dataProvider = new ActiveDataProvider([
            'query' => TingkatanQuran::find()->orderBy(['urutan' => SORT_ASC, 'id' => SORT_ASC]),
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Tambah Tingkatan Al-Qur'an Baru
     */
    public function actionCreate()
    {
        $model = new TingkatanQuran();
        $model->status_aktif = TingkatanQuran::STATUS_AKTIF;
        $maxUrutan = (int)TingkatanQuran::find()->max('urutan');
        $model->urutan = $maxUrutan + 1;

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                Yii::$app->session->setFlash('success', "Alhamdulillah! Tingkatan Al-Qur'an <b>" . Html::encode($model->nama_tingkatan) . "</b> berhasil ditambahkan.");
                return $this->redirect(['index']);
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Update Tingkatan Al-Qur'an (otomatis sinkronisasi nama tingkatan di data santri)
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldName = (string)$model->nama_tingkatan;

        if ($this->request->isPost && $model->load($this->request->post())) {
            $tx = Yii::$app->db->beginTransaction();
            try {
                if ($model->save()) {
                    $syncedCount = 0;
                    $newName = (string)$model->nama_tingkatan;
                    if ($oldName !== '' && $newName !== '' && $oldName !== $newName) {
                        $syncedCount = \common\models\Santri::updateAll(
                            ['tingkatan_quran' => $newName],
                            ['tingkatan_quran' => $oldName]
                        );
                    }
                    $tx->commit();

                    $msg = "Tingkatan Al-Qur'an <b>" . Html::encode($model->nama_tingkatan) . "</b> berhasil diperbarui.";
                    if ($syncedCount > 0) {
                        $msg .= " <b>{$syncedCount}</b> data santri ikut disinkronkan secara otomatis.";
                    }
                    Yii::$app->session->setFlash('success', $msg);
                    return $this->redirect(['index']);
                }
                $tx->rollBack();
            } catch (\Throwable $e) {
                $tx->rollBack();
                Yii::$app->session->setFlash('error', 'Gagal memperbarui tingkatan: ' . Html::encode($e->getMessage()));
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Hapus Tingkatan Al-Qur'an (dicegah jika masih dipakai santri agar relasi tidak putus)
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $nama = Html::encode($model->nama_tingkatan);

        $usedCount = (int)\common\models\Santri::find()
            ->where(['tingkatan_quran' => $model->nama_tingkatan])
            ->count();

        if ($usedCount > 0) {
            Yii::$app->session->setFlash(
                'warning',
                "Tingkatan <b>{$nama}</b> tidak dapat dihapus karena masih digunakan oleh <b>{$usedCount} santri</b>. Ubah tingkatan santri terlebih dahulu atau ubah status jenjang ini menjadi <b>Nonaktif</b>."
            );
            return $this->redirect(['index']);
        }

        $model->delete();

        Yii::$app->session->setFlash('success', "Tingkatan Al-Qur'an <b>{$nama}</b> telah dihapus.");
        return $this->redirect(['index']);
    }

    protected function findModel($id)
    {
        if (($model = TingkatanQuran::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Tingkatan Al-Qur\'an tidak ditemukan.');
    }
}

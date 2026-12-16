<?php

namespace backend\controllers;

use Yii;
use common\models\Guru;
use common\models\Santri;
use common\models\TahfidzSetoran;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * TahfidzController mengelola pencatatan setoran hafalan Al-Qur'an (Ziyadah, Deresan, Murojaah).
 */
class TahfidzController extends Controller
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
                        'actions' => ['index', 'create', 'update', 'delete'],
                        'roles' => ['@'],
                        'matchCallback' => function () {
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
                                || $user->isGuru()
                                || in_array($role, ['admin', 'superadmin', '1', 'admin_madin', 'admin_pondok', 'guru'], true)
                                || strpos($role, 'admin_') === 0
                            );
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

    /**
     * Daftar riwayat setoran Tahfidz dengan filter Santri (Nama/NIS), Jenis, Tanggal, dan Predikat.
     */
    public function actionIndex()
    {
        date_default_timezone_set('Asia/Jakarta');
        $req = Yii::$app->request;
        $q = trim((string)$req->get('q', ''));
        $jenis = trim((string)$req->get('jenis', ''));
        $tanggal = trim((string)$req->get('tanggal', ''));
        $predikat = trim((string)$req->get('predikat', ''));

        $query = TahfidzSetoran::find()
            ->alias('t')
            ->joinWith(['santri s', 'ustadz u']);

        if ($q !== '') {
            $query->andWhere([
                'or',
                ['ilike', 's.nama_lengkap', $q],
                ['ilike', 's.nis', $q],
                ['ilike', 't.surah', $q],
            ]);
        }

        if ($jenis !== '' && array_key_exists($jenis, TahfidzSetoran::getJenisOptions())) {
            $query->andWhere(['t.jenis' => $jenis]);
        }

        if ($tanggal !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $query->andWhere(['t.tanggal' => $tanggal]);
        }

        if ($predikat !== '' && array_key_exists($predikat, TahfidzSetoran::getPredikatOptions())) {
            $query->andWhere(['t.predikat' => $predikat]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
            'sort' => [
                'defaultOrder' => ['tanggal' => SORT_DESC, 'id' => SORT_DESC],
            ],
        ]);

        $today = date('Y-m-d');
        $stats = [
            'hari_ini' => (int)TahfidzSetoran::find()->where(['tanggal' => $today])->count(),
            'ziyadah' => (int)TahfidzSetoran::find()->where(['tanggal' => $today, 'jenis' => TahfidzSetoran::JENIS_ZIYADAH])->count(),
            'deresan' => (int)TahfidzSetoran::find()->where(['tanggal' => $today, 'jenis' => TahfidzSetoran::JENIS_DERESAN])->count(),
            'murojaah' => (int)TahfidzSetoran::find()->where(['tanggal' => $today, 'jenis' => TahfidzSetoran::JENIS_MUROJAAH])->count(),
        ];

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'q' => $q,
            'jenis' => $jenis,
            'tanggal' => $tanggal,
            'predikat' => $predikat,
            'stats' => $stats,
        ]);
    }

    /**
     * Catat setoran Tahfidz baru.
     */
    public function actionCreate()
    {
        date_default_timezone_set('Asia/Jakarta');
        $model = new TahfidzSetoran();
        $model->tanggal = date('Y-m-d');
        $model->jenis = TahfidzSetoran::JENIS_ZIYADAH;
        $model->predikat = TahfidzSetoran::PREDIKAT_JAYYID;

        // Otomatis isi ustadz_id jika user login adalah Guru/Ustadz
        $user = Yii::$app->user->identity;
        if ($user && empty($model->ustadz_id)) {
            if (!empty($user->guru_id)) {
                $model->ustadz_id = (int)$user->guru_id;
            } else {
                $guru = Guru::find()->where(['or', ['user_id' => $user->id], ['nip' => $user->username]])->one();
                if ($guru) {
                    $model->ustadz_id = $guru->id;
                }
            }
        }

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Setoran tahfidz santri berhasil dicatat.');
            return $this->redirect(['index']);
        }

        return $this->render('create', [
            'model' => $model,
            'santriList' => $this->getSantriOptions(),
            'ustadzList' => $this->getUstadzOptions(),
        ]);
    }

    /**
     * Perbarui data setoran Tahfidz.
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Data setoran tahfidz berhasil diperbarui.');
            return $this->redirect(['index']);
        }

        return $this->render('update', [
            'model' => $model,
            'santriList' => $this->getSantriOptions(),
            'ustadzList' => $this->getUstadzOptions(),
        ]);
    }

    /**
     * Hapus data setoran Tahfidz (POST only).
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->delete();
        Yii::$app->session->setFlash('success', 'Data setoran tahfidz berhasil dihapus.');
        return $this->redirect(['index']);
    }

    /**
     * @param int $id
     * @return TahfidzSetoran
     * @throws NotFoundHttpException
     */
    protected function findModel($id): TahfidzSetoran
    {
        $model = TahfidzSetoran::findOne((int)$id);
        if ($model === null) {
            throw new NotFoundHttpException('Data setoran tahfidz tidak ditemukan.');
        }
        return $model;
    }

    /**
     * Daftar dropdown Santri aktif (NIS - Nama Lengkap).
     */
    protected function getSantriOptions(): array
    {
        $rows = Santri::find()
            ->select(['id', 'nis', 'nama_lengkap', 'komplek'])
            ->where(['status_aktif' => 1])
            ->orderBy(['nama_lengkap' => SORT_ASC])
            ->asArray()
            ->all();

        $options = [];
        foreach ($rows as $r) {
            $label = $r['nis'] . ' - ' . $r['nama_lengkap'];
            if (!empty($r['komplek'])) {
                $label .= ' (' . $r['komplek'] . ')';
            }
            $options[(int)$r['id']] = $label;
        }
        return $options;
    }

    /**
     * Daftar dropdown Ustadz / Pembimbing.
     */
    protected function getUstadzOptions(): array
    {
        $rows = Guru::find()
            ->select(['id', 'nama_lengkap'])
            ->orderBy(['nama_lengkap' => SORT_ASC])
            ->asArray()
            ->all();

        $options = [];
        foreach ($rows as $r) {
            $options[(int)$r['id']] = $r['nama_lengkap'];
        }
        return $options;
    }
}

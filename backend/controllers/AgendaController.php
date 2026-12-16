<?php

namespace backend\controllers;

use Yii;
use common\models\Agenda;
use common\models\UnitPendidikan;
use backend\models\AgendaSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\helpers\Html;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

class AgendaController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['index', 'view', 'json-agenda'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                    [
                        'actions' => ['create', 'update', 'delete'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!$user) return false;
                            return $user->isSuperAdmin() || $user->isPengasuh() || $user->isUnitAdmin();
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['delete' => ['POST']],
            ],
        ];
    }

    /**
     * Cek apakah user login merupakan Super Admin / Pengasuh
     */
    protected function isSuperAdmin()
    {
        $user = Yii::$app->user->identity;
        if (!$user) {
            return false;
        }
        return $user->isSuperAdmin() || $user->isPengasuh();
    }

    /**
     * Dapatkan ID unit pendidikan user (null jika Super Admin)
     */
    protected function getUserUnitId()
    {
        $user = Yii::$app->user->identity;
        if (!$user || $this->isSuperAdmin()) {
            return null;
        }

        if (method_exists($user, 'getMappedUnitId')) {
            $unitId = $user->getMappedUnitId();
            if (!empty($unitId)) {
                return (int)$unitId;
            }
        }

        if (!empty($user->unit_id)) {
            return (int)$user->unit_id;
        }

        return null;
    }

    public function actionIndex()
    {
        $searchModel = new AgendaSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $isSuperAdmin = $this->isSuperAdmin();
        $userUnitId = $this->getUserUnitId();
        $selectedUnitId = Yii::$app->request->get('unit_id');

        $agendaTerdekatQuery = Agenda::find()
            ->with(['unit'])
            ->where(['>=', 'tanggal_mulai', date('Y-m-d')])
            ->orderBy(['tanggal_mulai' => SORT_ASC])
            ->limit(8);

        if (!$isSuperAdmin) {
            // ANTI KEBOCORAN DATA: Non-superadmin hanya melihat unit miliknya sendiri dan agenda umum
            if ($userUnitId !== null && $userUnitId > 0) {
                $agendaTerdekatQuery->andWhere(['or', ['unit_id' => $userUnitId], ['unit_id' => null]]);
            } else {
                $agendaTerdekatQuery->andWhere(['unit_id' => null]);
            }
        } else {
            // Super Admin dapat melihat semua unit atau memfilter berdasarkan unit tertentu
            if ($selectedUnitId !== null && $selectedUnitId !== '') {
                if ($selectedUnitId === '0' || $selectedUnitId === 'global') {
                    $agendaTerdekatQuery->andWhere(['unit_id' => null]);
                } else {
                    $agendaTerdekatQuery->andWhere(['unit_id' => (int)$selectedUnitId]);
                }
            }
        }

        $agendaTerdekat = $agendaTerdekatQuery->all();

        // Daftar semua unit pendidikan untuk filter Super Admin
        $listUnit = UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all();
        $userUnitModel = ($userUnitId !== null) ? UnitPendidikan::findOne($userUnitId) : null;

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'agendaTerdekat' => $agendaTerdekat,
            'isSuperAdmin' => $isSuperAdmin,
            'userUnitId' => $userUnitId,
            'userUnitModel' => $userUnitModel,
            'listUnit' => $listUnit,
            'selectedUnitId' => $selectedUnitId,
        ]);
    }

    public function actionJsonAgenda()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $isSuperAdmin = $this->isSuperAdmin();
        $userUnitId = $this->getUserUnitId();
        $selectedUnitId = Yii::$app->request->get('unit_id');

        $query = Agenda::find()->with(['unit']);

        if (!$isSuperAdmin) {
            // 🔒 ANTI KEBOCORAN ROLE: Non-superadmin hanya melihat unit sendiri atau agenda umum (unit_id IS NULL)
            if ($userUnitId !== null && $userUnitId > 0) {
                $query->andWhere(['or', ['unit_id' => $userUnitId], ['unit_id' => null]]);
            } else {
                $query->andWhere(['unit_id' => null]);
            }
        } else {
            // 👑 Super Admin: Bebas lihat semua atau filter unit yang dipilih
            if ($selectedUnitId !== null && $selectedUnitId !== '') {
                if ($selectedUnitId === '0' || $selectedUnitId === 'global') {
                    $query->andWhere(['unit_id' => null]);
                } else {
                    $query->andWhere(['unit_id' => (int)$selectedUnitId]);
                }
            }
        }

        // Filter rentang tanggal FullCalendar (start / end GET params)
        $startRaw = trim((string)Yii::$app->request->get('start', ''));
        $endRaw = trim((string)Yii::$app->request->get('end', ''));
        $startDate = strlen($startRaw) >= 10 ? substr($startRaw, 0, 10) : '';
        $endDate = strlen($endRaw) >= 10 ? substr($endRaw, 0, 10) : '';
        if ($startDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $query->andWhere(['>=', 'tanggal_selesai', $startDate]);
        }
        if ($endDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $query->andWhere(['<=', 'tanggal_mulai', $endDate]);
        }

        $agendas = $query->all();

        $kategoriWarna = [
            'Libur' => '#dc3545', // Merah
            'Ujian' => '#ffc107', // Kuning
            'Kegiatan' => '#007bff', // Biru
            'Rapat' => '#28a745', // Hijau
            'Lainnya' => '#6c757d', // Abu-abu
        ];

        $events = [];
        foreach ($agendas as $agenda) {
            $tanggalSelesai = date('Y-m-d', strtotime($agenda->tanggal_selesai . ' +1 day'));
            $warnaAktif = !empty($agenda->warna) ? $agenda->warna : (isset($kategoriWarna[$agenda->kategori]) ? $kategoriWarna[$agenda->kategori] : '#007bff');

            // Label nama unit pada judul
            $prefixUnit = '';
            if ($isSuperAdmin) {
                $prefixUnit = $agenda->isGlobal() ? '[Umum] ' : '[' . ($agenda->unit ? $agenda->unit->nama_unit : 'Unit ' . $agenda->unit_id) . '] ';
            } elseif ($agenda->isGlobal()) {
                $prefixUnit = '[Umum] ';
            }

            $cleanTitle = $agenda->nama_kegiatan;
            if ($prefixUnit !== '' && stripos($cleanTitle, trim($prefixUnit)) === false) {
                $eventTitle = $prefixUnit . $cleanTitle;
            } else {
                $eventTitle = $cleanTitle;
            }

            $events[] = [
                'id' => $agenda->id,
                'title' => $eventTitle,
                'start' => $agenda->tanggal_mulai,
                'end' => $tanggalSelesai,
                'color' => $warnaAktif,
                'url' => \yii\helpers\Url::to(['view', 'id' => $agenda->id]),
                'extendedProps' => [
                    'kategori' => $agenda->kategori,
                    'unit_nama' => $agenda->getNamaUnit(),
                    'keterangan' => $agenda->keterangan,
                ],
            ];
        }
        return $events;
    }

    public function actionView($id)
    {
        $model = $this->findModel($id);
        $isSuperAdmin = $this->isSuperAdmin();
        $userUnitId = $this->getUserUnitId();

        // 🔒 Proteksi Hak Akses Melihat: Non-superadmin dilarang intip agenda milik unit lain
        if (!$isSuperAdmin && !$model->isGlobal() && (int)$model->unit_id !== (int)$userUnitId) {
            throw new ForbiddenHttpException('Anda tidak memiliki izin untuk melihat agenda kegiatan milik unit pendidikan lain.');
        }

        // Boleh edit HANYA jika Super Admin ATAU Admin Unit pemilik agenda (bukan guru/bendahara)
        $user = Yii::$app->user->identity;
        $isUnitAdmin = ($user && $user->isUnitAdmin());
        $canEdit = $isSuperAdmin || ($isUnitAdmin && $userUnitId > 0 && !$model->isGlobal() && (int)$model->unit_id === (int)$userUnitId);

        return $this->render('view', [
            'model' => $model,
            'isSuperAdmin' => $isSuperAdmin,
            'canEdit' => $canEdit,
        ]);
    }

    protected function setWarnaOtomatis($model)
    {
        $kategoriWarna = [
            'Libur' => '#dc3545', 'Ujian' => '#ffc107', 'Kegiatan' => '#007bff', 'Rapat' => '#28a745', 'Lainnya' => '#6c757d'
        ];
        $model->warna = isset($kategoriWarna[$model->kategori]) ? $kategoriWarna[$model->kategori] : '#007bff';
    }

    public function actionCreate()
    {
        $model = new Agenda();
        $isSuperAdmin = $this->isSuperAdmin();
        $userUnitId = $this->getUserUnitId();

        // Pra-isi unit_id untuk Admin Unit
        if (!$isSuperAdmin) {
            if (empty($userUnitId)) {
                throw new ForbiddenHttpException('Anda tidak memiliki otoritas unit untuk membuat agenda.');
            }
            $model->unit_id = $userUnitId;
        }

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                // 🔒 Kunci unit_id jika bukan Super Admin (Cegah manipulasi POST)
                if (!$isSuperAdmin) {
                    $model->unit_id = $userUnitId;
                }

                $this->setWarnaOtomatis($model);

                if ($model->save()) {
                    Yii::$app->session->setFlash('success', 'Agenda berhasil ditambahkan!');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            }
        } else {
            $model->loadDefaultValues();
            $tanggalPilih = Yii::$app->request->get('date');
            if ($tanggalPilih) {
                $model->tanggal_mulai = $tanggalPilih;
                $model->tanggal_selesai = $tanggalPilih;
            }
        }

        return $this->render('create', [
            'model' => $model,
            'isSuperAdmin' => $isSuperAdmin,
            'userUnitId' => $userUnitId,
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $isSuperAdmin = $this->isSuperAdmin();
        $userUnitId = $this->getUserUnitId();

        // 🔒 Validasi Otoritas Edit
        if (!$isSuperAdmin) {
            if (empty($model->unit_id) || $model->isGlobal()) {
                throw new ForbiddenHttpException('Agenda umum pesantren hanya dapat diedit oleh Super Admin.');
            }
            if (!$userUnitId || (int)$model->unit_id !== (int)$userUnitId) {
                throw new ForbiddenHttpException('Anda tidak memiliki izin untuk mengedit agenda kegiatan unit pendidikan lain.');
            }
        }

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                // 🔒 Kunci unit_id jika bukan Super Admin
                if (!$isSuperAdmin) {
                    $model->unit_id = $userUnitId;
                }

                $this->setWarnaOtomatis($model);

                if ($model->save()) {
                    Yii::$app->session->setFlash('success', 'Agenda berhasil diperbarui!');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            }
        }

        return $this->render('update', [
            'model' => $model,
            'isSuperAdmin' => $isSuperAdmin,
            'userUnitId' => $userUnitId,
        ]);
    }

    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $isSuperAdmin = $this->isSuperAdmin();
        $userUnitId = $this->getUserUnitId();

        // 🔒 Validasi Otoritas Hapus
        if (!$isSuperAdmin) {
            if (empty($model->unit_id) || $model->isGlobal()) {
                throw new ForbiddenHttpException('Agenda umum pesantren hanya dapat dihapus oleh Super Admin.');
            }
            if (!$userUnitId || (int)$model->unit_id !== (int)$userUnitId) {
                throw new ForbiddenHttpException('Anda tidak memiliki izin untuk menghapus agenda kegiatan unit pendidikan lain.');
            }
        }

        try {
            $judul = Html::encode($model->nama_kegiatan ?? 'Agenda');
            $model->delete();
            Yii::$app->session->setFlash('success', "✅ Agenda \"{$judul}\" berhasil dihapus.");
        } catch (\Exception $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus agenda karena kendala sistem.");
        }
        return $this->redirect(['index']);
    }

    protected function findModel($id)
    {
        if (($model = Agenda::findOne(['id' => $id])) !== null) {
            $isSuperAdmin = $this->isSuperAdmin();
            $userUnitId = $this->getUserUnitId();
            if (!$isSuperAdmin && !empty($model->unit_id) && (int)$model->unit_id !== (int)$userUnitId) {
                throw new ForbiddenHttpException('Anda tidak memiliki izin untuk mengakses agenda kegiatan milik unit pendidikan lain.');
            }
            return $model;
        }
        throw new NotFoundHttpException('Data agenda kegiatan tidak ditemukan.');
    }
}   
<?php

namespace backend\controllers;

use Yii;
use common\models\Pengampu;
use common\models\Guru;
use backend\models\PengampuSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

/**
 * PengampuController implements the CRUD actions for Pengampu model.
 */
class PengampuController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['view-sesi'],
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!$user) return false;
                            return $user->isSuperAdmin() || $user->isPengasuh() || $user->isUnitAdmin() || $user->isGuru();
                        },
                    ],
                    [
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
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $searchModel = new PengampuSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        $user = Yii::$app->user->identity;
        $userUnitId = $user ? $user->getMappedUnitId() : null;

        // =========================================================
        // PENCEGAT AKSI EXCEL JADWAL KOLEKTIF (URUT PER UNIT & HARI)
        // =========================================================
        if (Yii::$app->request->get('export') === 'excel') {
            $queryExport = Pengampu::find()->joinWith(['unit', 'kelas', 'mataPelajaran', 'guru']);

            // Aturan Isolasi Domain: Jika bukan superadmin/pengasuh, hanya boleh unduh unitnya sendiri
            if (!$user->isSuperAdmin() && !$user->isPengasuh() && $userUnitId !== null && $userUnitId > 0) {
                $queryExport->andWhere(['pengampu.unit_id' => $userUnitId]);
            }

            // ALGORITMA URUTAN: Urut ID Unit -> Urut Hari Tradisional -> Urut Jam Mulai
            $queryExport->orderBy([
                'pengampu.unit_id' => SORT_ASC,
                new \yii\db\Expression("CASE LOWER(pengampu.hari) 
                    WHEN 'senin' THEN 1 
                    WHEN 'selasa' THEN 2 
                    WHEN 'rabu' THEN 3 
                    WHEN 'kamis' THEN 4 
                    WHEN 'jumat' THEN 5 
                    WHEN 'jum''at' THEN 5 
                    WHEN 'sabtu' THEN 6 
                    WHEN 'ahad' THEN 7 
                    WHEN 'minggu' THEN 7 
                    WHEN 'malam senin' THEN 8 
                    WHEN 'malam selasa' THEN 9 
                    WHEN 'malam rabu' THEN 10 
                    WHEN 'malam kamis' THEN 11 
                    WHEN 'malam sabtu' THEN 12 
                    WHEN 'malam ahad' THEN 13 
                    ELSE 99 END ASC"),
                'pengampu.waktu_mulai' => SORT_ASC
            ]);

            $models = $queryExport->all();

            $filename = 'Master_Jadwal_Pelajaran_Terpadu_' . date('Ymd_His') . '.xls';
            header("Content-Type: application/vnd.ms-excel");
            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Cache-Control: max-age=0");

            return $this->renderPartial('export_excel', [
                'models' => $models,
            ]);
        }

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

    /**
     * Validasi FK (guru_id, kelas_id, mata_pelajaran_id, tahun_akademik_id) untuk admin unit.
     */
    protected function validateUnitScopedReferences(Pengampu $model, int $unitId): bool
    {
        $valid = true;

        if (!empty($model->guru_id)) {
            $guru = Guru::findOne((int)$model->guru_id);
            $guruAllowed = $guru && (
                $guru->unit_id === null
                || (int)$guru->unit_id === $unitId
                || \common\models\GuruUnit::find()->where(['guru_id' => $guru->id, 'unit_id' => $unitId])->exists()
            );
            if (!$guruAllowed) {
                $model->addError('guru_id', 'Guru pengampu yang dipilih bukan berasal dari unit pendidikan Anda.');
                $valid = false;
            }
        }

        if (!empty($model->kelas_id)) {
            $kelas = \common\models\Kelas::findOne((int)$model->kelas_id);
            if (!$kelas || (int)$kelas->unit_id !== $unitId) {
                $model->addError('kelas_id', 'Kelas yang dipilih bukan milik unit pendidikan Anda.');
                $valid = false;
            }
        }

        if (!empty($model->mata_pelajaran_id)) {
            $mapel = \common\models\MataPelajaran::findOne((int)$model->mata_pelajaran_id);
            if (!$mapel || ($mapel->unit_id !== null && (int)$mapel->unit_id !== $unitId)) {
                $model->addError('mata_pelajaran_id', 'Mata pelajaran yang dipilih bukan milik unit pendidikan Anda.');
                $valid = false;
            }
        }

        if (!empty($model->tahun_akademik_id)) {
            $ta = \common\models\TahunAkademik::findOne((int)$model->tahun_akademik_id);
            if (!$ta || ($ta->unit_id !== null && (int)$ta->unit_id !== $unitId)) {
                $model->addError('tahun_akademik_id', 'Tahun akademik yang dipilih bukan milik unit pendidikan Anda.');
                $valid = false;
            }
        }

        return $valid;
    }

    /**
     * Validasi bentrok jadwal (overlap jam pada hari & tahun akademik yang sama) untuk guru maupun kelas.
     */
    protected function validateScheduleConflict(Pengampu $model): bool
    {
        $hari = trim((string)$model->hari);
        $mulai = trim((string)$model->waktu_mulai);
        $selesai = trim((string)$model->waktu_selesai);

        if ($hari === '' || $mulai === '' || $selesai === '') {
            return true;
        }

        $tMulai = strtotime('1970-01-01 ' . $mulai);
        $tSelesai = strtotime('1970-01-01 ' . $selesai);
        if ($tMulai !== false && $tSelesai !== false && $tSelesai <= $tMulai) {
            $model->addError('waktu_selesai', 'Jam selesai harus lebih besar daripada jam mulai.');
            return false;
        }

        $baseQuery = Pengampu::find()
            ->where(['tahun_akademik_id' => (int)$model->tahun_akademik_id])
            ->andWhere(['LOWER(TRIM(hari))' => strtolower($hari)])
            ->andWhere(['<', 'waktu_mulai', $selesai])
            ->andWhere(['>', 'waktu_selesai', $mulai]);

        if (!empty($model->semester)) {
            $semLower = strtolower(trim((string)$model->semester));
            $baseQuery->andWhere([
                'or',
                ['semester' => null],
                ['semester' => ''],
                ['LOWER(TRIM(semester))' => $semLower],
            ]);
        }
        if (!$model->isNewRecord && !empty($model->id)) {
            $baseQuery->andWhere(['!=', 'id', (int)$model->id]);
        }

        $valid = true;

        if (!empty($model->guru_id)) {
            $guruBentrok = (clone $baseQuery)->andWhere(['guru_id' => (int)$model->guru_id])->one();
            if ($guruBentrok) {
                $kelasBentrok = $guruBentrok->kelas ? $guruBentrok->kelas->nama_kelas : ('Kelas #' . $guruBentrok->kelas_id);
                $model->addError(
                    'waktu_mulai',
                    "Bentrok jadwal guru: Guru sudah dijadwalkan mengajar di {$kelasBentrok} pada hari {$guruBentrok->hari} ({$guruBentrok->waktu_mulai} - {$guruBentrok->waktu_selesai})."
                );
                $valid = false;
            }
        }

        if (!empty($model->kelas_id)) {
            $kelasBentrokObj = (clone $baseQuery)->andWhere(['kelas_id' => (int)$model->kelas_id])->one();
            if ($kelasBentrokObj) {
                $mapelBentrok = $kelasBentrokObj->mataPelajaran ? $kelasBentrokObj->mataPelajaran->nama_mapel : ('Mapel #' . $kelasBentrokObj->mata_pelajaran_id);
                $model->addError(
                    'kelas_id',
                    "Bentrok jadwal kelas: Kelas sudah memiliki jadwal {$mapelBentrok} pada hari {$kelasBentrokObj->hari} ({$kelasBentrokObj->waktu_mulai} - {$kelasBentrokObj->waktu_selesai})."
                );
                $valid = false;
            }
        }

        return $valid;
    }

    public function actionCreate()
    {
        $model = new Pengampu();

        if ($model->load(Yii::$app->request->post())) {
            $user = Yii::$app->user->identity;
            $unitId = $user ? $user->getMappedUnitId() : null;
            $fkValid = true;

            if ($user && !$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0) {
                $model->unit_id = $unitId;
                $fkValid = $this->validateUnitScopedReferences($model, (int)$unitId);
            }

            $scheduleValid = $this->validateScheduleConflict($model);

            if ($fkValid && $scheduleValid && $model->save()) {
                $mapel = \common\models\MataPelajaran::findOne($model->mata_pelajaran_id);
                $kelas = \common\models\Kelas::findOne($model->kelas_id);

                $namaMapel = $mapel ? $mapel->nama_mapel : 'Mapel Unknown';
                $namaKelas = $kelas ? $kelas->nama_kelas : 'Kelas Unknown';

                $sesi = new \common\models\SesiAbsensi();
                $sesi->unit_id = $model->unit_id;
                $sesi->nama_sesi = "KBM: " . $namaMapel . " (" . $namaKelas . ")";
                $sesi->kategori = 'Akademik';
                $sesi->pengampu_id = $model->id;
                $sesi->tanggal = null;
                $sesi->hari_rutinan = $model->hari;
                $sesi->waktu_mulai = $model->waktu_mulai;
                $sesi->waktu_selesai = $model->waktu_selesai;
                $sesi->status_aktif = 1;
                $sesi->save(false);

                Yii::$app->session->setFlash('success', 'Jadwal berhasil ditambahkan & Sesi Absensi Autopilot OTOMATIS dibuat!');
                return $this->redirect(['view', 'id' => $model->id]);
            } else {
                Yii::$app->session->setFlash('error', 'Gagal menyimpan jadwal. Periksa kembali inputan atau bentrok jadwal Anda.');
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post())) {
            $user = Yii::$app->user->identity;
            $unitId = $user ? $user->getMappedUnitId() : null;
            $fkValid = true;

            if ($user && !$user->isSuperAdmin() && !$user->isPengasuh() && $unitId > 0) {
                $model->unit_id = $unitId;
                $fkValid = $this->validateUnitScopedReferences($model, (int)$unitId);
            }

            $scheduleValid = $this->validateScheduleConflict($model);

            if ($fkValid && $scheduleValid && $model->save()) {
                // Sinkronkan perubahan jadwal, kelas & mapel ke seluruh SesiAbsensi terkait
                $mapel = \common\models\MataPelajaran::findOne($model->mata_pelajaran_id);
                $kelas = \common\models\Kelas::findOne($model->kelas_id);
                $namaMapel = $mapel ? $mapel->nama_mapel : 'Mapel Unknown';
                $namaKelas = $kelas ? $kelas->nama_kelas : 'Kelas Unknown';

                \common\models\SesiAbsensi::updateAll([
                    'unit_id' => $model->unit_id,
                    'nama_sesi' => 'KBM: ' . $namaMapel . ' (' . $namaKelas . ')',
                    'hari_rutinan' => $model->hari,
                    'waktu_mulai' => $model->waktu_mulai,
                    'waktu_selesai' => $model->waktu_selesai,
                ], ['pengampu_id' => $model->id]);

                Yii::$app->session->setFlash('success', 'Jadwal pengampu & sesi absensi terkait berhasil diperbarui!');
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
            $model->delete();
            Yii::$app->session->setFlash('success', "✅ Jadwal pengampu mata pelajaran berhasil dihapus.");
        } catch (ForbiddenHttpException $e) {
            throw $e;
        } catch (\yii\db\IntegrityException $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Data pengampu tidak dapat dihapus karena sudah memiliki sesi absensi atau rekap nilai santri.");
        } catch (\Exception $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', "❌ Gagal menghapus pengampu karena kendala sistem.");
        }

        return $this->redirect(['index']);
    }

    protected function findModel($id)
    {
        if (($model = Pengampu::findOne(['id' => $id])) !== null) {
            $user = Yii::$app->user->identity;
            if (!$user) {
                throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk melihat data pengampu ini.');
            }

            if (!$user->isSuperAdmin() && !$user->isPengasuh()) {
                if ($user->isGuru()) {
                    $myGuru = Guru::find()->where(['or', ['user_id' => $user->id], ['id' => (int)$user->guru_id]])->one();
                    if (!$myGuru || (int)$model->guru_id !== (int)$myGuru->id) {
                        throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk melihat data pengampu guru lain.');
                    }
                } elseif ($user->isUnitAdmin() && ($userUnitId = $user->getMappedUnitId()) !== null && $userUnitId > 0) {
                    if ((int)$model->unit_id !== (int)$userUnitId) {
                        throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk melihat data pengampu milik unit lain.');
                    }
                } else {
                    throw new ForbiddenHttpException('Anda tidak memiliki hak akses untuk melihat data pengampu ini.');
                }
            }

            return $model;
        }

        throw new NotFoundHttpException('Halaman yang diminta tidak ditemukan.');
    }

    // ===================================================================
    // FUNGSI UNTUK GURU MELIHAT REKAP ABSENSI PER SESI KBM
    // ===================================================================
    public function actionViewSesi($id)
    {
        $model = \common\models\SesiAbsensi::findOne($id);
        if (!$model) {
            Yii::$app->session->setFlash('error', 'Sesi absensi tidak ditemukan.');
            return $this->redirect(['index']);
        }

        $user = Yii::$app->user->identity;
        if (!empty($model->pengampu_id)) {
            $this->findModel($model->pengampu_id);
        } elseif ($user && !$user->isSuperAdmin() && !$user->isPengasuh()) {
            if ($user->isGuru()) {
                throw new ForbiddenHttpException('Anda hanya memiliki akses ke sesi mengajar Anda.');
            } elseif ($user->isUnitAdmin() && ($unitId = $user->getMappedUnitId()) !== null && $unitId > 0) {
                if ((int)$model->unit_id !== (int)$unitId) {
                    throw new ForbiddenHttpException('Anda tidak memiliki akses ke sesi absensi unit lain.');
                }
            } else {
                throw new ForbiddenHttpException('Anda tidak memiliki akses ke sesi absensi ini.');
            }
        }

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => \common\models\Presensi::find()->where(['sesi_id' => $id])->orderBy(['waktu_scan' => SORT_DESC]),
            'pagination' => [
                'pageSize' => 50,
            ],
        ]);

        return $this->render('view-sesi', [
            'model' => $model,
            'dataProvider' => $dataProvider,
        ]);
    }
}
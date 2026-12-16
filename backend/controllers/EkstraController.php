<?php
namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\db\Query;
use yii\helpers\ArrayHelper;
use common\models\Guru;
use common\models\Kelas;
use common\models\Santri;
use common\models\UnitPendidikan;
use common\models\User;

class EkstraController extends Controller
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
                        'matchCallback' => function () {
                            $user = Yii::$app->user->identity;
                            if (!$user) {
                                return false;
                            }
                            return $user->isSuperAdmin()
                                || $user->isPengasuh()
                                || $user->isUnitAdmin()
                                || $user->isGuru();
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'hapus-master' => ['POST'],
                ],
            ],
        ];
    }

    protected function getCurrentGuru(): ?Guru
    {
        $user = Yii::$app->user->identity;
        if (!$user) {
            return null;
        }
        $guru = Guru::find()->where(['user_id' => $user->id])->one();
        if (!$guru && !empty($user->guru_id)) {
            $guru = Guru::findOne($user->guru_id);
        }
        if (!$guru) {
            $guru = Guru::find()->where(['nip' => $user->username])->one();
        }
        return $guru;
    }

    // =========================================================
    // 1. DASHBOARD UTAMA (MEMBEDAKAN EKSTRA PER UNIT PENDIDIKAN)
    // =========================================================
    public function actionIndex()
    {
        $user = Yii::$app->user->identity;
        $isSuperadmin = $user->isSuperAdmin() || $user->isPengasuh();
        $userUnitId = $user->getMappedUnitId();
        $isUnitAdmin = ($user->isUnitAdmin() && $userUnitId !== null && $userUnitId > 0);

        $guruQuery = Guru::find()->orderBy(['nama_lengkap' => SORT_ASC]);
        $unitQuery = UnitPendidikan::find()->orderBy(['id' => SORT_ASC]);
        if ($isUnitAdmin) {
            $unitQuery->where(['id' => $userUnitId]);
        }
        $listGuru = ArrayHelper::map($guruQuery->all(), 'id', 'nama_lengkap');
        $listUnit = ArrayHelper::map($unitQuery->all(), 'id', 'nama_unit');

        if ($isSuperadmin || $isUnitAdmin) {
            // PROSES FORM TAMBAH MASTER EKSTRA BERDASARKAN UNIT
            if (Yii::$app->request->isPost) {
                $targetUnit = $isSuperadmin ? (int)Yii::$app->request->post('unit_id') : (int)$userUnitId;
                $namaEkstra = trim((string)Yii::$app->request->post('nama_ekstra', ''));
                $jenis = trim((string)Yii::$app->request->post('jenis', ''));
                $pembinaRaw = Yii::$app->request->post('pembina_id');
                $pembinaId = ($pembinaRaw !== '' && $pembinaRaw !== null) ? (int)$pembinaRaw : null;

                if ($namaEkstra === '' || $targetUnit <= 0) {
                    Yii::$app->session->setFlash('error', 'Nama ekstrakurikuler dan unit pendidikan wajib diisi.');
                    return $this->refresh();
                }

                Yii::$app->db->createCommand()->insert('master_ekstra', [
                    'unit_id' => $targetUnit,
                    'nama_ekstra' => $namaEkstra,
                    'jenis' => $jenis,
                    'pembina_id' => $pembinaId,
                ])->execute();

                Yii::$app->session->setFlash('success', 'Master Ekstrakurikuler Unit Berhasil Ditambahkan!');
                return $this->refresh();
            }

            // Query pembaca master ekstra gabung dengan nama unit
            $queryMaster = (new Query())->select(['e.*', 'g.nama_lengkap as pembina', 'u.nama_unit'])
                ->from('master_ekstra e')
                ->leftJoin('guru g', 'g.id = e.pembina_id')
                ->leftJoin('unit_pendidikan u', 'u.id = e.unit_id');

            // Gembok Data: Jika Admin Unit, batasi hanya unitnya yang terlihat
            if ($isUnitAdmin) {
                $queryMaster->where(['e.unit_id' => $userUnitId]);
            }

            $masterEkstra = $queryMaster->all();

            return $this->render('index', [
                'isAdmin' => true,
                'isSuperadmin' => $isSuperadmin,
                'masterEkstra' => $masterEkstra,
                'listGuru' => $listGuru,
                'listUnit' => $listUnit
            ]);
        } else {
            $guru = $this->getCurrentGuru();
            if (!$guru) {
                Yii::$app->session->setFlash('error', 'Akses Ditolak: Profil Guru Tidak Ditemukan.');
                return $this->redirect(['/site/index']);
            }

            $myEkstra = (new Query())->select(['e.*', 'u.nama_unit'])
                ->from('master_ekstra e')
                ->leftJoin('unit_pendidikan u', 'u.id = e.unit_id')
                ->where(['e.pembina_id' => $guru->id])
                ->all();

            return $this->render('index', ['isAdmin' => false, 'myEkstra' => $myEkstra]);
        }
    }

    public function actionHapusMaster($id)
    {
        $id = (int)$id;
        $ekstra = (new Query())->from('master_ekstra')->where(['id' => $id])->one();
        if (!$ekstra) {
            throw new NotFoundHttpException('Data Ekstra Tidak Ditemukan.');
        }

        $user = Yii::$app->user->identity;
        $isSuperadmin = $user->isSuperAdmin() || $user->isPengasuh();
        $userUnitId = $user->getMappedUnitId();
        $isUnitAdmin = ($user->isUnitAdmin() && $userUnitId !== null && $userUnitId > 0);

        if (!$isSuperadmin && (!$isUnitAdmin || (int)$ekstra['unit_id'] !== (int)$userUnitId)) {
            throw new ForbiddenHttpException('Anda tidak memiliki izin menghapus ekstrakurikuler ini.');
        }

        Yii::$app->db->createCommand()->delete('master_ekstra', ['id' => $id])->execute();
        Yii::$app->db->createCommand()->delete('nilai_ekstra', ['ekstra_id' => $id])->execute();
        Yii::$app->session->setFlash('warning', 'Master Ekstra Berhasil Dihapus.');
        return $this->redirect(['index']);
    }

    // =========================================================
    // 2. MESIN PENILAIAN MASSA PER UNIT & KELAS YANG AKURAT
    // =========================================================
    public function actionInput($id, $kelas_id = null)
    {
        $id = (int)$id;
        $ekstra = (new Query())->from('master_ekstra')->where(['id' => $id])->one();
        if (!$ekstra) {
            throw new NotFoundHttpException('Data Ekstra Tidak Ditemukan.');
        }

        $user = Yii::$app->user->identity;
        $isSuperadmin = $user->isSuperAdmin() || $user->isPengasuh();
        $userUnitId = $user->getMappedUnitId();
        $isUnitAdmin = ($user->isUnitAdmin() && $userUnitId !== null && $userUnitId > 0);

        if (!$isSuperadmin) {
            if ($isUnitAdmin) {
                if ((int)$ekstra['unit_id'] !== (int)$userUnitId) {
                    throw new ForbiddenHttpException('Anda hanya dapat mengelola ekstrakurikuler pada unit pendidikan Anda.');
                }
            } else {
                $guru = $this->getCurrentGuru();
                if (!$guru || (int)$ekstra['pembina_id'] !== (int)$guru->id) {
                    throw new ForbiddenHttpException('Anda bukan pembina ekstrakurikuler ini.');
                }
            }
        }

        // KUNCI UTAMA: Filter Tab Kelas HANYA memuat kelas milik unit ekstra tersebut!
        $listKelas = Kelas::find()->where(['unit_id' => (int)$ekstra['unit_id']])->all();
        $validKelasIds = array_map(function ($k) { return (int)$k->id; }, $listKelas);

        if ($kelas_id !== null) {
            $kelas_id = (int)$kelas_id;
            if (!in_array($kelas_id, $validKelasIds, true)) {
                $kelas_id = !empty($listKelas) ? (int)$listKelas[0]->id : null;
            }
        } elseif (!empty($listKelas)) {
            $kelas_id = (int)$listKelas[0]->id;
        }

        $pesantrenUnitId = User::resolvePesantrenUnitId();
        $daftarSantri = [];
        if ($kelas_id) {
            if ((int)$ekstra['unit_id'] === $pesantrenUnitId) {
                $daftarSantri = Santri::find()
                    ->where(['kelas_madin_id' => $kelas_id, 'status_aktif' => 1])
                    ->orderBy(['nama_lengkap' => SORT_ASC])->all();
            } else {
                $daftarSantri = Santri::find()
                    ->where(['kelas_id' => $kelas_id, 'status_aktif' => 1])
                    ->orderBy(['nama_lengkap' => SORT_ASC])->all();
            }
        }

        $allowedSantriIds = array_flip(array_map(function ($s) { return (int)$s->id; }, $daftarSantri));

        if (Yii::$app->request->isPost) {
            $postData = Yii::$app->request->post('Ekstra');
            if (is_array($postData)) {
                foreach ($postData as $santri_id => $data) {
                    $santriIdInt = (int)$santri_id;
                    if (!isset($allowedSantriIds[$santriIdInt]) || !is_array($data)) {
                        continue;
                    }
                    $nilai = trim((string)($data['nilai'] ?? ''));
                    $ket = trim((string)($data['keterangan'] ?? ''));

                    $exist = (new Query())->from('nilai_ekstra')->where(['ekstra_id' => $id, 'santri_id' => $santriIdInt])->one();

                    if ($nilai === '') {
                        if ($exist) {
                            Yii::$app->db->createCommand()->delete('nilai_ekstra', ['id' => $exist['id']])->execute();
                        }
                    } else {
                        if ($exist) {
                            Yii::$app->db->createCommand()->update('nilai_ekstra', ['nilai' => $nilai, 'keterangan' => $ket], ['id' => $exist['id']])->execute();
                        } else {
                            Yii::$app->db->createCommand()->insert('nilai_ekstra', ['ekstra_id' => $id, 'santri_id' => $santriIdInt, 'nilai' => $nilai, 'keterangan' => $ket])->execute();
                        }
                    }
                }

                Yii::$app->session->setFlash('success', '✅ MANTAP! Semua nilai Ekstrakurikuler berhasil disimpan!');
                return $this->redirect(['input', 'id' => $id, 'kelas_id' => $kelas_id]);
            }
        }

        $existingNilai = [];
        if ($kelas_id) {
            $records = (new Query())->from('nilai_ekstra')->where(['ekstra_id' => $id])->all();
            foreach ($records as $r) $existingNilai[$r['santri_id']] = $r;
        }

        return $this->render('input', [
            'ekstra' => $ekstra,
            'listKelas' => $listKelas,
            'kelas_id' => $kelas_id,
            'daftarSantri' => $daftarSantri,
            'existingNilai' => $existingNilai
        ]);
    }
}
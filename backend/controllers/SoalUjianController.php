<?php

namespace backend\controllers;

use Yii;
use common\components\SecurityHelper;
use common\models\SoalUjian;
use backend\models\SoalUjianSearch;
use common\models\Guru;
use common\models\UnitPendidikan;
use common\models\MataPelajaran;
use common\models\Kelas;
use common\models\Pengampu;
use common\models\TahunAkademik;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\UploadedFile;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\helpers\Html;
use yii\web\Response;

/**
 * Controller untuk pengumpulan dan monitoring naskah soal UTS / UAS guru
 */
class SoalUjianController extends Controller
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
                                || $user->isKepala()
                                || $user->isGuru();
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'verifikasi' => ['POST'],
                ],
            ],
        ];
    }

    public function beforeAction($action)
    {
        SoalUjian::ensureSchema();
        return parent::beforeAction($action);
    }

    /**
     * Mendapatkan model Guru yang tertaut dengan akun login saat ini
     */
    protected function getCurrentGuru()
    {
        if (Yii::$app->user->isGuest) {
            return null;
        }
        $user = Yii::$app->user->identity;
        if (!empty($user->guru_id)) {
            $guru = Guru::findOne($user->guru_id);
            if ($guru) return $guru;
        }
        return Guru::find()->where(['nip' => $user->username])->one();
    }

    /**
     * Memeriksa apakah user adalah Super Administrator / Pengasuh (akses semua unit)
     */
    protected function isSuperAdminUser(): bool
    {
        if (Yii::$app->user->isGuest) return false;
        $user = Yii::$app->user->identity;
        return $user && ($user->isSuperAdmin() || $user->isPengasuh());
    }

    /**
     * Memeriksa apakah user memiliki hak akses istimewa (Super Admin, Pengasuh, Admin Unit, atau Kepala)
     */
    protected function isPrivilegedUser(): bool
    {
        if (Yii::$app->user->isGuest) return false;
        if ($this->isSuperAdminUser()) return true;
        $user = Yii::$app->user->identity;
        return $user && ($user->isUnitAdmin() || $user->isKepala());
    }

    /**
     * Mendapatkan unit_id pengguna (null jika Super Admin / Pengasuh, -1 jika non-superadmin tanpa unit)
     */
    protected function getUserUnitId()
    {
        if (Yii::$app->user->isGuest) return -1;
        if ($this->isSuperAdminUser()) {
            return null; // Bebas akses semua unit
        }
        $user = Yii::$app->user->identity;
        $u = $user->getMappedUnitId();
        if ($u !== null && $u > 0) {
            return (int)$u;
        }
        if (!empty($user->unit_id)) {
            return (int)$user->unit_id;
        }
        $guru = $this->getCurrentGuru();
        if ($guru && !empty($guru->unit_id)) {
            return (int)$guru->unit_id;
        }
        return -1;
    }

    /**
     * Daftar direktori penyimpanan soal ujian yang sah (private storage + legacy fallback)
     */
    protected function getAllowedStorageDirs(): array
    {
        return [
            SecurityHelper::getPrivateStorageDir('soal-ujian', false),
            Yii::getAlias('@backend/web/uploads/soal-ujian'),
        ];
    }

    /**
     * Daftar naskah soal yang sudah dikumpulkan (Bank Soal)
     */
    public function actionIndex()
    {
        $searchModel = new SoalUjianSearch();
        $params = Yii::$app->request->queryParams;
        $guru = $this->getCurrentGuru();
        $isPrivileged = $this->isPrivilegedUser();
        $isSuperAdmin = $this->isSuperAdminUser();
        $userUnitId = $this->getUserUnitId();

        $dataProvider = $searchModel->search($params);

        // Hak akses data naskah soal:
        if (!$isPrivileged) {
            // Guru biasa HANYA dapat melihat naskah soal yang disusun sendiri
            if ($guru) {
                $dataProvider->query->andWhere(['soal_ujian.guru_id' => $guru->id]);
            } else {
                $dataProvider->query->andWhere(['soal_ujian.id' => 0]);
            }
            $tab = 'saya';
        } else {
            // Administrator / Kurikulum
            $tab = Yii::$app->request->get('tab', 'semua');
            if ($tab === 'saya' && $guru) {
                $dataProvider->query->andWhere(['soal_ujian.guru_id' => $guru->id]);
            } elseif (!$isSuperAdmin && $userUnitId !== null) {
                // Admin Unit HANYA melihat unit miliknya sendiri
                $dataProvider->query->andWhere(['soal_ujian.unit_id' => $userUnitId]);
            }
        }

        // Statistik ringkas (scoped per unit untuk admin unit, atau per guru untuk guru)
        $baseStatQuery = SoalUjian::find();
        if (!$isPrivileged) {
            if ($guru) {
                $baseStatQuery->andWhere(['guru_id' => $guru->id]);
            } else {
                $baseStatQuery->andWhere(['id' => 0]);
            }
        } elseif (!$isSuperAdmin && $userUnitId !== null) {
            $baseStatQuery->andWhere(['unit_id' => $userUnitId]);
        }
        $totalTerkumpul = (clone $baseStatQuery)->count();
        $totalDisetujui = (clone $baseStatQuery)->andWhere(['status_verifikasi' => SoalUjian::STATUS_DISETUJUI])->count();
        $totalMenunggu = (clone $baseStatQuery)->andWhere(['status_verifikasi' => SoalUjian::STATUS_MENUNGGU])->count();
        $totalRevisi = (clone $baseStatQuery)->andWhere(['status_verifikasi' => SoalUjian::STATUS_REVISI])->count();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'guru' => $guru,
            'isPrivileged' => $isPrivileged,
            'isSuperAdmin' => $isSuperAdmin,
            'tab' => $tab,
            'stats' => [
                'total' => $totalTerkumpul,
                'disetujui' => $totalDisetujui,
                'menunggu' => $totalMenunggu,
                'revisi' => $totalRevisi,
            ],
        ]);
    }

    /**
     * Dashboard Monitoring Pengumpulan Soal UTS/UAS
     * Menampilkan daftar guru yang SUDAH dan BELUM mengumpulkan soal,
     * serta tombol integrasi WhatsApp pengingat untuk guru yang belum mengumpulkan.
     */
    public function actionMonitoring()
    {
        // Guru biasa dilarang keras mengakses monitoring ketaatan
        if (!$this->isPrivilegedUser()) {
            throw new ForbiddenHttpException('Akses ditolak. Halaman monitoring ketaatan pengumpulan soal hanya diperuntukkan bagi Administrator dan Tim Kurikulum.');
        }

        $isSuperAdmin = $this->isSuperAdminUser();
        $userUnitId = $this->getUserUnitId();
        $isPrivileged = true;

        // Parameter Filter Unit:
        // Jika Super Admin: boleh pilih unit manapun atau semua unit
        // Jika Admin Unit: TERKUNCI hanya ke unit miliknya sendiri!
        if ($isSuperAdmin) {
            $unitId = Yii::$app->request->get('unit_id');
            $units = UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all();
        } else {
            $unitId = $userUnitId;
            $units = UnitPendidikan::find()->where(['id' => $userUnitId])->all();
        }

        $tahunId = Yii::$app->request->get('tahun_akademik_id');
        $semester = Yii::$app->request->get('semester');
        $jenisUjian = Yii::$app->request->get('jenis_ujian', SoalUjian::JENIS_UTS);
        $statusKumpul = Yii::$app->request->get('status', 'all'); // 'all', 'belum', 'sudah', 'disetujui', 'revisi'
        $keyword = trim((string)Yii::$app->request->get('q', ''));

        // Default Tahun Akademik Aktif jika belum diset (Strictly scoped sesuai Unit!)
        if (empty($tahunId)) {
            $qAktif = TahunAkademik::find()->where(['status_aktif' => 1]);
            if (!empty($unitId)) {
                $qAktif->andWhere(['unit_id' => $unitId]);
            }
            $tahunAktif = $qAktif->one();
            if (!$tahunAktif && !empty($unitId)) {
                $tahunAktif = TahunAkademik::find()->where(['unit_id' => $unitId])->orderBy(['id' => SORT_DESC])->one();
            }
            if (!$tahunAktif) {
                $tahunAktif = TahunAkademik::find()->where(['status_aktif' => 1])->one();
            }
            if ($tahunAktif) {
                $tahunId = $tahunAktif->id;
                if (empty($semester)) {
                    $semester = $tahunAktif->semester ?: 'Ganjil';
                }
            }
        }
        if (empty($semester)) {
            $semester = 'Ganjil';
        }

        // Resolusi Tahun Akademik ID yang relevan:
        $selectedTahun = !empty($tahunId) ? TahunAkademik::findOne($tahunId) : null;
        $activeTahunIds = [];
        if ($selectedTahun) {
            if (empty($unitId)) {
                // Jika Super Admin memilih "Semua Unit", cocokkan semua tahun di semua unit yang nama tahunnya sama
                $activeTahunIds = TahunAkademik::find()
                    ->where(['nama_tahun' => $selectedTahun->nama_tahun])
                    ->select('id')
                    ->column();
            } else {
                $activeTahunIds = [$selectedTahun->id];
            }
        } elseif (!empty($tahunId)) {
            $activeTahunIds = [$tahunId];
        }

        // Query Pengampu (Kewajiban Pengajar)
        $queryPengampu = Pengampu::find()
            ->alias('p')
            ->joinWith(['guru g', 'mataPelajaran m', 'kelas k', 'unit u'])
            ->where(['g.status_aktif' => 1]);

        if (!empty($unitId)) {
            $queryPengampu->andWhere(['p.unit_id' => $unitId]);
        }
        if (!empty($activeTahunIds)) {
            $queryPengampu->andWhere(['p.tahun_akademik_id' => $activeTahunIds]);
        }
        if (!empty($keyword)) {
            $queryPengampu->andWhere([
                'or',
                ['ilike', 'g.nama_lengkap', $keyword],
                ['ilike', 'm.nama_mapel', $keyword],
            ]);
        }

        $allPengampu = $queryPengampu->all();

        // Kelompokkan pengampu berdasarkan guru_id + mata_pelajaran_id + unit_id
        $kewajibanList = [];
        foreach ($allPengampu as $p) {
            $key = $p->guru_id . '_' . $p->mata_pelajaran_id . '_' . $p->unit_id;
            if (!isset($kewajibanList[$key])) {
                $kewajibanList[$key] = [
                    'guru_id' => $p->guru_id,
                    'guru' => $p->guru,
                    'mata_pelajaran_id' => $p->mata_pelajaran_id,
                    'mataPelajaran' => $p->mataPelajaran,
                    'unit_id' => $p->unit_id,
                    'unit' => $p->unit,
                    'tahun_akademik_id' => $p->tahun_akademik_id,
                    'kelas_list' => [],
                    'tingkat_list' => [],
                ];
            }
            if ($p->kelas) {
                $kewajibanList[$key]['kelas_list'][] = $p->kelas->nama_kelas;
                if ($p->kelas->tingkat) {
                    $kewajibanList[$key]['tingkat_list'][] = $p->kelas->tingkat;
                }
            }
        }

        // Ambil data naskah soal yang cocok untuk semester dan unit ini
        $querySoal = SoalUjian::find()->where(['semester' => $semester]);

        if (!empty($unitId)) {
            $querySoal->andWhere(['unit_id' => $unitId]);
        }
        if (!empty($activeTahunIds)) {
            if ($selectedTahun) {
                $allMatchingYears = TahunAkademik::find()->where(['nama_tahun' => $selectedTahun->nama_tahun])->select('id')->column();
                $allMatchingYears[] = $selectedTahun->id;
                $querySoal->andWhere([
                    'or',
                    ['tahun_akademik_id' => array_unique($allMatchingYears)],
                    ['tahun_akademik_id' => null]
                ]);
            } else {
                $querySoal->andWhere(['tahun_akademik_id' => $activeTahunIds]);
            }
        }

        $soalList = $querySoal->all();
        $soalMapExact = [];
        $soalMapOther = [];

        foreach ($soalList as $s) {
            $key = $s->guru_id . '_' . $s->mata_pelajaran_id . '_' . $s->unit_id;
            $isExactJenis = (strtoupper(trim((string)$s->jenis_ujian)) === strtoupper(trim((string)$jenisUjian)))
                         || (stripos($s->judul, $jenisUjian) !== false);

            if ($isExactJenis) {
                if (!isset($soalMapExact[$key]) || strtotime($s->waktu_unggah) > strtotime($soalMapExact[$key]->waktu_unggah)) {
                    $soalMapExact[$key] = $s;
                }
            } else {
                if (!isset($soalMapOther[$key]) || strtotime($s->waktu_unggah) > strtotime($soalMapOther[$key]->waktu_unggah)) {
                    $soalMapOther[$key] = $s;
                }
            }
        }

        // Gabungkan dan hitung metrik
        $results = [];
        $totalWajib = count($kewajibanList);
        $countSudah = 0;
        $countBelum = 0;
        $countDisetujui = 0;
        $countRevisi = 0;
        $countMenunggu = 0;

        foreach ($kewajibanList as $key => $item) {
            $soal = $soalMapExact[$key] ?? ($soalMapOther[$key] ?? null);
            $isExact = isset($soalMapExact[$key]);

            $item['soal'] = $soal;
            $item['is_kumpul'] = ($soal !== null);
            $item['is_exact'] = $isExact;
            $item['kelas_label'] = implode(', ', array_unique($item['kelas_list'])) ?: '-';
            $item['tingkat_label'] = implode(', ', array_unique($item['tingkat_list'])) ?: '-';

            if ($soal) {
                $countSudah++;
                if ($soal->status_verifikasi === SoalUjian::STATUS_DISETUJUI) {
                    $countDisetujui++;
                } elseif ($soal->status_verifikasi === SoalUjian::STATUS_REVISI) {
                    $countRevisi++;
                } else {
                    $countMenunggu++;
                }
            } else {
                $countBelum++;
            }

            // Terapkan filter status
            if ($statusKumpul === 'belum' && $soal !== null) continue;
            if ($statusKumpul === 'sudah' && $soal === null) continue;
            if ($statusKumpul === 'disetujui' && (!$soal || $soal->status_verifikasi !== SoalUjian::STATUS_DISETUJUI)) continue;
            if ($statusKumpul === 'revisi' && (!$soal || $soal->status_verifikasi !== SoalUjian::STATUS_REVISI)) continue;
            if ($statusKumpul === 'menunggu' && (!$soal || $soal->status_verifikasi !== SoalUjian::STATUS_MENUNGGU)) continue;

            $results[] = $item;
        }

        // Urutkan: yang belum mengumpulkan tampil di atas agar mudah ditindaklanjuti
        usort($results, function($a, $b) {
            if ($a['is_kumpul'] === $b['is_kumpul']) {
                $namaA = $a['guru'] ? $a['guru']->nama_lengkap : '';
                $namaB = $b['guru'] ? $b['guru']->nama_lengkap : '';
                return strcmp($namaA, $namaB);
            }
            return $a['is_kumpul'] ? 1 : -1;
        });

        // Persentase ketaatan
        $persenKumpul = $totalWajib > 0 ? round(($countSudah / $totalWajib) * 100, 1) : 0;

        // Dapatkan daftar tahun akademik HANYA untuk unit yang relevan (Cegah kebocoran role!)
        $qTahun = TahunAkademik::find()->orderBy(['nama_tahun' => SORT_DESC, 'id' => SORT_DESC]);
        if (!empty($unitId)) {
            $qTahun->andWhere(['unit_id' => $unitId]);
        }
        $tahunList = $qTahun->all();

        return $this->render('monitoring', [
            'results' => $results,
            'totalWajib' => $totalWajib,
            'countSudah' => $countSudah,
            'countBelum' => $countBelum,
            'countDisetujui' => $countDisetujui,
            'countRevisi' => $countRevisi,
            'countMenunggu' => $countMenunggu,
            'persenKumpul' => $persenKumpul,
            'unitId' => $unitId,
            'tahunId' => $tahunId,
            'semester' => $semester,
            'jenisUjian' => $jenisUjian,
            'statusKumpul' => $statusKumpul,
            'keyword' => $keyword,
            'units' => $units,
            'tahunList' => $tahunList,
            'isPrivileged' => $isPrivileged,
            'isSuperAdmin' => $isSuperAdmin,
        ]);
    }

    /**
     * Cetak rekapitulasi monitoring soal ujian (Print friendly)
     */
    public function actionCetakMonitoring()
    {
        if (!$this->isPrivilegedUser()) {
            throw new ForbiddenHttpException('Akses ditolak. Anda tidak memiliki izin untuk mencetak laporan monitoring ketaatan.');
        }

        $this->layout = false;
        $isSuperAdmin = $this->isSuperAdminUser();
        $userUnitId = $this->getUserUnitId();

        if ($isSuperAdmin) {
            $unitId = Yii::$app->request->get('unit_id');
        } else {
            $unitId = $userUnitId;
        }

        $tahunId = Yii::$app->request->get('tahun_akademik_id');
        $semester = Yii::$app->request->get('semester');
        $jenisUjian = Yii::$app->request->get('jenis_ujian', SoalUjian::JENIS_UTS);
        $statusKumpul = Yii::$app->request->get('status', 'all');

        // Resolusi Tahun Aktif
        if (empty($tahunId)) {
            $qAktif = TahunAkademik::find()->where(['status_aktif' => 1]);
            if (!empty($unitId)) {
                $qAktif->andWhere(['unit_id' => $unitId]);
            }
            $tahunAktif = $qAktif->one();
            if (!$tahunAktif && !empty($unitId)) {
                $tahunAktif = TahunAkademik::find()->where(['unit_id' => $unitId])->orderBy(['id' => SORT_DESC])->one();
            }
            if (!$tahunAktif) {
                $tahunAktif = TahunAkademik::find()->where(['status_aktif' => 1])->one();
            }
            if ($tahunAktif) {
                $tahunId = $tahunAktif->id;
                if (empty($semester)) {
                    $semester = $tahunAktif->semester ?: 'Ganjil';
                }
            }
        }
        if (empty($semester)) {
            $semester = 'Ganjil';
        }

        $selectedTahun = !empty($tahunId) ? TahunAkademik::findOne($tahunId) : null;
        $activeTahunIds = [];
        if ($selectedTahun) {
            if (empty($unitId)) {
                $activeTahunIds = TahunAkademik::find()
                    ->where(['nama_tahun' => $selectedTahun->nama_tahun])
                    ->select('id')
                    ->column();
            } else {
                $activeTahunIds = [$selectedTahun->id];
            }
        } elseif (!empty($tahunId)) {
            $activeTahunIds = [$tahunId];
        }

        $queryPengampu = Pengampu::find()
            ->alias('p')
            ->joinWith(['guru g', 'mataPelajaran m', 'kelas k', 'unit u'])
            ->where(['g.status_aktif' => 1]);

        if (!empty($unitId)) $queryPengampu->andWhere(['p.unit_id' => $unitId]);
        if (!empty($activeTahunIds)) $queryPengampu->andWhere(['p.tahun_akademik_id' => $activeTahunIds]);

        $allPengampu = $queryPengampu->all();

        $kewajibanList = [];
        foreach ($allPengampu as $p) {
            $key = $p->guru_id . '_' . $p->mata_pelajaran_id . '_' . $p->unit_id;
            if (!isset($kewajibanList[$key])) {
                $kewajibanList[$key] = [
                    'guru' => $p->guru,
                    'mataPelajaran' => $p->mataPelajaran,
                    'unit' => $p->unit,
                    'kelas_list' => [],
                ];
            }
            if ($p->kelas) {
                $kewajibanList[$key]['kelas_list'][] = $p->kelas->nama_kelas;
            }
        }

        $querySoal = SoalUjian::find()->where(['semester' => $semester]);
        if (!empty($unitId)) $querySoal->andWhere(['unit_id' => $unitId]);
        if (!empty($activeTahunIds)) {
            if ($selectedTahun) {
                $allMatchingYears = TahunAkademik::find()->where(['nama_tahun' => $selectedTahun->nama_tahun])->select('id')->column();
                $allMatchingYears[] = $selectedTahun->id;
                $querySoal->andWhere([
                    'or',
                    ['tahun_akademik_id' => array_unique($allMatchingYears)],
                    ['tahun_akademik_id' => null]
                ]);
            } else {
                $querySoal->andWhere(['tahun_akademik_id' => $activeTahunIds]);
            }
        }

        $soalList = $querySoal->all();
        $soalMapExact = [];
        $soalMapOther = [];
        foreach ($soalList as $s) {
            $key = $s->guru_id . '_' . $s->mata_pelajaran_id . '_' . $s->unit_id;
            $isExactJenis = (strtoupper(trim((string)$s->jenis_ujian)) === strtoupper(trim((string)$jenisUjian)))
                         || (stripos($s->judul, $jenisUjian) !== false);
            if ($isExactJenis) {
                if (!isset($soalMapExact[$key]) || strtotime($s->waktu_unggah) > strtotime($soalMapExact[$key]->waktu_unggah)) {
                    $soalMapExact[$key] = $s;
                }
            } else {
                if (!isset($soalMapOther[$key]) || strtotime($s->waktu_unggah) > strtotime($soalMapOther[$key]->waktu_unggah)) {
                    $soalMapOther[$key] = $s;
                }
            }
        }

        $results = [];
        $countSudah = 0;
        $countBelum = 0;
        foreach ($kewajibanList as $key => $item) {
            $soal = $soalMapExact[$key] ?? ($soalMapOther[$key] ?? null);
            $item['soal'] = $soal;
            $item['is_kumpul'] = ($soal !== null);
            $item['kelas_label'] = implode(', ', array_unique($item['kelas_list'])) ?: '-';

            if ($soal) $countSudah++; else $countBelum++;

            if ($statusKumpul === 'belum' && $soal !== null) continue;
            if ($statusKumpul === 'sudah' && $soal === null) continue;

            $results[] = $item;
        }

        usort($results, function($a, $b) {
            if ($a['is_kumpul'] === $b['is_kumpul']) {
                $namaA = $a['guru'] ? $a['guru']->nama_lengkap : '';
                $namaB = $b['guru'] ? $b['guru']->nama_lengkap : '';
                return strcmp($namaA, $namaB);
            }
            return $a['is_kumpul'] ? 1 : -1;
        });

        $unit = $unitId ? UnitPendidikan::findOne($unitId) : null;
        $tahun = $tahunId ? TahunAkademik::findOne($tahunId) : null;

        return $this->render('cetak-monitoring', [
            'results' => $results,
            'unit' => $unit,
            'tahun' => $tahun,
            'semester' => $semester,
            'jenisUjian' => $jenisUjian,
            'countSudah' => $countSudah,
            'countBelum' => $countBelum,
            'total' => count($kewajibanList),
        ]);
    }

    /**
     * Detail naskah soal
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        $guru = $this->getCurrentGuru();
        $isPrivileged = $this->isPrivilegedUser();
        $isSuperAdmin = $this->isSuperAdminUser();
        $userUnitId = $this->getUserUnitId();

        // 1. Guru biasa hanya boleh melihat naskah soal miliknya sendiri
        if (!$isPrivileged && (!$guru || $model->guru_id !== $guru->id)) {
            throw new ForbiddenHttpException('Akses ditolak. Anda hanya berhak melihat naskah soal yang Anda buat sendiri.');
        }

        // 2. Admin Unit hanya boleh melihat naskah soal di unitnya sendiri
        if (!$isSuperAdmin && $userUnitId !== null && (int)$model->unit_id !== (int)$userUnitId) {
            throw new ForbiddenHttpException('Akses ditolak. Anda hanya berhak mengakses naskah soal pada unit pendidikan Anda.');
        }

        return $this->render('view', [
            'model' => $model,
            'guru' => $guru,
            'isPrivileged' => $isPrivileged,
            'isSuperAdmin' => $isSuperAdmin,
            'isOwner' => ($guru && $model->guru_id === $guru->id),
        ]);
    }

    /**
     * Upload / Pengumpulan Soal Baru
     */
    public function actionCreate()
    {
        $model = new SoalUjian();
        $guru = $this->getCurrentGuru();
        $isPrivileged = $this->isPrivilegedUser();
        $isSuperAdmin = $this->isSuperAdminUser();
        $userUnitId = $this->getUserUnitId();

        if (!$guru && !$isPrivileged) {
            throw new ForbiddenHttpException('Akses ditolak. Akun Anda tidak tertaut sebagai guru maupun administrator.');
        }

        // Ambil parameter GET opsional (misal diarahkan dari monitoring)
        $req = Yii::$app->request;
        if ($req->get('unit_id') && $isSuperAdmin) $model->unit_id = (int)$req->get('unit_id');
        if ($req->get('jenis_ujian')) $model->jenis_ujian = $req->get('jenis_ujian');
        if ($req->get('semester')) $model->semester = $req->get('semester');
        if ($req->get('mata_pelajaran_id')) $model->mata_pelajaran_id = (int)$req->get('mata_pelajaran_id');

        // Set nilai default dari profil guru login jika ada
        if ($guru) {
            $model->guru_id = $guru->id;
            if (empty($model->unit_id)) {
                $model->unit_id = $guru->unit_id;
            }
        } elseif (!$isSuperAdmin && $userUnitId !== null && $userUnitId > 0) {
            $model->unit_id = $userUnitId;
        }

        // Resolusi Tahun Akademik Aktif untuk Unit ini (Cegah leak role / unit lain!)
        $targetUnitId = $model->unit_id ?: ($guru ? $guru->unit_id : ($userUnitId > 0 ? $userUnitId : null));
        $qAktif = TahunAkademik::find()->where(['status_aktif' => 1]);
        if (!empty($targetUnitId)) {
            $qAktif->andWhere(['unit_id' => $targetUnitId]);
        }
        $tahunAktif = $qAktif->one();
        if (!$tahunAktif && !empty($targetUnitId)) {
            $tahunAktif = TahunAkademik::find()->where(['unit_id' => $targetUnitId])->orderBy(['id' => SORT_DESC])->one();
        }
        if (!$tahunAktif) {
            $tahunAktif = TahunAkademik::find()->where(['status_aktif' => 1])->one();
        }

        if ($tahunAktif) {
            $model->tahun_akademik_id = $tahunAktif->id;
            if (empty($model->semester)) {
                $model->semester = $tahunAktif->semester ?: 'Ganjil';
            }
        } else {
            if (empty($model->semester)) $model->semester = 'Ganjil';
        }

        if (empty($model->jenis_ujian)) {
            $model->jenis_ujian = SoalUjian::JENIS_UTS;
        }
        $model->tipe_soal = 'Campuran';

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                // SEC-05 & SEC-26: Reset semua field yang dikontrol server sebelum memproses unggahan
                $model->file_soal = null;
                $model->file_kunci = null;
                $model->file_nama_asli = null;
                $model->file_ukuran = null;
                $model->status_verifikasi = SoalUjian::STATUS_MENUNGGU;
                $model->diverifikasi_oleh = null;
                $model->diverifikasi_pada = null;
                $model->catatan_revisi = null;

                // Kunci kepemilikan guru dan unit secara ketat
                if (!$isPrivileged) {
                    $model->guru_id = $guru->id;
                    if (!empty($guru->unit_id)) {
                        $model->unit_id = $guru->unit_id;
                    }
                } elseif (!$isSuperAdmin && $userUnitId !== null && $userUnitId > 0) {
                    $model->unit_id = $userUnitId;
                }

                // Proteksi integritas Tahun Akademik: pastikan tahun_akademik_id milik unit yang sama
                if (!empty($model->unit_id) && !empty($model->tahun_akademik_id)) {
                    $chkYear = TahunAkademik::findOne($model->tahun_akademik_id);
                    if ($chkYear && $chkYear->unit_id != $model->unit_id) {
                        $equivYear = TahunAkademik::find()->where(['unit_id' => $model->unit_id, 'nama_tahun' => $chkYear->nama_tahun])->one();
                        if (!$equivYear) {
                            $equivYear = TahunAkademik::find()->where(['unit_id' => $model->unit_id, 'status_aktif' => 1])->one();
                        }
                        if ($equivYear) {
                            $model->tahun_akademik_id = $equivYear->id;
                        }
                    }
                }

                $privateDir = SecurityHelper::getPrivateStorageDir('soal-ujian', true);
                $savedSoalName = null;
                $savedKunciName = null;

                // Validasi File Soal & Kunci terlebih dahulu sebelum menulis ke disk
                $fileSoal = UploadedFile::getInstance($model, 'uploaded_file_soal');
                $valSoal = null;
                if ($fileSoal) {
                    $valSoal = SecurityHelper::validateUpload(
                        $fileSoal,
                        ['pdf', 'doc', 'docx', 'xls', 'xlsx'],
                        SecurityHelper::documentMimes(),
                        15 * 1024 * 1024
                    );
                    if (!$valSoal['valid']) {
                        Yii::$app->session->setFlash('error', 'Berkas soal tidak valid: ' . Html::encode($valSoal['error']));
                        return $this->render('create', [
                            'model' => $model,
                            'guru' => $guru,
                            'isPrivileged' => $isPrivileged,
                            'isSuperAdmin' => $isSuperAdmin,
                        ]);
                    }
                }

                $fileKunci = UploadedFile::getInstance($model, 'uploaded_file_kunci');
                $valKunci = null;
                if ($fileKunci) {
                    $valKunci = SecurityHelper::validateUpload(
                        $fileKunci,
                        ['pdf', 'doc', 'docx', 'xls', 'xlsx'],
                        SecurityHelper::documentMimes(),
                        15 * 1024 * 1024
                    );
                    if (!$valKunci['valid']) {
                        Yii::$app->session->setFlash('error', 'Berkas kunci jawaban tidak valid: ' . Html::encode($valKunci['error']));
                        return $this->render('create', [
                            'model' => $model,
                            'guru' => $guru,
                            'isPrivileged' => $isPrivileged,
                            'isSuperAdmin' => $isSuperAdmin,
                        ]);
                    }
                }

                if ($fileSoal && $valSoal) {
                    $fileNameSoal = SecurityHelper::generateSafeFileName('soal_' . (int)$model->unit_id . '_' . (int)$model->guru_id, $valSoal['ext']);
                    if (!$fileSoal->saveAs($privateDir . DIRECTORY_SEPARATOR . $fileNameSoal)) {
                        Yii::$app->session->setFlash('error', 'Gagal menyimpan file naskah soal ke penyimpanan privat.');
                        return $this->render('create', [
                            'model' => $model,
                            'guru' => $guru,
                            'isPrivileged' => $isPrivileged,
                            'isSuperAdmin' => $isSuperAdmin,
                        ]);
                    }
                    $savedSoalName = $fileNameSoal;
                    $model->file_soal = $fileNameSoal;
                    $model->file_nama_asli = basename((string)$fileSoal->name);
                    $model->file_ukuran = (int)$fileSoal->size;
                }

                if ($fileKunci && $valKunci) {
                    $fileNameKunci = SecurityHelper::generateSafeFileName('kunci_' . (int)$model->unit_id . '_' . (int)$model->guru_id, $valKunci['ext']);
                    if (!$fileKunci->saveAs($privateDir . DIRECTORY_SEPARATOR . $fileNameKunci)) {
                        if ($savedSoalName !== null) {
                            SecurityHelper::safeUnlink([$privateDir], $savedSoalName);
                        }
                        Yii::$app->session->setFlash('error', 'Gagal menyimpan file kunci jawaban ke penyimpanan privat.');
                        return $this->render('create', [
                            'model' => $model,
                            'guru' => $guru,
                            'isPrivileged' => $isPrivileged,
                            'isSuperAdmin' => $isSuperAdmin,
                        ]);
                    }
                    $savedKunciName = $fileNameKunci;
                    $model->file_kunci = $fileNameKunci;
                }

                if ($model->save()) {
                    Yii::$app->session->setFlash('success', 'Naskah soal ' . Html::encode($model->jenis_ujian) . ' berhasil dikumpulkan! Menunggu peninjauan kurikulum.');
                    $req = Yii::$app->request;
                    $ref = $req->get('ref', $req->post('ref'));
                    $viewParams = ['view', 'id' => $model->id];
                    if (!empty($ref)) $viewParams['ref'] = $ref;
                    foreach (['unit_id', 'tahun_akademik_id', 'semester', 'jenis_ujian', 'status', 'q'] as $p) {
                        $val = $req->get($p, $req->post($p));
                        if ($val !== null && $val !== '') {
                            $viewParams[$p] = $val;
                        }
                    }
                    return $this->redirect($viewParams);
                } else {
                    if ($savedSoalName !== null) {
                        SecurityHelper::safeUnlink([$privateDir], $savedSoalName);
                    }
                    if ($savedKunciName !== null) {
                        SecurityHelper::safeUnlink([$privateDir], $savedKunciName);
                    }
                    Yii::$app->session->setFlash('error', 'Gagal menyimpan naskah soal: ' . Html::encode(implode(', ', $model->getErrorSummary(true))));
                }
            }
        }

        return $this->render('create', [
            'model' => $model,
            'guru' => $guru,
            'isPrivileged' => $isPrivileged,
            'isSuperAdmin' => $isSuperAdmin,
        ]);
    }

    /**
     * Endpoint AJAX untuk mendapatkan opsi Tahun, Mapel, Guru, dan Kelas berdasarkan Unit Pendidikan
     */
    public function actionGetUnitOptions($unit_id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $unitId = (int)$unit_id;
        $guru = $this->getCurrentGuru();
        $isPrivileged = $this->isPrivilegedUser();
        $isSuperAdmin = $this->isSuperAdminUser();
        $userUnitId = $this->getUserUnitId();

        if (!$isSuperAdmin && $userUnitId !== null && $userUnitId > 0) {
            $unitId = $userUnitId;
        }

        // 1. Tahun Akademik
        $tahuns = TahunAkademik::find()->where(['unit_id' => $unitId])->orderBy(['nama_tahun' => SORT_DESC, 'id' => SORT_DESC])->all();
        $tahunOptions = [];
        $activeTahunId = null;
        foreach ($tahuns as $t) {
            $statusLabel = $t->status_aktif ? ' (Aktif)' : '';
            $tahunOptions[$t->id] = $t->nama_tahun . ($t->semester ? ' - ' . $t->semester : '') . $statusLabel;
            if ($t->status_aktif && !$activeTahunId) {
                $activeTahunId = $t->id;
            }
        }
        if (!$activeTahunId && !empty($tahuns)) {
            $activeTahunId = $tahuns[0]->id;
        }

        // 2. Mata Pelajaran
        $queryMapel = MataPelajaran::find()->where(['unit_id' => $unitId])->orderBy(['nama_mapel' => SORT_ASC]);
        if ($guru && !$isPrivileged) {
            $assignedMapelIds = Pengampu::find()->where(['guru_id' => $guru->id, 'unit_id' => $unitId])->select('mata_pelajaran_id')->distinct()->column();
            if (!empty($assignedMapelIds)) {
                $queryMapel->andWhere(['id' => $assignedMapelIds]);
            }
        }
        $mapels = $queryMapel->all();
        $mapelOptions = [];
        foreach ($mapels as $m) {
            $mapelOptions[$m->id] = $m->nama_mapel . (!empty($m->nama_kitab) ? ' (' . $m->nama_kitab . ')' : '');
        }

        // 3. Kelas
        $kelas = Kelas::find()->where(['unit_id' => $unitId])->orderBy(['nama_kelas' => SORT_ASC])->all();
        $kelasOptions = [];
        foreach ($kelas as $k) {
            $kelasOptions[$k->id] = $k->nama_kelas;
        }

        // 4. Guru Pengampu
        $guruOptions = [];
        if ($isPrivileged) {
            $gurus = Guru::find()->where(['unit_id' => $unitId, 'status_aktif' => 1])->orderBy(['nama_lengkap' => SORT_ASC])->all();
            foreach ($gurus as $g) {
                $guruOptions[$g->id] = $g->nama_lengkap;
            }
        }

        return [
            'tahuns' => $tahunOptions,
            'activeTahunId' => $activeTahunId,
            'mapels' => $mapelOptions,
            'kelas' => $kelasOptions,
            'gurus' => $guruOptions,
        ];
    }

    /**
     * Edit / Perbarui Naskah Soal
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $guru = $this->getCurrentGuru();
        $isPrivileged = $this->isPrivilegedUser();
        $isSuperAdmin = $this->isSuperAdminUser();
        $userUnitId = $this->getUserUnitId();

        // 1. Validasi kepemilikan guru
        if (!$isPrivileged && (!$guru || $model->guru_id !== $guru->id)) {
            throw new ForbiddenHttpException('Anda hanya dapat mengubah naskah soal yang Anda susun sendiri.');
        }

        // 2. Validasi unit untuk Admin Unit
        if (!$isSuperAdmin && $userUnitId !== null && (int)$model->unit_id !== (int)$userUnitId) {
            throw new ForbiddenHttpException('Akses ditolak. Anda hanya dapat mengubah naskah soal pada unit Anda.');
        }

        // 3. Naskah yang sudah disetujui kurikulum tidak boleh diubah oleh guru tanpa persetujuan
        if (!$isPrivileged && $model->status_verifikasi === SoalUjian::STATUS_DISETUJUI) {
            throw new ForbiddenHttpException('Naskah soal yang telah disetujui kurikulum tidak dapat diubah kembali. Silakan hubungi tim kurikulum.');
        }

        $oldFileSoal = $model->file_soal;
        $oldFileKunci = $model->file_kunci;
        $oldNamaAsli = $model->file_nama_asli;
        $oldUkuran = $model->file_ukuran;
        $oldStatusVerifikasi = $model->status_verifikasi;
        $oldDiverifikasiOleh = $model->diverifikasi_oleh;
        $oldDiverifikasiPada = $model->diverifikasi_pada;
        $oldCatatanRevisi = $model->catatan_revisi;
        $oldGuruId = $model->guru_id;
        $oldUnitId = $model->unit_id;

        if ($this->request->isPost && $model->load($this->request->post())) {
            // SEC-05 & SEC-26: Kunci kolom sensitif agar tidak bisa dimanipulasi via POST
            $model->file_soal = $oldFileSoal;
            $model->file_kunci = $oldFileKunci;
            $model->file_nama_asli = $oldNamaAsli;
            $model->file_ukuran = $oldUkuran;
            $model->status_verifikasi = $oldStatusVerifikasi;
            $model->diverifikasi_oleh = $oldDiverifikasiOleh;
            $model->diverifikasi_pada = $oldDiverifikasiPada;
            $model->catatan_revisi = $oldCatatanRevisi;

            if (!$isPrivileged) {
                $model->guru_id = $oldGuruId;
                $model->unit_id = $oldUnitId;
            } elseif (!$isSuperAdmin && $userUnitId !== null && $userUnitId > 0) {
                $model->unit_id = $userUnitId;
            }

            $privateDir = SecurityHelper::getPrivateStorageDir('soal-ujian', true);
            $allowedDirs = $this->getAllowedStorageDirs();
            $newSavedSoal = null;
            $newSavedKunci = null;

            $fileSoal = UploadedFile::getInstance($model, 'uploaded_file_soal');
            $valSoal = null;
            if ($fileSoal) {
                $valSoal = SecurityHelper::validateUpload(
                    $fileSoal,
                    ['pdf', 'doc', 'docx', 'xls', 'xlsx'],
                    SecurityHelper::documentMimes(),
                    15 * 1024 * 1024
                );
                if (!$valSoal['valid']) {
                    Yii::$app->session->setFlash('error', 'Berkas soal tidak valid: ' . Html::encode($valSoal['error']));
                    return $this->render('update', [
                        'model' => $model,
                        'guru' => $guru,
                        'isPrivileged' => $isPrivileged,
                        'isSuperAdmin' => $isSuperAdmin,
                    ]);
                }
            }

            $fileKunci = UploadedFile::getInstance($model, 'uploaded_file_kunci');
            $valKunci = null;
            if ($fileKunci) {
                $valKunci = SecurityHelper::validateUpload(
                    $fileKunci,
                    ['pdf', 'doc', 'docx', 'xls', 'xlsx'],
                    SecurityHelper::documentMimes(),
                    15 * 1024 * 1024
                );
                if (!$valKunci['valid']) {
                    Yii::$app->session->setFlash('error', 'Berkas kunci jawaban tidak valid: ' . Html::encode($valKunci['error']));
                    return $this->render('update', [
                        'model' => $model,
                        'guru' => $guru,
                        'isPrivileged' => $isPrivileged,
                        'isSuperAdmin' => $isSuperAdmin,
                    ]);
                }
            }

            if ($fileSoal && $valSoal) {
                $fileNameSoal = SecurityHelper::generateSafeFileName('soal_' . (int)$model->unit_id . '_' . (int)$model->guru_id, $valSoal['ext']);
                if (!$fileSoal->saveAs($privateDir . DIRECTORY_SEPARATOR . $fileNameSoal)) {
                    Yii::$app->session->setFlash('error', 'Gagal menyimpan file naskah soal baru ke penyimpanan privat.');
                    return $this->render('update', [
                        'model' => $model,
                        'guru' => $guru,
                        'isPrivileged' => $isPrivileged,
                        'isSuperAdmin' => $isSuperAdmin,
                    ]);
                }
                $newSavedSoal = $fileNameSoal;
                $model->file_soal = $fileNameSoal;
                $model->file_nama_asli = basename((string)$fileSoal->name);
                $model->file_ukuran = (int)$fileSoal->size;
            }

            if ($fileKunci && $valKunci) {
                $fileNameKunci = SecurityHelper::generateSafeFileName('kunci_' . (int)$model->unit_id . '_' . (int)$model->guru_id, $valKunci['ext']);
                if (!$fileKunci->saveAs($privateDir . DIRECTORY_SEPARATOR . $fileNameKunci)) {
                    if ($newSavedSoal !== null) {
                        SecurityHelper::safeUnlink([$privateDir], $newSavedSoal);
                    }
                    Yii::$app->session->setFlash('error', 'Gagal menyimpan file kunci jawaban baru ke penyimpanan privat.');
                    return $this->render('update', [
                        'model' => $model,
                        'guru' => $guru,
                        'isPrivileged' => $isPrivileged,
                        'isSuperAdmin' => $isSuperAdmin,
                    ]);
                }
                $newSavedKunci = $fileNameKunci;
                $model->file_kunci = $fileNameKunci;
            }

            // Jika status sebelumnya revisi dan guru mengunggah perbaikan, kembalikan ke menunggu
            if ($oldStatusVerifikasi === SoalUjian::STATUS_REVISI && !$isPrivileged) {
                $model->status_verifikasi = SoalUjian::STATUS_MENUNGGU;
            }

            if ($model->save()) {
                if ($newSavedSoal !== null && !empty($oldFileSoal)) {
                    SecurityHelper::safeUnlink($allowedDirs, $oldFileSoal);
                }
                if ($newSavedKunci !== null && !empty($oldFileKunci)) {
                    SecurityHelper::safeUnlink($allowedDirs, $oldFileKunci);
                }
                Yii::$app->session->setFlash('success', 'Naskah soal ujian berhasil diperbarui.');
                $req = Yii::$app->request;
                $viewParams = ['view', 'id' => $model->id];
                $ref = $req->get('ref', $req->post('ref'));
                if (!empty($ref)) $viewParams['ref'] = $ref;
                foreach (['unit_id', 'tahun_akademik_id', 'semester', 'jenis_ujian', 'status', 'q'] as $p) {
                    $val = $req->get($p, $req->post($p));
                    if ($val !== null && $val !== '') {
                        $viewParams[$p] = $val;
                    }
                }
                return $this->redirect($viewParams);
            }

            // Cleanup orphan uploads on failed save
            if ($newSavedSoal !== null) {
                SecurityHelper::safeUnlink([$privateDir], $newSavedSoal);
            }
            if ($newSavedKunci !== null) {
                SecurityHelper::safeUnlink([$privateDir], $newSavedKunci);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'guru' => $guru,
            'isPrivileged' => $isPrivileged,
            'isSuperAdmin' => $isSuperAdmin,
        ]);
    }

    /**
     * Verifikasi naskah soal oleh kurikulum / admin (Disetujui atau Revisi)
     */
    public function actionVerifikasi($id)
    {
        if (!$this->isPrivilegedUser()) {
            throw new ForbiddenHttpException('Hanya Kurikulum dan Administrator yang berhak memverifikasi naskah soal.');
        }

        $model = $this->findModel($id);
        $isSuperAdmin = $this->isSuperAdminUser();
        $userUnitId = $this->getUserUnitId();

        // Admin Unit hanya boleh memverifikasi naskah pada unitnya sendiri
        if (!$isSuperAdmin && $userUnitId !== null && (int)$model->unit_id !== (int)$userUnitId) {
            throw new ForbiddenHttpException('Akses ditolak. Anda hanya berhak memverifikasi naskah soal pada unit Anda.');
        }

        $status = Yii::$app->request->post('status_verifikasi');
        $catatan = Yii::$app->request->post('catatan_revisi');

        if (in_array($status, [SoalUjian::STATUS_DISETUJUI, SoalUjian::STATUS_REVISI, SoalUjian::STATUS_MENUNGGU])) {
            $model->status_verifikasi = $status;
            $model->catatan_revisi = $catatan;
            $model->diverifikasi_oleh = Yii::$app->user->id;
            $model->diverifikasi_pada = date('Y-m-d H:i:s');
            if ($model->save(false)) {
                $msg = $status === SoalUjian::STATUS_DISETUJUI ? 'Naskah soal berhasil disetujui (siap cetak / digunakan).' : 'Status verifikasi berhasil diperbarui.';
                Yii::$app->session->setFlash('success', $msg);
            } else {
                Yii::$app->session->setFlash('error', 'Gagal memperbarui status verifikasi.');
            }
        }

        $ref = Yii::$app->request->post('ref', Yii::$app->request->get('ref'));
        $submitAction = Yii::$app->request->post('submit_action');
        $unitId = Yii::$app->request->post('unit_id', Yii::$app->request->get('unit_id'));
        $tahunId = Yii::$app->request->post('tahun_akademik_id', Yii::$app->request->get('tahun_akademik_id'));
        $semester = Yii::$app->request->post('semester', Yii::$app->request->get('semester'));
        $jenisUjian = Yii::$app->request->post('jenis_ujian', Yii::$app->request->get('jenis_ujian'));
        $statusKumpul = Yii::$app->request->post('status', Yii::$app->request->get('status'));
        $keyword = Yii::$app->request->post('q', Yii::$app->request->get('q'));

        // Jika dipilih "Simpan & Kembali ke Monitoring" atau dari monitoring tanpa opsi simpan saja
        if ($submitAction === 'save_and_back' || ($ref === 'monitoring' && $submitAction !== 'save_only')) {
            $monParams = ['monitoring'];
            if ($unitId !== null && $unitId !== '') $monParams['unit_id'] = $unitId;
            if ($tahunId !== null && $tahunId !== '') $monParams['tahun_akademik_id'] = $tahunId;
            if (!empty($semester)) $monParams['semester'] = $semester;
            if (!empty($jenisUjian)) $monParams['jenis_ujian'] = $jenisUjian;
            if (!empty($statusKumpul)) $monParams['status'] = $statusKumpul;
            if (!empty($keyword)) $monParams['q'] = $keyword;
            return $this->redirect($monParams);
        }

        $viewParams = ['view', 'id' => $model->id];
        if (!empty($ref)) $viewParams['ref'] = $ref;
        if ($unitId !== null && $unitId !== '') $viewParams['unit_id'] = $unitId;
        if ($tahunId !== null && $tahunId !== '') $viewParams['tahun_akademik_id'] = $tahunId;
        if (!empty($semester)) $viewParams['semester'] = $semester;
        if (!empty($jenisUjian)) $viewParams['jenis_ujian'] = $jenisUjian;
        if (!empty($statusKumpul)) $viewParams['status'] = $statusKumpul;
        if (!empty($keyword)) $viewParams['q'] = $keyword;

        return $this->redirect($viewParams);
    }

    /**
     * Unduh file naskah soal atau kunci jawaban
     */
    public function actionDownload($id, $type = 'soal')
    {
        $model = $this->findModel($id);
        $guru = $this->getCurrentGuru();
        $isPrivileged = $this->isPrivilegedUser();
        $isSuperAdmin = $this->isSuperAdminUser();
        $userUnitId = $this->getUserUnitId();

        // 1. Guru biasa hanya boleh mengunduh berkas miliknya sendiri
        if (!$isPrivileged && (!$guru || $model->guru_id !== $guru->id)) {
            throw new ForbiddenHttpException('Anda hanya berhak mengunduh naskah soal yang Anda buat sendiri.');
        }

        // 2. Admin Unit hanya boleh mengunduh berkas pada unitnya sendiri
        if (!$isSuperAdmin && $userUnitId !== null && (int)$model->unit_id !== (int)$userUnitId) {
            throw new ForbiddenHttpException('Akses ditolak. Berkas ini berada di luar unit pendidikan Anda.');
        }

        $filePath = ($type === 'kunci') ? $model->file_kunci : $model->file_soal;

        if (empty($filePath)) {
            throw new NotFoundHttpException('File yang diminta tidak tersedia.');
        }

        $fullPath = SecurityHelper::resolveDocumentFile(
            'soal-ujian',
            $filePath,
            [Yii::getAlias('@backend/web/uploads/soal-ujian')]
        );
        if ($fullPath === null) {
            throw new NotFoundHttpException('File fisik di server tidak ditemukan.');
        }

        $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
        $rawName = ($type === 'kunci')
            ? 'KUNCI_' . $model->judul . ($ext ? '.' . $ext : '')
            : ($model->file_nama_asli ?: ('SOAL_' . $model->judul . ($ext ? '.' . $ext : '')));
        $downloadName = SecurityHelper::sanitizeDownloadFilename($rawName, basename($fullPath));

        return Yii::$app->response->sendFile($fullPath, $downloadName);
    }

    /**
     * Hapus naskah soal
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $guru = $this->getCurrentGuru();
        $isPrivileged = $this->isPrivilegedUser();
        $isSuperAdmin = $this->isSuperAdminUser();
        $userUnitId = $this->getUserUnitId();

        if (!$isPrivileged && (!$guru || $model->guru_id !== $guru->id)) {
            throw new ForbiddenHttpException('Anda tidak berhak menghapus naskah soal ini.');
        }

        if (!$isSuperAdmin && $userUnitId !== null && (int)$model->unit_id !== (int)$userUnitId) {
            throw new ForbiddenHttpException('Akses ditolak. Anda tidak berhak menghapus naskah soal di luar unit Anda.');
        }

        if (!$isPrivileged && $model->status_verifikasi === SoalUjian::STATUS_DISETUJUI) {
            throw new ForbiddenHttpException('Naskah soal yang telah disetujui kurikulum tidak dapat dihapus.');
        }

        $allowedDirs = $this->getAllowedStorageDirs();
        $oldSoal = $model->file_soal;
        $oldKunci = $model->file_kunci;

        if ($model->delete()) {
            if (!empty($oldSoal)) {
                SecurityHelper::safeUnlink($allowedDirs, $oldSoal);
            }
            if (!empty($oldKunci)) {
                SecurityHelper::safeUnlink($allowedDirs, $oldKunci);
            }
            Yii::$app->session->setFlash('success', 'Naskah soal ujian berhasil dihapus.');
        }

        $req = Yii::$app->request;
        $ref = $req->get('ref', $req->post('ref'));
        if ($ref === 'monitoring') {
            $monParams = ['monitoring'];
            foreach (['unit_id', 'tahun_akademik_id', 'semester', 'jenis_ujian', 'status', 'q'] as $p) {
                $v = $req->get($p, $req->post($p));
                if ($v !== null && $v !== '') $monParams[$p] = $v;
            }
            return $this->redirect($monParams);
        }

        return $this->redirect(['index']);
    }

    /**
     * API JSON untuk mengambil mata pelajaran berdasarkan Guru yang dipilih
     */
    public function actionGetGuruMapel($guru_id, $unit_id = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $guru = $this->getCurrentGuru();
        $isPrivileged = $this->isPrivilegedUser();
        $isSuperAdmin = $this->isSuperAdminUser();
        $userUnitId = $this->getUserUnitId();

        $targetGuruId = (!$isPrivileged && $guru) ? (int)$guru->id : (int)$guru_id;
        $targetUnitId = (!$isSuperAdmin && $userUnitId !== null && $userUnitId > 0) ? $userUnitId : (!empty($unit_id) ? (int)$unit_id : null);

        $query = Pengampu::find()->where(['guru_id' => $targetGuruId]);
        if (!empty($targetUnitId)) {
            $query->andWhere(['unit_id' => $targetUnitId]);
        }
        $mapelIds = $query->select('mata_pelajaran_id')->distinct()->column();
        $mapels = MataPelajaran::find()->where(['id' => $mapelIds])->orderBy(['nama_mapel' => SORT_ASC])->all();
        $data = [];
        foreach ($mapels as $m) {
            $data[] = ['id' => $m->id, 'nama' => $m->nama_mapel . (!empty($m->nama_kitab) ? ' (' . $m->nama_kitab . ')' : '')];
        }
        return ['status' => 'success', 'data' => $data];
    }

    /**
     * API JSON untuk mengambil mata pelajaran berdasarkan Unit yang dipilih
     */
    public function actionGetUnitMapel($unit_id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $isSuperAdmin = $this->isSuperAdminUser();
        $userUnitId = $this->getUserUnitId();
        $targetUnitId = (!$isSuperAdmin && $userUnitId !== null && $userUnitId > 0) ? $userUnitId : (int)$unit_id;

        $mapels = MataPelajaran::find()->where(['unit_id' => $targetUnitId])->orderBy(['nama_mapel' => SORT_ASC])->all();
        $data = [];
        foreach ($mapels as $m) {
            $data[] = ['id' => $m->id, 'nama' => $m->nama_mapel . (!empty($m->nama_kitab) ? ' (' . $m->nama_kitab . ')' : '')];
        }
        return ['status' => 'success', 'data' => $data];
    }

    /**
     * Helper untuk memuat model SoalUjian
     */
    protected function findModel($id)
    {
        if (($model = SoalUjian::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Naskah soal yang dicari tidak ditemukan.');
    }
}

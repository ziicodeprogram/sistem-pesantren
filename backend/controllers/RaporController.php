<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use common\models\Santri;
use common\models\Kelas;
use common\models\TahunAkademik;
use common\models\Nilai;
use common\models\KelasSantri;
use common\models\Guru;
use common\models\User;

class RaporController extends Controller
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
                    'set-naik-kelas' => ['POST'],
                ],
            ],
        ];
    }

    protected function isGlobalAdmin(): bool
    {
        $user = Yii::$app->user->identity;
        return $user && ($user->isSuperAdmin() || $user->isPengasuh());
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

    protected function getScopedUnitId(): ?int
    {
        if ($this->isGlobalAdmin()) {
            return null;
        }
        $user = Yii::$app->user->identity;
        if (!$user) {
            return -1;
        }
        if ($user->isUnitAdmin() || $user->isKepala()) {
            $u = $user->getMappedUnitId();
            return ($u !== null && $u > 0) ? (int)$u : -1;
        }
        return -1;
    }

    /**
     * Daftar ID kelas di mana guru login menjabat sebagai Wali Kelas.
     */
    protected function getWaliKelasIds(): array
    {
        $guru = $this->getCurrentGuru();
        if (!$guru) {
            return [];
        }
        $schema = Yii::$app->db->getTableSchema('kelas');
        $cond = ['or', ['guru_id' => $guru->id]];
        if ($schema && isset($schema->columns['wali_kelas_id'])) {
            $cond[] = ['wali_kelas_id' => $guru->id];
        }
        return array_map('intval', Kelas::find()->select('id')->where($cond)->column());
    }

    /**
     * Validasi kepemilikan unit atau wali kelas terhadap data santri.
     */
    protected function canAccessSantri(Santri $santri, ?string $jenis = null): bool
    {
        $user = Yii::$app->user->identity;
        if (!$user) {
            return false;
        }
        if ($this->isGlobalAdmin()) {
            return true;
        }

        $pesantrenUnitId = User::resolvePesantrenUnitId();

        if ($user->isUnitAdmin() || $user->isKepala()) {
            $unitId = $this->getScopedUnitId();
            if ($unitId <= 0) {
                return false;
            }
            if ($unitId === $pesantrenUnitId) {
                if ((int)$santri->unit_id === $unitId || !empty($santri->kelas_madin_id)) {
                    return true;
                }
                return false;
            }
            return (int)$santri->unit_id === $unitId;
        }

        if ($user->isGuru()) {
            $waliKelasIds = $this->getWaliKelasIds();
            if (empty($waliKelasIds)) {
                return false;
            }
            if ($jenis === 'madin') {
                return !empty($santri->kelas_madin_id) && in_array((int)$santri->kelas_madin_id, $waliKelasIds, true);
            }
            if ($jenis === 'formal') {
                return !empty($santri->kelas_id) && in_array((int)$santri->kelas_id, $waliKelasIds, true);
            }
            return (!empty($santri->kelas_id) && in_array((int)$santri->kelas_id, $waliKelasIds, true))
                || (!empty($santri->kelas_madin_id) && in_array((int)$santri->kelas_madin_id, $waliKelasIds, true));
        }

        return false;
    }

    /**
     * Terapkan pembatasan scope unit / wali kelas pada query Santri.
     */
    protected function applySantriScope($query): void
    {
        if ($this->isGlobalAdmin()) {
            return;
        }
        $user = Yii::$app->user->identity;
        $pesantrenUnitId = User::resolvePesantrenUnitId();

        if ($user && ($user->isUnitAdmin() || $user->isKepala())) {
            $unitId = $this->getScopedUnitId();
            if ($unitId <= 0) {
                $query->andWhere('0=1');
            } elseif ($unitId === $pesantrenUnitId) {
                $query->andWhere(['or', ['unit_id' => $unitId], ['is not', 'kelas_madin_id', null]]);
            } else {
                $query->andWhere(['unit_id' => $unitId]);
            }
            return;
        }

        if ($user && $user->isGuru()) {
            $waliKelasIds = $this->getWaliKelasIds();
            if (empty($waliKelasIds)) {
                $query->andWhere('0=1');
            } else {
                $query->andWhere(['or', ['in', 'kelas_id', $waliKelasIds], ['in', 'kelas_madin_id', $waliKelasIds]]);
            }
            return;
        }

        $query->andWhere('0=1');
    }

    /**
     * Halaman Utama Pusat Cetak & Manajemen Rapor
     */
    public function actionIndex()
    {
        $request = Yii::$app->request;
        $q = trim((string)$request->get('q', ''));
        $kelasId = $request->get('kelas_id', '');
        $kelasMadinId = $request->get('kelas_madin_id', '');
        $angkatan = $request->get('angkatan', '');
        $statusTipe = $request->get('status_tipe', '');

        $query = Santri::find()->where(['status_aktif' => 1]);
        $this->applySantriScope($query);

        if (!empty($q)) {
            $query->andWhere(['or',
                ['ilike', 'nama_lengkap', $q],
                ['ilike', 'nis', $q],
                ['ilike', 'nisn', $q]
            ]);
        }

        if (!empty($kelasId)) {
            $query->andWhere(['kelas_id' => (int)$kelasId]);
        }

        if (!empty($kelasMadinId)) {
            $query->andWhere(['kelas_madin_id' => (int)$kelasMadinId]);
        }

        if (!empty($angkatan) && is_numeric($angkatan)) {
            $query->andWhere(['EXTRACT(YEAR FROM tanggal_masuk)' => (int)$angkatan]);
        }

        if ($statusTipe === 'hanya_mondok') {
            $query->andWhere(['or', ['unit_id' => null], ['kelas_id' => null], ['status_santri' => 'Hanya Mondok']]);
        } elseif ($statusTipe === 'hanya_sekolah') {
            $query->andWhere(['or', ['status_mukim' => 'Non-Mukim'], ['kelas_madin_id' => null], ['status_santri' => 'Hanya Sekolah']]);
        } elseif ($statusTipe === 'sekolah_mondok') {
            $query->andWhere(['is not', 'kelas_id', null])
                  ->andWhere(['is not', 'unit_id', null])
                  ->andWhere(['or', ['is', 'status_mukim', null], ['!=', 'status_mukim', 'Non-Mukim']])
                  ->andWhere(['is not', 'kelas_madin_id', null])
                  ->andWhere(['or', ['!=', 'status_santri', 'Hanya Mondok'], ['status_santri' => null]])
                  ->andWhere(['or', ['!=', 'status_santri', 'Hanya Sekolah'], ['status_santri' => null]]);
        }

        $query->orderBy(['nama_lengkap' => SORT_ASC]);

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 50],
        ]);

        $pesantrenUnitId = User::resolvePesantrenUnitId();
        $user = Yii::$app->user->identity;
        $kelasFormalQuery = Kelas::find()->where(['!=', 'unit_id', $pesantrenUnitId])->orderBy(['nama_kelas' => SORT_ASC]);
        $kelasMadinQuery = Kelas::find()->where(['unit_id' => $pesantrenUnitId])->orderBy(['nama_kelas' => SORT_ASC]);

        if (!$this->isGlobalAdmin()) {
            if ($user && ($user->isUnitAdmin() || $user->isKepala())) {
                $uid = $this->getScopedUnitId();
                $kelasFormalQuery->andWhere(['unit_id' => $uid]);
                $kelasMadinQuery->andWhere(['unit_id' => $uid]);
            } elseif ($user && $user->isGuru()) {
                $waliIds = $this->getWaliKelasIds();
                $kelasFormalQuery->andWhere(['in', 'id', $waliIds ?: [0]]);
                $kelasMadinQuery->andWhere(['in', 'id', $waliIds ?: [0]]);
            }
        }

        $listKelasFormal = ArrayHelper::map($kelasFormalQuery->all(), 'id', 'nama_kelas');
        $listKelasMadin = ArrayHelper::map($kelasMadinQuery->all(), 'id', 'nama_kelas');
        
        $listAngkatan = (new \yii\db\Query())
            ->select(new \yii\db\Expression("DISTINCT EXTRACT(YEAR FROM tanggal_masuk)::integer as tahun"))
            ->from('santri')
            ->where(['not', ['tanggal_masuk' => null]])
            ->orderBy(['tahun' => SORT_DESC])
            ->column();

        if (empty($listAngkatan)) {
            $currYear = (int)date('Y');
            $listAngkatan = range($currYear, $currYear - 5);
        }

        return $this->render('index', [
            'searchModel' => null, 
            'dataProvider' => $dataProvider,
            'listKelasFormal' => $listKelasFormal,
            'listKelasMadin' => $listKelasMadin,
            'listAngkatan' => $listAngkatan,
            'filterParams' => [
                'q' => $q,
                'kelas_id' => $kelasId,
                'kelas_madin_id' => $kelasMadinId,
                'angkatan' => $angkatan,
                'status_tipe' => $statusTipe,
            ],
        ]);
    }

    /**
     * AJAX UNTUK CENTANG KENAIKAN KELAS LANGSUNG DI TABEL
     */
    public function actionSetNaikKelas()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $id = (int)Yii::$app->request->post('id', 0);
        $rawStatus = Yii::$app->request->post('status');

        if ($id <= 0 || !in_array((string)$rawStatus, ['0', '1'], true)) {
            return ['success' => false, 'message' => 'Parameter status kenaikan kelas tidak valid.'];
        }
        $status = (int)$rawStatus;

        $santri = Santri::findOne($id);
        if (!$santri) {
            return ['success' => false, 'message' => 'Data santri tidak ditemukan.'];
        }
        if (!$this->canAccessSantri($santri)) {
            throw new ForbiddenHttpException('Anda tidak memiliki izin mengubah status kenaikan kelas santri ini.');
        }

        $updated = $santri->updateAttributes(['is_naik_kelas' => $status]);
        return ['success' => ($updated !== false)];
    }

    /**
     * Preload nilai & ranking seluruh kelas dalam satu batch O(N) untuk cetak masal.
     *
     * @param Santri[] $daftarSantri
     * @param string $jenis 'formal'|'madin'
     * @param string|null $smt
     * @param int|null $tahunAkademikId
     * @return array
     */
    public function preloadBatchClassNilai(array $daftarSantri, string $jenis, ?string $smt, ?int $tahunAkademikId = null): array
    {
        if (empty($daftarSantri)) {
            return [];
        }
        $tahunAktif = $tahunAkademikId
            ? TahunAkademik::findOne($tahunAkademikId)
            : TahunAkademik::find()->where(['status_aktif' => 1])->one();
        $taId = $tahunAktif ? (int)$tahunAktif->id : null;
        if ($smt === null) {
            $smt = $tahunAktif ? $tahunAktif->semester : 'Ganjil';
        }
        $pesantrenUnitId = User::resolvePesantrenUnitId();

        // Kumpulkan semua kelas unik dari daftar santri
        $kelasIds = [];
        foreach ($daftarSantri as $s) {
            $kid = ($jenis === 'madin') ? ($s->kelas_madin_id ?: $s->kelas_id) : $s->kelas_id;
            if (!empty($kid)) {
                $kelasIds[(int)$kid] = (int)$kid;
            }
        }
        if (empty($kelasIds)) {
            return [];
        }

        $kelasMap = Kelas::find()->with(['unit'])->where(['id' => array_values($kelasIds)])->indexBy('id')->all();

        // Kumpulkan seluruh teman sekelas per kelas dalam 1 query
        $colKelas = ($jenis === 'madin') ? 'kelas_madin_id' : 'kelas_id';
        $allClassmates = Santri::find()
            ->select(['id', $colKelas])
            ->where([$colKelas => array_values($kelasIds), 'status_aktif' => 1])
            ->asArray()
            ->all();

        $classmateByKelas = [];
        $allSantriIds = [];
        foreach ($allClassmates as $row) {
            $kid = (int)$row[$colKelas];
            $sid = (int)$row['id'];
            $classmateByKelas[$kid][] = $sid;
            $allSantriIds[$sid] = $sid;
        }
        foreach ($daftarSantri as $s) {
            $kid = (int)(($jenis === 'madin') ? ($s->kelas_madin_id ?: $s->kelas_id) : $s->kelas_id);
            if ($kid > 0) {
                $classmateByKelas[$kid][] = (int)$s->id;
                $allSantriIds[(int)$s->id] = (int)$s->id;
            }
        }

        // Ambil seluruh nilai dalam 1 query batch
        $nilaiQuery = Nilai::find()
            ->joinWith(['pengampu', 'pengampu.mataPelajaran'])
            ->where(['in', 'nilai.santri_id', array_values($allSantriIds)]);
        if ($smt) {
            $nilaiQuery->andWhere(['pengampu.semester' => $smt]);
        }
        if ($taId) {
            $nilaiQuery->andWhere(['pengampu.tahun_akademik_id' => $taId]);
        }
        $allNilaiRows = $nilaiQuery->all();

        // Kelompokkan nilai per (unit_id, santri_id)
        $nilaiByUnitAndSantri = [];
        foreach ($allNilaiRows as $nr) {
            $uId = ($nr->pengampu && $nr->pengampu->unit_id) ? (int)$nr->pengampu->unit_id : 0;
            $nilaiByUnitAndSantri[$uId][(int)$nr->santri_id][] = $nr;
        }

        // Hitung ranking per kelas sekali saja O(N log N)
        $result = [];
        foreach ($kelasIds as $kid) {
            $kelasObj = $kelasMap[$kid] ?? null;
            $uId = ($jenis === 'madin')
                ? (($kelasObj && $kelasObj->unit_id) ? (int)$kelasObj->unit_id : $pesantrenUnitId)
                : (($kelasObj && $kelasObj->unit_id) ? (int)$kelasObj->unit_id : 0);

            $members = array_values(array_unique($classmateByKelas[$kid] ?? []));
            $rekapSkor = [];
            foreach ($members as $mid) {
                $total = 0.0;
                foreach (($nilaiByUnitAndSantri[$uId][$mid] ?? []) as $nr) {
                    $total += (float)$nr->nilai_akhir;
                }
                $rekapSkor[$mid] = $total;
            }
            arsort($rekapSkor);

            $rankMap = [];
            $pos = 1;
            $prevScore = null;
            $actualRank = 1;
            foreach ($rekapSkor as $mid => $score) {
                if ($prevScore !== null && $score < $prevScore) {
                    $actualRank = $pos;
                }
                $rankMap[$mid] = $actualRank;
                $prevScore = $score;
                $pos++;
            }

            $result[$kid] = [
                'kelas' => $kelasObj,
                'unit_id' => $uId,
                'total_siswa' => count($members),
                'rankings' => $rankMap,
                'nilai_by_santri' => $nilaiByUnitAndSantri[$uId] ?? [],
            ];
        }

        return $result;
    }

    /**
     * Helper Penyusun Data Rapor Santri (Formal & Madin)
     */
    public function prepareRaporData($santri, $dokumen = 'rapor', $smt = null, $jenis = 'formal', $kelas_id = null, $preloadedClassNilai = null, $tahunAkademikId = null)
    {
        // 1. Tarik Tahun Akademik (pilihan atau aktif)
        $reqTaId = $tahunAkademikId ?: Yii::$app->request->get('tahun_akademik_id');
        $tahunAktif = (!empty($reqTaId) && is_numeric($reqTaId))
            ? TahunAkademik::findOne((int)$reqTaId)
            : null;
        if (!$tahunAktif) {
            $tahunAktif = TahunAkademik::find()->where(['status_aktif' => 1])->one();
        }
        $taId = $tahunAktif ? (int)$tahunAktif->id : null;
        $namaTahun = $tahunAktif ? $tahunAktif->nama_tahun : date('Y') . '/' . (date('Y') + 1);
        if ($smt == null) {
            $smt = $tahunAktif ? $tahunAktif->semester : 'Ganjil';
        }

        // Validasi kelas_id eksplisit: harus cocok dengan kelas_id atau kelas_madin_id santri!
        if ($kelas_id !== null && $kelas_id !== '') {
            $kelasIdInt = (int)$kelas_id;
            $validFormal = !empty($santri->kelas_id) && (int)$santri->kelas_id === $kelasIdInt;
            $validMadin  = !empty($santri->kelas_madin_id) && (int)$santri->kelas_madin_id === $kelasIdInt;
            if (!$validFormal && !$validMadin) {
                throw new ForbiddenHttpException('Parameter kelas tidak sesuai dengan kelas terdaftar santri.');
            }
            $kelas_id = $kelasIdInt;
        }

        $pesantrenUnitId = User::resolvePesantrenUnitId();

        // 2. Pembelah jalur (Madin vs Formal)
        if ($jenis === 'madin') {
            $fileView = 'cetak-rapor-madin'; 
            $unitIdSiswa = $pesantrenUnitId;
            if ($kelas_id == null) {
                $kelas_id = $santri->kelas_madin_id ?: $santri->kelas_id;
            }
            $kelasCetak = ($preloadedClassNilai !== null && isset($preloadedClassNilai[(int)$kelas_id]['kelas']))
                ? $preloadedClassNilai[(int)$kelas_id]['kelas']
                : Kelas::find()->with(['unit'])->where(['id' => $kelas_id])->one();
            if ($kelasCetak && $kelasCetak->unit_id) {
                $unitIdSiswa = (int)$kelasCetak->unit_id;
            }
        } else {
            $fileView = 'cetak'; // File cetak formal
            if ($kelas_id == null) {
                $kelas_id = $santri->kelas_id;
            }
            $kelasCetak = ($preloadedClassNilai !== null && isset($preloadedClassNilai[(int)$kelas_id]['kelas']))
                ? $preloadedClassNilai[(int)$kelas_id]['kelas']
                : Kelas::find()->with(['unit'])->where(['id' => $kelas_id])->one();
            $unitIdSiswa = $kelasCetak ? (int)$kelasCetak->unit_id : ($santri->unit_id ? (int)$santri->unit_id : null);
        }

        // 3 & 4. Tarik Nilai & Ranking (gunakan cache preloaded batch O(N) jika tersedia)
        $ranking = '-';
        $totalSiswaKelas = 0;

        if ($preloadedClassNilai !== null && $kelasCetak && isset($preloadedClassNilai[(int)$kelasCetak->id])) {
            $bucket = $preloadedClassNilai[(int)$kelasCetak->id];
            $daftarNilai = $bucket['nilai_by_santri'][(int)$santri->id] ?? [];
            $totalSiswaKelas = (int)($bucket['total_siswa'] ?? 0);
            $ranking = $bucket['rankings'][(int)$santri->id] ?? '-';
        } else {
            $nilaiSantriQuery = Nilai::find()
                ->joinWith(['pengampu', 'pengampu.mataPelajaran'])
                ->where(['nilai.santri_id' => $santri->id]);
            if ($unitIdSiswa) {
                $nilaiSantriQuery->andWhere(['pengampu.unit_id' => $unitIdSiswa]);
            }
            if ($smt) {
                $nilaiSantriQuery->andWhere(['pengampu.semester' => $smt]);
            }
            if ($taId) {
                $nilaiSantriQuery->andWhere(['pengampu.tahun_akademik_id' => $taId]);
            }
            $daftarNilai = $nilaiSantriQuery->all();

            if ($kelasCetak) {
                $targetKelasId = $kelasCetak->id;
                if ($jenis === 'madin') {
                    $classmateIds = Santri::find()
                        ->select('id')
                        ->where(['kelas_madin_id' => $targetKelasId, 'status_aktif' => 1])
                        ->column();
                    if (empty($classmateIds)) {
                        $classmateIds = KelasSantri::find()
                            ->select('santri_id')
                            ->where(['kelas_id' => $targetKelasId])
                            ->column();
                    }
                    if (empty($classmateIds)) {
                        $classmateIds = Santri::find()
                            ->select('id')
                            ->where(['kelas_id' => $targetKelasId, 'status_aktif' => 1])
                            ->column();
                    }
                } else {
                    $classmateIds = Santri::find()
                        ->select('id')
                        ->where(['kelas_id' => $targetKelasId, 'status_aktif' => 1])
                        ->column();
                }

                if (!in_array($santri->id, $classmateIds)) {
                    $classmateIds[] = $santri->id;
                }
                $classmateIds = array_unique($classmateIds);
                $totalSiswaKelas = count($classmateIds);

                if ($totalSiswaKelas > 0) {
                    $nilaiQuery = Nilai::find()
                        ->joinWith(['pengampu'])
                        ->where(['in', 'nilai.santri_id', $classmateIds]);
                    if ($unitIdSiswa) {
                        $nilaiQuery->andWhere(['pengampu.unit_id' => $unitIdSiswa]);
                    }
                    if ($smt) {
                        $nilaiQuery->andWhere(['pengampu.semester' => $smt]);
                    }
                    if ($taId) {
                        $nilaiQuery->andWhere(['pengampu.tahun_akademik_id' => $taId]);
                    }
                    
                    $semuaNilai = $nilaiQuery->all();
                    $rekapSkor = [];
                    foreach ($classmateIds as $cId) {
                        $rekapSkor[$cId] = 0.0;
                    }
                    foreach ($semuaNilai as $nRow) {
                        $rekapSkor[$nRow->santri_id] = ($rekapSkor[$nRow->santri_id] ?? 0.0) + (float)$nRow->nilai_akhir;
                    }
                    arsort($rekapSkor);

                    $pos = 1;
                    $prevScore = null;
                    $actualRank = 1;
                    foreach ($rekapSkor as $cId => $score) {
                        if ($prevScore !== null && $score < $prevScore) {
                            $actualRank = $pos;
                        }
                        if ($cId == $santri->id) {
                            $ranking = $actualRank;
                            break;
                        }
                        $prevScore = $score;
                        $pos++;
                    }
                }
            }
        }

        // 5. Tarik Ekstra, Prestasi, Kehadiran & Catatan Wali (BUG-18: real DB data + filter tahun akademik berjalan)
        $prestasi = (new \yii\db\Query())
            ->from('prestasi_siswa')
            ->where(['santri_id' => $santri->id])
            ->all();

        $kehadiran = [
            'S' => (int)($santri->sakit ?? 0),
            'I' => (int)($santri->izin ?? 0),
            'A' => (int)($santri->alpa ?? 0),
        ];

        // Rentang tanggal tahun akademik berjalan untuk fallback presensi
        $taStartYear = Santri::extractStartYear((string)$namaTahun, (int)date('Y'));
        $taStartDt = $taStartYear . '-07-01 00:00:00';
        $taEndDt   = ($taStartYear + 1) . '-06-30 23:59:59';

        try {
            $presensiRows = (new \yii\db\Query())
                ->select(['status_kehadiran', 'COUNT(*) AS total'])
                ->from('presensi')
                ->where(['santri_id' => $santri->id])
                ->andWhere(['in', 'status_kehadiran', ['S', 'Sakit', 'I', 'Izin', 'A', 'Alpa', 'Alfa']])
                ->andWhere(['>=', 'waktu_scan', $taStartDt])
                ->andWhere(['<=', 'waktu_scan', $taEndDt])
                ->groupBy('status_kehadiran')
                ->all();
            if (!empty($presensiRows)) {
                $dbKehadiran = ['S' => 0, 'I' => 0, 'A' => 0];
                foreach ($presensiRows as $pr) {
                    $st = strtolower(trim((string)$pr['status_kehadiran']));
                    $cnt = (int)$pr['total'];
                    if (in_array($st, ['s', 'sakit'], true)) {
                        $dbKehadiran['S'] += $cnt;
                    } elseif (in_array($st, ['i', 'izin'], true)) {
                        $dbKehadiran['I'] += $cnt;
                    } elseif (in_array($st, ['a', 'alpa', 'alfa'], true)) {
                        $dbKehadiran['A'] += $cnt;
                    }
                }
                if ($kehadiran['S'] === 0 && $kehadiran['I'] === 0 && $kehadiran['A'] === 0) {
                    $kehadiran = $dbKehadiran;
                }
            }
        } catch (\Throwable $e) {
            Yii::warning('Gagal memuat rekap presensi rapor: ' . $e->getMessage(), __METHOD__);
        }

        $catatan = ($jenis === 'madin')
            ? (!empty($santri->madin_catatan) ? $santri->madin_catatan : (!empty($santri->catatan_wali) ? $santri->catatan_wali : '-'))
            : (!empty($santri->catatan_wali) ? $santri->catatan_wali : '-');

        $ekstra = [];
        try {
            $ekstra = (new \yii\db\Query())
                ->select(['ne.nilai', 'ne.keterangan', 'ne.keterangan as ket', 'me.nama_ekstra', 'me.nama_ekstra as nama'])
                ->from('nilai_ekstra ne')
                ->leftJoin('master_ekstra me', 'me.id = ne.ekstra_id')
                ->where(['ne.santri_id' => $santri->id])
                ->all();
        } catch (\Throwable $e) {
            Yii::warning('Gagal memuat nilai ekstra rapor: ' . $e->getMessage(), __METHOD__);
        }

        return [
            'fileView' => $fileView,
            'params' => [
                'dokumen' => $dokumen,      // sampul / identitas / rapor / semua
                'jenis' => $jenis,          // madin / formal
                'santri' => $santri,
                'kelasCetak' => $kelasCetak, 
                'semester' => $smt,         
                'tahun' => $namaTahun,
                'daftarNilai' => $daftarNilai,
                'ekstra' => $ekstra,
                'prestasi' => $prestasi,
                'kehadiran' => $kehadiran,
                'catatan' => $catatan,
                'ranking' => $ranking,
                'totalSiswaKelas' => $totalSiswaKelas
            ]
        ];
    }

    /**
     * MESIN CETAK RAPOR TUNGGAL TERPADU (MADIN & SEKOLAH FORMAL)
     */
    public function actionCetak($id, $dokumen = 'rapor', $smt = null, $jenis = 'formal', $kelas_id = null)
    {
        $santri = Santri::findOne((int)$id);
        if (!$santri) {
            throw new NotFoundHttpException('Data santri tidak ditemukan.');
        }
        if (!$this->canAccessSantri($santri, $jenis)) {
            throw new ForbiddenHttpException('Anda tidak memiliki izin mencetak rapor santri ini.');
        }

        $data = $this->prepareRaporData($santri, $dokumen, $smt, $jenis, $kelas_id);
        return $this->renderPartial($data['fileView'], $data['params']);
    }

    /**
     * Shortcut Cetak Rapor Madin
     */
    public function actionCetakMadin($id, $dokumen = 'rapor', $smt = null, $kelas_id = null)
    {
        return $this->actionCetak($id, $dokumen, $smt, 'madin', $kelas_id);
    }

    /**
     * MESIN CETAK RAPOR MASAL (BATCH PRINTING) PER KELAS ATAU PER ANGKATAN
     */
    public function actionCetakMasal()
    {
        $request = Yii::$app->request;
        $jenis = $request->get('jenis', $request->post('jenis', 'formal')); // formal | madin
        $dokumen = $request->get('dokumen', $request->post('dokumen', 'rapor')); // rapor | sampul | identitas | semua
        $smt = $request->get('smt', $request->post('smt', null));
        $filterType = $request->get('filter_type', $request->post('filter_type', 'kelas')); // kelas | angkatan | selected
        $kelasId = $request->get('kelas_id', $request->post('kelas_id', null));
        $angkatan = $request->get('angkatan', $request->post('angkatan', null));
        $selectedIds = $request->get('selected_ids', $request->post('selected_ids', ''));

        // Fallback jika kelas_id dikirim via kelas_id_formal atau kelas_id_madin
        if (empty($kelasId)) {
            if ($jenis === 'madin') {
                $kelasId = $request->get('kelas_id_madin', $request->post('kelas_id_madin', null));
            } else {
                $kelasId = $request->get('kelas_id_formal', $request->post('kelas_id_formal', null));
            }
        }

        $tahunAktif = TahunAkademik::find()->where(['status_aktif' => 1])->one();
        if ($smt == null) {
            $smt = $tahunAktif ? $tahunAktif->semester : 'Ganjil';
        }

        $query = Santri::find()->where(['status_aktif' => 1]);
        $this->applySantriScope($query);
        $infoFilter = '';

        if ($filterType === 'kelas') {
            if (!empty($kelasId)) {
                $kelasIdInt = (int)$kelasId;
                $kelasModel = Kelas::findOne($kelasIdInt);
                if ($kelasModel && !$this->isGlobalAdmin()) {
                    $user = Yii::$app->user->identity;
                    if ($user && ($user->isUnitAdmin() || $user->isKepala())) {
                        $uid = $this->getScopedUnitId();
                        if ((int)$kelasModel->unit_id !== $uid) {
                            throw new ForbiddenHttpException('Anda tidak berhak mencetak rapor kelas di luar unit Anda.');
                        }
                    } elseif ($user && $user->isGuru()) {
                        if (!in_array($kelasIdInt, $this->getWaliKelasIds(), true)) {
                            throw new ForbiddenHttpException('Anda hanya berhak mencetak rapor kelas perwalian Anda.');
                        }
                    }
                }
                $namaKelas = $kelasModel ? $kelasModel->nama_kelas : '#' . $kelasIdInt;
                if ($jenis === 'madin') {
                    $query->andWhere(['kelas_madin_id' => $kelasIdInt]);
                    $infoFilter = 'Kelas Madin: ' . $namaKelas;
                } else {
                    $query->andWhere(['kelas_id' => $kelasIdInt]);
                    $infoFilter = 'Kelas Formal: ' . $namaKelas;
                }
            } else {
                $infoFilter = 'Semua Kelas ' . ($jenis === 'madin' ? 'Madin' : 'Formal');
                if ($jenis === 'madin') {
                    $query->andWhere(['is not', 'kelas_madin_id', null]);
                } else {
                    $query->andWhere(['is not', 'kelas_id', null]);
                }
            }
        } elseif ($filterType === 'angkatan') {
            if (!empty($angkatan) && is_numeric($angkatan)) {
                $query->andWhere(['EXTRACT(YEAR FROM tanggal_masuk)' => (int)$angkatan]);
                $infoFilter = 'Angkatan: ' . (int)$angkatan;
            } else {
                $infoFilter = 'Semua Angkatan';
            }
        } elseif ($filterType === 'selected' && !empty($selectedIds)) {
            $ids = is_array($selectedIds) ? $selectedIds : explode(',', (string)$selectedIds);
            $ids = array_filter(array_map('intval', $ids));
            if (!empty($ids)) {
                $query->andWhere(['in', 'id', $ids]);
                $infoFilter = count($ids) . ' Santri Terpilih';
            }
        }

        // 🌟 Saring santri berdasarkan jenis rapor:
        // Jika mencetak Rapor Formal: Santri Hanya Mondok TIDAK BOLEH IKUT
        if ($jenis === 'formal') {
            $query->andWhere(['is not', 'kelas_id', null])
                  ->andWhere(['is not', 'unit_id', null])
                  ->andWhere(['or', ['!=', 'status_santri', 'Hanya Mondok'], ['status_santri' => null]]);
        }
        // Jika mencetak Rapor Madin: Santri Hanya Sekolah (Non-Mukim) TIDAK BOLEH IKUT
        if ($jenis === 'madin') {
            $query->andWhere(['is not', 'kelas_madin_id', null])
                  ->andWhere(['or', ['is', 'status_mukim', null], ['!=', 'status_mukim', 'Non-Mukim']])
                  ->andWhere(['or', ['!=', 'status_santri', 'Hanya Sekolah'], ['status_santri' => null]]);
        }

        $daftarSantri = $query->orderBy(['nama_lengkap' => SORT_ASC])->all();

        if (empty($daftarSantri)) {
            return "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Tidak Ada Data Santri</title>
            <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css'>
            <style>
                body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f8fafc; padding: 50px 20px; text-align: center; }
                .box { max-width: 600px; margin: 0 auto; background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border-top: 5px solid #e11d48; }
                h2 { color: #be123c; margin-top: 0; }
                p { color: #475569; font-size: 15px; line-height: 1.6; }
                .btn { display: inline-block; margin-top: 20px; padding: 10px 24px; background: #334155; color: #fff; border-radius: 6px; text-decoration: none; font-weight: bold; cursor: pointer; border: none; }
            </style>
            </head><body>
            <div class='box'>
                <h2><i class='fas fa-exclamation-triangle'></i> Tidak Ada Santri Ditemukan</h2>
                <p>Tidak ada santri yang dapat dicetak dengan kriteria filter: <strong>" . Html::encode($infoFilter) . "</strong>.<br>
                Sistem secara presisi memfilter santri: Santri yang berstatus <em>Hanya Mondok</em> tidak memiliki rapor sekolah formal, dan santri yang berstatus <em>Hanya Sekolah (Non-Mukim)</em> tidak memiliki rapor madin.</p>
                <button class='btn' onclick='window.close()'><i class='fas fa-times'></i> Tutup Halaman Ini</button>
            </div></body></html>";
        }

        $tahunAkademikId = $request->get('tahun_akademik_id', $request->post('tahun_akademik_id', null));
        $taIdInt = (!empty($tahunAkademikId) && is_numeric($tahunAkademikId)) ? (int)$tahunAkademikId : null;
        $preloadedClassNilai = $this->preloadBatchClassNilai($daftarSantri, $jenis, $smt, $taIdInt);

        return $this->renderPartial('cetak-masal', [
            'daftarSantri' => $daftarSantri,
            'jenis' => $jenis,
            'dokumen' => $dokumen,
            'smt' => $smt,
            'infoFilter' => $infoFilter,
            'controller' => $this,
            'preloadedClassNilai' => $preloadedClassNilai,
            'tahunAkademikId' => $taIdInt,
        ]);
    }
}
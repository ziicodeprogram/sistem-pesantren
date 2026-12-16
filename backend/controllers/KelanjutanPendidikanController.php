<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use common\models\User;
use common\models\Santri;
use common\models\UnitPendidikan;
use common\models\Kelas;
use common\models\TahunAkademik;
use common\models\SantriRiwayatPendidikan;
use common\models\KelanjutanPendidikan;
use common\services\KelanjutanPendidikanService;

/**
 * KelanjutanPendidikanController
 * Mengelola seluruh proses Kelanjutan Pendidikan Santri dalam SATU HALAMAN terpadu
 * tanpa menggandakan identitas santri dan menjaga seluruh riwayat pendidikan.
 */
class KelanjutanPendidikanController extends Controller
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
                            return KelanjutanPendidikanService::canManage();
                        },
                    ],
                ],
                'denyCallback' => function () {
                    throw new ForbiddenHttpException('Akses Ditolak: Anda tidak memiliki kewenangan mengelola Kelanjutan Pendidikan Santri.');
                },
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'proses'     => ['POST'],
                    'konfirmasi' => ['POST'],
                ],
            ],
        ];
    }

    public function beforeAction($action)
    {
        if (Yii::$app->user->isGuest || !KelanjutanPendidikanService::canManage()) {
            throw new ForbiddenHttpException('Akses Ditolak: Anda tidak memiliki kewenangan mengelola Kelanjutan Pendidikan Santri.');
        }
        return parent::beforeAction($action);
    }

    /**
     * Satu halaman terpadu: Statistik, Tab, Filter, Tabel Santri, dan Modal Detail/Proses.
     */
    public function actionIndex()
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $isSuperAdmin = $user->isSuperAdmin();
        $userUnitId = KelanjutanPendidikanService::resolveUserUnitScope($user);

        $tahunAjaranList = KelanjutanPendidikanService::getAvailableTahunAjaranList();
        $defaultTahun = KelanjutanPendidikanService::getDefaultTahunAjaran();

        $filterTahun   = KelanjutanPendidikanService::normalizeTahunAjaran(Yii::$app->request->get('tahun_ajaran', $defaultTahun));
        $filterUnitId  = Yii::$app->request->get('unit_asal_id', '');
        $filterStatus  = trim((string)Yii::$app->request->get('status', ''));
        $filterJenjang = trim((string)Yii::$app->request->get('jenjang', ''));
        $filterSearch  = trim((string)Yii::$app->request->get('q', ''));
        $filterTab     = trim((string)Yii::$app->request->get('tab', 'semua'));

        if (!in_array($filterTab, ['semua', 'tingkat_akhir', 'menunggu', 'selesai'], true)) {
            $filterTab = 'semua';
        }

        // Unit asal untuk filter & semua unit untuk pilihan tujuan dalam yayasan
        $allUnits = UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all();
        $allUnitsMap = [];
        foreach ($allUnits as $u) {
            $allUnitsMap[(int)$u->id] = $u;
        }

        $originUnits = [];
        foreach ($allUnits as $u) {
            if ($userUnitId === null || (int)$u->id === $userUnitId) {
                $originUnits[(int)$u->id] = $u->nama_unit;
            }
        }

        // Ambil semua catatan kelanjutan pada tahun ajaran terpilih
        $kpQuery = KelanjutanPendidikan::find()
            ->with(['santri', 'unitAsal', 'kelasAsal', 'unitTujuan', 'kelasTujuan', 'ppdb'])
            ->where(['tahun_ajaran_asal' => $filterTahun]);
        if ($userUnitId !== null) {
            $kpQuery->andWhere(['or', ['unit_asal_id' => $userUnitId], ['unit_tujuan_id' => $userUnitId]]);
        }
        $kpRecords = $kpQuery->indexBy('santri_id')->all();

        // Ambil santri dalam cakupan (santri aktif + santri yang sudah punya catatan kelanjutan di tahun ini)
        $pesantrenUnitId = User::resolvePesantrenUnitId();
        $isAdminMadin = ($userUnitId !== null && (int)$userUnitId === $pesantrenUnitId);

        $santriQuery = Santri::find()
            ->with(['unit', 'kelas', 'kelasMadin'])
            ->where(['or',
                ['status_aktif' => 1],
                ['id' => !empty($kpRecords) ? array_keys($kpRecords) : [0]],
            ]);
        if ($isAdminMadin) {
            $santriQuery->andWhere(['or',
                ['is not', 'kelas_madin_id', null],
                ['id' => !empty($kpRecords) ? array_keys($kpRecords) : [0]],
            ]);
        } elseif ($userUnitId !== null) {
            $santriQuery->andWhere(['or',
                ['unit_id' => $userUnitId],
                ['id' => !empty($kpRecords) ? array_keys($kpRecords) : [0]],
            ]);
        }
        $santris = $santriQuery->orderBy(['unit_id' => SORT_ASC, 'nama_lengkap' => SORT_ASC])->all();

        // Susun dataset terpadu + hitung 5 statistik real-time dari database
        $stats = [
            'total_tingkat_akhir' => 0,
            'total_dalam_cakupan' => 0,
            'menunggu_proses'     => 0,
            'menunggu_konfirmasi' => 0,
            'melanjutkan_dalam'   => 0,
            'tidak_melanjutkan'   => 0,
            'melanjutkan_luar'    => 0,
        ];

        // Pisahkan tegas antara:
        // 1. $ownRows      : Santri milik unit sendiri (akan diproses / dikirim keluar / alumni)
        // 2. $incomingRows : Santri kiriman dari unit lain yang masuk ke unit ini (atau kiriman antar-unit untuk Super Admin)
        $ownAllRows = [];
        $incomingAllRows = [];

        foreach ($santris as $s) {
            /** @var KelanjutanPendidikan|null $kp */
            $kp = $kpRecords[(int)$s->id] ?? null;

            if ($isAdminMadin && !$kp && $s->kelasMadin) {
                $unitAsalObj = $allUnitsMap[$pesantrenUnitId] ?? $s->unit;
                $kelasAsalObj = $s->kelasMadin;
            } else {
                $unitAsalObj = ($kp && $kp->unitAsal) ? $kp->unitAsal : $s->unit;
                $kelasAsalObj = ($kp && $kp->kelasAsal) ? $kp->kelasAsal : $s->kelas;
            }
            $unitAsalId = $unitAsalObj ? (int)$unitAsalObj->id : null;
            $unitAsalNama = $unitAsalObj ? (string)$unitAsalObj->nama_unit : 'Hanya Mondok / Belum Unit';
            $kelasAsalNama = $kp && $kp->nama_kelas_asal
                ? (string)$kp->nama_kelas_asal
                : ($kelasAsalObj ? (string)$kelasAsalObj->nama_kelas : '-');
            $jenjangAsal = $kp && $kp->jenjang_asal
                ? (string)$kp->jenjang_asal
                : KelanjutanPendidikanService::detectJenjangFromUnit($unitAsalObj);

            $status = $kp ? (string)$kp->status_kelanjutan : KelanjutanPendidikan::STATUS_BELUM_DIPROSES;
            $isTingkatAkhir = KelanjutanPendidikanService::isTingkatAkhir($unitAsalObj, $kelasAsalObj);
            $unitTujuanId = ($kp && $kp->unit_tujuan_id) ? (int)$kp->unit_tujuan_id : null;

            // Tentukan apakah baris ini termasuk Unit Sendiri atau Kiriman Masuk dari Unit Lain
            $isIncomingForUnitAdmin = ($userUnitId !== null && $kp && $unitTujuanId === $userUnitId && $unitAsalId !== $userUnitId);
            $isIncomingInterUnit    = ($kp && $unitTujuanId !== null && $unitTujuanId !== $unitAsalId
                && in_array($status, [KelanjutanPendidikan::STATUS_MENUNGGU_KONFIRMASI, KelanjutanPendidikan::STATUS_MELANJUTKAN_DALAM], true));

            $canProcess = ($status === KelanjutanPendidikan::STATUS_BELUM_DIPROSES)
                && ($isSuperAdmin || ($userUnitId !== null && $unitAsalId === $userUnitId));
            $canConfirm = ($status === KelanjutanPendidikan::STATUS_MENUNGGU_KONFIRMASI)
                && $kp
                && ($isSuperAdmin || ($userUnitId !== null && $unitTujuanId === $userUnitId));

            $rowData = [
                'santri_id'        => (int)$s->id,
                'nis'              => (string)$s->nis,
                'nisn'             => (string)($s->nisn ?? ''),
                'nama_lengkap'     => (string)$s->nama_lengkap,
                'jenis_kelamin'    => (string)$s->jenis_kelamin,
                'unit_asal_id'     => $unitAsalId,
                'unit_asal_nama'   => $unitAsalNama,
                'jenjang_asal'     => $jenjangAsal,
                'kelas_asal_nama'  => $kelasAsalNama,
                'is_tingkat_akhir' => $isTingkatAkhir,
                'tahun_ajaran'     => $filterTahun,
                'status'           => $status,
                'status_label'     => KelanjutanPendidikan::getStatusOptions()[$status] ?? 'Belum Diproses',
                'status_badge'     => KelanjutanPendidikan::getStatusBadgeClass($status),
                'kelanjutan_id'    => $kp ? (int)$kp->id : null,
                'unit_tujuan_id'   => $unitTujuanId,
                'unit_tujuan_nama' => ($kp && $kp->unitTujuan) ? (string)$kp->unitTujuan->nama_unit : null,
                'kelas_tujuan_nama'=> ($kp && $kp->kelasTujuan) ? (string)$kp->kelasTujuan->nama_kelas : null,
                'tahun_tujuan'     => $kp ? ($kp->tahun_ajaran_tujuan ?: $filterTahun) : null,
                'sekolah_luar'     => $kp ? $kp->sekolah_tujuan_luar : null,
                'ppdb_no'          => ($kp && $kp->ppdb) ? (string)$kp->ppdb->no_pendaftaran : null,
                'can_process'      => $canProcess,
                'can_confirm'      => $canConfirm,
            ];

            // Hitung statistik real-time (1x per santri dalam cakupan)
            $stats['total_dalam_cakupan']++;
            if ($isTingkatAkhir) {
                $stats['total_tingkat_akhir']++;
            }
            if ($status === KelanjutanPendidikan::STATUS_BELUM_DIPROSES || $status === KelanjutanPendidikan::STATUS_MENUNGGU_KONFIRMASI) {
                $stats['menunggu_proses']++;
                if ($status === KelanjutanPendidikan::STATUS_MENUNGGU_KONFIRMASI) {
                    $stats['menunggu_konfirmasi']++;
                }
            } elseif ($status === KelanjutanPendidikan::STATUS_MELANJUTKAN_DALAM) {
                $stats['melanjutkan_dalam']++;
            } elseif ($status === KelanjutanPendidikan::STATUS_TIDAK_MELANJUTKAN_ALUMNI) {
                $stats['tidak_melanjutkan']++;
            } elseif ($status === KelanjutanPendidikan::STATUS_MELANJUTKAN_LUAR) {
                $stats['melanjutkan_luar']++;
            }

            if ($userUnitId !== null) {
                // Admin Unit: pisah tegas antara santri unit sendiri vs kiriman dari unit lain
                if ($isIncomingForUnitAdmin) {
                    $incomingAllRows[] = $rowData;
                } else {
                    $ownAllRows[] = $rowData;
                }
            } else {
                // Super Admin: Tabel 1 berisi santri unit asal; Tabel 2 berisi daftar kiriman antar-unit dalam yayasan
                $ownAllRows[] = $rowData;
                if ($isIncomingInterUnit) {
                    $incomingAllRows[] = $rowData;
                }
            }
        }

        // Helper filter agar filter & pencarian konsisten pada kedua tabel
        $applyFilter = function (array $sourceRows, bool $isIncomingTable) use ($filterTab, $filterUnitId, $filterStatus, $filterJenjang, $filterSearch) {
            return array_values(array_filter($sourceRows, function ($row) use ($isIncomingTable, $filterTab, $filterUnitId, $filterStatus, $filterJenjang, $filterSearch) {
                if (!$isIncomingTable && $filterTab === 'tingkat_akhir' && !$row['is_tingkat_akhir']) {
                    return false;
                }
                if ($filterTab === 'menunggu' && !in_array($row['status'], [KelanjutanPendidikan::STATUS_BELUM_DIPROSES, KelanjutanPendidikan::STATUS_MENUNGGU_KONFIRMASI], true)) {
                    return false;
                }
                if ($filterTab === 'selesai' && !in_array($row['status'], [KelanjutanPendidikan::STATUS_MELANJUTKAN_DALAM, KelanjutanPendidikan::STATUS_MELANJUTKAN_LUAR, KelanjutanPendidikan::STATUS_TIDAK_MELANJUTKAN_ALUMNI], true)) {
                    return false;
                }
                if ($filterUnitId !== '') {
                    if ($isIncomingTable) {
                        if ((int)$row['unit_asal_id'] !== (int)$filterUnitId && (int)$row['unit_tujuan_id'] !== (int)$filterUnitId) {
                            return false;
                        }
                    } elseif ((int)$row['unit_asal_id'] !== (int)$filterUnitId) {
                        return false;
                    }
                }
                if ($filterStatus !== '' && $row['status'] !== $filterStatus) {
                    return false;
                }
                if ($filterJenjang !== '' && strcasecmp($row['jenjang_asal'], $filterJenjang) !== 0) {
                    return false;
                }
                if ($filterSearch !== '') {
                    $needle = mb_strtolower($filterSearch, 'UTF-8');
                    $hay = mb_strtolower(
                        $row['nama_lengkap'] . ' ' . $row['nis'] . ' ' . $row['nisn']
                        . ' ' . ($row['unit_asal_nama'] ?? '') . ' ' . ($row['unit_tujuan_nama'] ?? ''),
                        'UTF-8'
                    );
                    if (mb_strpos($hay, $needle) === false) {
                        return false;
                    }
                }
                return true;
            }));
        };

        $ownRows      = $applyFilter($ownAllRows, false);
        $incomingRows = $applyFilter($incomingAllRows, true);
        $incomingPendingCount = count(array_filter($incomingAllRows, function ($r) {
            return $r['status'] === KelanjutanPendidikan::STATUS_MENUNGGU_KONFIRMASI;
        }));
        $userUnitName = ($userUnitId !== null && isset($allUnitsMap[$userUnitId])) ? (string)$allUnitsMap[$userUnitId]->nama_unit : null;

        // Siapkan peta kelas & tahun akademik per unit untuk modal dinamis
        $kelasByUnitMap = [];
        foreach (Kelas::find()->orderBy(['nama_kelas' => SORT_ASC])->all() as $k) {
            $uKey = (string)$k->unit_id;
            $kelasByUnitMap[$uKey][] = [
                'id'      => (int)$k->id,
                'nama'    => (string)$k->nama_kelas,
                'tingkat' => $k->getTingkat() ?: '',
            ];
        }

        $taByUnitMap = [];
        $allTaOptions = [];
        foreach (TahunAkademik::find()->orderBy(['status_aktif' => SORT_DESC, 'id' => SORT_DESC])->all() as $ta) {
            $label = KelanjutanPendidikanService::normalizeTahunAjaran($ta->nama_tahun) . ' (' . $ta->semester . ')';
            $uKey = (string)$ta->unit_id;
            $taByUnitMap[$uKey][] = [
                'id'         => (int)$ta->id,
                'label'      => $label,
                'nama_tahun' => KelanjutanPendidikanService::normalizeTahunAjaran($ta->nama_tahun),
            ];
            $allTaOptions[(int)$ta->id] = $label;
        }

        $allUnitsDropdown = [];
        foreach ($allUnits as $u) {
            $allUnitsDropdown[(int)$u->id] = [
                'id'      => (int)$u->id,
                'nama'    => (string)$u->nama_unit,
                'jenjang' => KelanjutanPendidikanService::detectJenjangFromUnit($u),
            ];
        }

        return $this->render('index', [
            'rows'                 => $ownRows,
            'ownRows'              => $ownRows,
            'incomingRows'         => $incomingRows,
            'incomingPendingCount' => $incomingPendingCount,
            'userUnitName'         => $userUnitName,
            'stats'                => $stats,
            'tahunAjaranList'      => $tahunAjaranList,
            'originUnits'          => $originUnits,
            'allUnitsDropdown'     => $allUnitsDropdown,
            'jenjangOptions'       => KelanjutanPendidikanService::getJenjangFilterOptions(),
            'statusOptions'        => KelanjutanPendidikan::getStatusOptions(),
            'kelasByUnitMap'       => $kelasByUnitMap,
            'taByUnitMap'          => $taByUnitMap,
            'filterTahun'          => $filterTahun,
            'filterUnitId'         => $filterUnitId,
            'filterStatus'         => $filterStatus,
            'filterJenjang'        => $filterJenjang,
            'filterSearch'         => $filterSearch,
            'filterTab'            => $filterTab,
            'isSuperAdmin'         => $isSuperAdmin,
            'userUnitId'           => $userUnitId,
        ]);
    }

    /**
     * Detail lengkap santri + riwayat pendidikan + status kelanjutan + log aktivitas (JSON untuk modal).
     */
    public function actionDetail($santri_id, $tahun_ajaran = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        /** @var User $user */
        $user = Yii::$app->user->identity;
        $isSuperAdmin = $user->isSuperAdmin();
        $userUnitId = KelanjutanPendidikanService::resolveUserUnitScope($user);

        $santri = Santri::find()->with(['unit', 'kelas', 'kelasMadin'])->where(['id' => (int)$santri_id])->one();
        if (!$santri) {
            return ['status' => 'error', 'message' => 'Data santri tidak ditemukan.'];
        }

        $tahunNorm = KelanjutanPendidikanService::normalizeTahunAjaran($tahun_ajaran ?: KelanjutanPendidikanService::getDefaultTahunAjaran());
        $kp = KelanjutanPendidikan::find()
            ->with(['unitAsal', 'kelasAsal', 'unitTujuan', 'kelasTujuan', 'ppdb', 'processor'])
            ->where(['santri_id' => (int)$santri->id, 'tahun_ajaran_asal' => $tahunNorm])
            ->one();

        $pesantrenUnitId = User::resolvePesantrenUnitId();
        $isAdminMadin = ($userUnitId !== null && (int)$userUnitId === $pesantrenUnitId);
        if ($isAdminMadin && !$kp && $santri->kelasMadin) {
            $unitAsalObj = UnitPendidikan::findOne($pesantrenUnitId) ?: $santri->unit;
            $kelasAsalObj = $santri->kelasMadin;
        } else {
            $unitAsalObj = ($kp && $kp->unitAsal) ? $kp->unitAsal : $santri->unit;
            $kelasAsalObj = ($kp && $kp->kelasAsal) ? $kp->kelasAsal : $santri->kelas;
        }
        $unitAsalId = $unitAsalObj ? (int)$unitAsalObj->id : null;

        // Isolasi unit: admin unit hanya boleh melihat santri dari unitnya atau yang mendaftar ke unitnya
        if ($userUnitId !== null) {
            $matchAsal = ($unitAsalId === $userUnitId) || ($isAdminMadin && !empty($santri->kelas_madin_id));
            $matchTujuan = ($kp && (int)$kp->unit_tujuan_id === $userUnitId);
            if (!$matchAsal && !$matchTujuan) {
                throw new ForbiddenHttpException('Anda tidak memiliki izin melihat detail kelanjutan santri dari unit lain.');
            }
        }

        // Ambil seluruh riwayat pendidikan santri (lintas tahun & unit)
        $riwayatList = [];
        $histories = SantriRiwayatPendidikan::find()
            ->with(['unit', 'kelas'])
            ->where(['santri_id' => (int)$santri->id])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
            ->all();
        foreach ($histories as $h) {
            $riwayatList[] = [
                'id'              => (int)$h->id,
                'unit_nama'       => $h->unit ? (string)$h->unit->nama_unit : '-',
                'jenjang'         => (string)($h->jenjang ?: '-'),
                'kelas'           => (string)($h->nama_kelas_snapshot ?: ($h->kelas ? $h->kelas->nama_kelas : '-')),
                'tahun_ajaran'    => (string)$h->tahun_ajaran,
                'status'          => (string)$h->status,
                'status_label'    => $h->getStatusLabel(),
                'tanggal_mulai'   => $h->tanggal_mulai ?: '-',
                'tanggal_selesai' => $h->tanggal_selesai ?: '-',
                'catatan'         => $h->catatan ?: '',
            ];
        }

        // Ambil seluruh riwayat proses kelanjutan santri di semua tahun ajaran
        $semuaKelanjutan = [];
        $allKp = KelanjutanPendidikan::find()
            ->with(['unitAsal', 'unitTujuan', 'kelasTujuan', 'ppdb', 'processor'])
            ->where(['santri_id' => (int)$santri->id])
            ->orderBy(['created_at' => SORT_DESC])
            ->all();
        foreach ($allKp as $item) {
            $semuaKelanjutan[] = [
                'id'               => (int)$item->id,
                'tahun_ajaran'     => (string)$item->tahun_ajaran_asal,
                'status'           => (string)$item->status_kelanjutan,
                'status_label'     => $item->getStatusLabel(),
                'unit_asal'        => $item->unitAsal ? $item->unitAsal->nama_unit : '-',
                'kelas_asal'       => $item->nama_kelas_asal ?: '-',
                'unit_tujuan'      => $item->unitTujuan ? $item->unitTujuan->nama_unit : null,
                'kelas_tujuan'     => $item->kelasTujuan ? $item->kelasTujuan->nama_kelas : null,
                'tahun_tujuan'     => $item->tahun_ajaran_tujuan ?: null,
                'sekolah_luar'     => $item->sekolah_tujuan_luar ?: null,
                'alasan'           => $item->alasan_keterangan ?: null,
                'ppdb_no'          => $item->ppdb ? $item->ppdb->no_pendaftaran : null,
                'ppdb_status'      => $item->ppdb ? $item->ppdb->status_pendaftaran : null,
                'diproses_oleh'    => $item->processor ? $item->processor->username : '-',
                'diproses_pada'    => $item->diproses_pada ? date('d M Y, H:i', (int)$item->diproses_pada) : '-',
                'aktivitas'        => $item->getActivityLogList(),
            ];
        }

        $statusSekarang = $kp ? (string)$kp->status_kelanjutan : KelanjutanPendidikan::STATUS_BELUM_DIPROSES;
        $canProcess = ($statusSekarang === KelanjutanPendidikan::STATUS_BELUM_DIPROSES)
            && ($isSuperAdmin || ($userUnitId !== null && $unitAsalId === $userUnitId));
        $canConfirm = ($statusSekarang === KelanjutanPendidikan::STATUS_MENUNGGU_KONFIRMASI)
            && $kp
            && ($isSuperAdmin || ($userUnitId !== null && (int)$kp->unit_tujuan_id === $userUnitId));

        return [
            'status' => 'success',
            'data' => [
                'santri' => [
                    'id'              => (int)$santri->id,
                    'nis'             => (string)$santri->nis,
                    'nisn'            => (string)($santri->nisn ?: '-'),
                    'nama_lengkap'    => (string)$santri->nama_lengkap,
                    'jenis_kelamin'   => $santri->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan',
                    'status_mukim'    => (string)($santri->status_mukim ?: 'Mukim'),
                    'komplek'         => (string)($santri->komplek ?: '-'),
                    'status_santri'   => (string)($santri->status_santri ?: 'Santri'),
                    'unit_asal_id'    => $unitAsalId,
                    'unit_asal_nama'  => $unitAsalObj ? (string)$unitAsalObj->nama_unit : 'Belum Ada Unit',
                    'jenjang_asal'    => $kp && $kp->jenjang_asal ? (string)$kp->jenjang_asal : KelanjutanPendidikanService::detectJenjangFromUnit($unitAsalObj),
                    'kelas_asal_nama' => $kp && $kp->nama_kelas_asal ? (string)$kp->nama_kelas_asal : ($kelasAsalObj ? (string)$kelasAsalObj->nama_kelas : '-'),
                    'kelas_madin'     => $santri->kelasMadin ? (string)$santri->kelasMadin->nama_kelas : '-',
                    'tahun_ajaran'    => $tahunNorm,
                ],
                'kelanjutan_aktif' => $kp ? [
                    'id'                       => (int)$kp->id,
                    'status'                   => (string)$kp->status_kelanjutan,
                    'status_label'             => $kp->getStatusLabel(),
                    'unit_tujuan_id'           => $kp->unit_tujuan_id ? (int)$kp->unit_tujuan_id : null,
                    'unit_tujuan_nama'         => $kp->unitTujuan ? (string)$kp->unitTujuan->nama_unit : null,
                    'kelas_tujuan_id'          => $kp->kelas_tujuan_id ? (int)$kp->kelas_tujuan_id : null,
                    'kelas_tujuan_nama'        => $kp->kelasTujuan ? (string)$kp->kelasTujuan->nama_kelas : null,
                    'tahun_akademik_tujuan_id' => $kp->tahun_akademik_tujuan_id ? (int)$kp->tahun_akademik_tujuan_id : null,
                    'tahun_ajaran_tujuan'      => $kp->tahun_ajaran_tujuan,
                    'jenjang_tujuan'           => $kp->jenjang_tujuan,
                    'sekolah_tujuan_luar'      => $kp->sekolah_tujuan_luar,
                    'alasan_keterangan'        => $kp->alasan_keterangan,
                    'ppdb_no'                  => $kp->ppdb ? (string)$kp->ppdb->no_pendaftaran : null,
                    'ppdb_status'              => $kp->ppdb ? (string)$kp->ppdb->status_pendaftaran : null,
                    'aktivitas'                => $kp->getActivityLogList(),
                ] : null,
                'riwayat_pendidikan' => $riwayatList,
                'riwayat_kelanjutan' => $semuaKelanjutan,
                'can_process'        => $canProcess,
                'can_confirm'        => $canConfirm,
            ],
        ];
    }

    /**
     * Simpan proses kelanjutan pendidikan (POST + CSRF).
     */
    public function actionProses()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        /** @var User $user */
        $user = Yii::$app->user->identity;
        $post = Yii::$app->request->post();
        $santriId = (int)($post['santri_id'] ?? 0);

        try {
            $kp = KelanjutanPendidikanService::prosesKelanjutan($user, $santriId, $post);
            return [
                'status'  => 'success',
                'message' => "Proses kelanjutan pendidikan berhasil disimpan dengan status: {$kp->getStatusLabel()}.",
                'data'    => [
                    'kelanjutan_id' => (int)$kp->id,
                    'status'        => $kp->status_kelanjutan,
                    'status_label'  => $kp->getStatusLabel(),
                ],
            ];
        } catch (ForbiddenHttpException $e) {
            Yii::$app->response->statusCode = 403;
            return [
                'status'  => 'error',
                'message' => $e->getMessage(),
            ];
        } catch (\Throwable $e) {
            Yii::warning("KelanjutanPendidikan::actionProses error: " . $e->getMessage(), __METHOD__);
            return [
                'status'  => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Konfirmasi & aktifkan kelanjutan yang berstatus 'menunggu_konfirmasi' (POST + CSRF).
     */
    public function actionKonfirmasi()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        /** @var User $user */
        $user = Yii::$app->user->identity;
        $post = Yii::$app->request->post();
        $kelanjutanId = (int)($post['kelanjutan_id'] ?? 0);

        try {
            $kp = KelanjutanPendidikanService::konfirmasiKelanjutan($user, $kelanjutanId, $post);
            return [
                'status'  => 'success',
                'message' => "Kelanjutan pendidikan berhasil dikonfirmasi! Santri kini aktif pada unit tujuan tanpa duplikasi identitas.",
                'data'    => [
                    'kelanjutan_id' => (int)$kp->id,
                    'status'        => $kp->status_kelanjutan,
                    'status_label'  => $kp->getStatusLabel(),
                ],
            ];
        } catch (ForbiddenHttpException $e) {
            Yii::$app->response->statusCode = 403;
            return [
                'status'  => 'error',
                'message' => $e->getMessage(),
            ];
        } catch (\Throwable $e) {
            Yii::warning("KelanjutanPendidikan::actionKonfirmasi error: " . $e->getMessage(), __METHOD__);
            return [
                'status'  => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }
}

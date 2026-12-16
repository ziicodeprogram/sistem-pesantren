<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Rekap Kinerja Mengajar KBM';
$this->params['breadcrumbs'][] = $this->title;

$bulanList = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$tahunList = array_combine(range(date('Y') - 2, date('Y')), range(date('Y') - 2, date('Y')));
?>

<div class="sesi-absensi-rekap-guru">
    
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
       
        
        <?= Html::beginForm(['/sesi-absensi/rekap-guru'], 'get', ['class' => 'd-flex align-items-center bg-white p-2 shadow-sm', 'style' => 'border-radius: 12px; border: 1px solid #d1d3e2;']) ?>
            <?php if (!empty($isSuperAdmin) && !empty($unitList)): ?>
                <select name="unit_id" class="form-control border-0 font-weight-bold text-success mr-2" style="cursor: pointer; min-width: 170px;" onchange="this.form.submit()">
                    <option value="">-- Semua Unit Sekolah --</option>
                    <?php foreach($unitList as $uId => $uNama): ?>
                        <option value="<?= $uId ?>" <?= ($uId == $idUnit) ? 'selected' : '' ?>><?= Html::encode($uNama) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <select name="bulan" class="form-control border-0 font-weight-bold text-primary mr-2" style="cursor: pointer; min-width: 130px;" onchange="this.form.submit()">
                <?php foreach($bulanList as $key => $val): ?>
                    <option value="<?= $key ?>" <?= ($key == $bulan) ? 'selected' : '' ?>><?= $val ?></option>
                <?php endforeach; ?>
            </select>
            <select name="tahun" class="form-control border-0 font-weight-bold text-primary" style="cursor: pointer;" onchange="this.form.submit()">
                <?php foreach($tahunList as $thn): ?>
                    <option value="<?= $thn ?>" <?= ($thn == $tahun) ? 'selected' : '' ?>><?= $thn ?></option>
                <?php endforeach; ?>
            </select>
        <?= Html::endForm() ?>
    </div>

    <div class="card shadow-sm border-0" style="border-radius: 15px; overflow: hidden; border-top: 4px solid #28a745 !important;">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom-0">
            <h5 class="font-weight-bold m-0 text-dark">
                Data Tatap Muka: <b><?= $bulanList[$bulan] ?> <?= $tahun ?></b>
                <?php if (!empty($namaUnit)): ?>
                    <span class="badge bg-primary text-white ml-2 px-3 py-1 font-weight-bold rounded-pill" style="font-size: 0.85rem;"><i class="fas fa-school mr-1"></i> <?= Html::encode($namaUnit) ?></span>
                <?php else: ?>
                    <span class="badge bg-secondary text-white ml-2 px-3 py-1 font-weight-bold rounded-pill" style="font-size: 0.85rem;"><i class="fas fa-globe mr-1"></i> Semua Unit</span>
                <?php endif; ?>
            </h5>
            <button class="btn btn-outline-success btn-sm font-weight-bold rounded-pill shadow-sm" onclick="window.print()">
                <i class="fas fa-print mr-1"></i> Cetak Laporan
            </button>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover align-middle m-0">
                <thead class="bg-light text-muted font-weight-bold text-uppercase" style="font-size: 0.85rem;">
                    <tr>
                        <th class="text-center py-3" width="5%">No</th>
                        <th class="py-3" width="40%">Nama Guru & NIP</th>
                        <th class="text-center py-3" width="20%">Beban Jadwal / Rombel</th>
                        <th class="text-center py-3" width="20%">Total Tatap Muka KBM</th>
                        <th class="text-center py-3" width="15%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($dataRekap)): ?>
                        <tr><td colspan="5" class="py-5 text-center text-muted">Belum ada data mengajar.</td></tr>
                    <?php else: ?>
                        <?php foreach($dataRekap as $index => $row): ?>
                        <tr style="border-bottom: 1px solid #f1f3f5;">
                            <td class="text-center font-weight-bold text-muted"><?= $index + 1 ?></td>
                            <td>
                                <div class="font-weight-bold text-dark" style="font-size: 1.05rem;"><?= Html::encode($row['nama_guru']) ?></div>
                                <div class="text-muted small">NIP: <?= Html::encode($row['nip'] ?: '-') ?></div>
                            </td>
                            <td class="text-center font-weight-bold text-secondary" style="font-size: 1.1rem;">
                                <?= $row['total_jadwal_diampu'] ?> <span style="font-size: 0.8rem; font-weight: normal;">Rombel</span>
                            </td>
                            <td class="text-center font-weight-bold" style="font-size: 1.3rem; color: #1cc88a;">
                                <?= $row['total_tatap_muka'] ?> <span style="font-size: 0.8rem; font-weight: normal; color: #6c757d;">Kali/Sesi</span>
                            </td>
                            <td class="text-center">
                                <a href="<?= Url::to(['detail-mengajar', 'id' => $row['id'], 'bulan' => $bulan, 'tahun' => $tahun, 'unit_id' => $idUnit]) ?>" class="btn btn-sm btn-info rounded-pill shadow-sm px-3 font-weight-bold">
                                    <i class="fas fa-list-ul mr-1"></i> Detail
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    @media print {
        body { background-color: #fff !important; }
        .d-flex form, .btn, aside, nav, footer { display: none !important; }
        .card { border: none !important; box-shadow: none !important; }
        .table { border: 1px solid #000 !important; }
        .table th, .table td { border-color: #000 !important; color: #000 !important; }
    }
</style>
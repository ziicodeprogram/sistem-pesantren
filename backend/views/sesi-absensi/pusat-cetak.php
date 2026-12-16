<?php
use yii\helpers\Html;
$this->title = 'Pusat Percetakan Rapor';
?>

<div class="row mb-3">
    <div class="col-md-6">
        <h3 class="font-weight-bold"><i class="fas fa-print text-primary mr-2"></i> Pusat Cetak Rapor</h3>
        <p class="text-muted">Halaman khusus percetakan dokumen rapor santri (Sekolah Formal & Madin).</p>
    </div>
    <div class="col-md-6 text-right">
        <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Kembali ke Data Santri', ['portal-guru'], ['class' => 'btn btn-default shadow-sm font-weight-bold mt-3']) ?>
    </div>
</div>

<div class="card card-outline card-primary shadow">
    <div class="card-body p-0 table-responsive">
        <table class="table table-hover table-bordered m-0">
            <thead class="text-center">
                <tr>
                    <th rowspan="2" class="align-middle bg-light" width="5%">No</th>
                    <th rowspan="2" class="align-middle bg-light" width="25%">Nama Santri & NIS</th>
                    
                    <th colspan="2" class="bg-info text-white" style="border-bottom: 2px solid #fff;"><i class="fas fa-school mr-1"></i> RAPOR SEKOLAH (FORMAL)</th>
                    
                    <th colspan="2" class="bg-success text-white" style="border-bottom: 2px solid #fff;"><i class="fas fa-mosque mr-1"></i> RAPOR MADIN (DINIYAH)</th>
                </tr>
                <tr>
                    <th class="bg-info text-white" width="17%">Semester Ganjil</th>
                    <th class="bg-info text-white" width="17%">Semester Genap</th>
                    
                    <th class="bg-success text-white" width="17%">Semester Ganjil</th>
                    <th class="bg-success text-white" width="17%">Semester Genap</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($daftarSantri)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada data santri di kelas Anda.</td></tr>
                <?php else: ?>
                    <?php $no=1; foreach($daftarSantri as $santri): ?>
                    <tr>
                        <td class="text-center align-middle font-weight-bold"><?= $no++ ?></td>
                        <td class="align-middle">
                            <div class="font-weight-bold text-dark" style="font-size: 1.1rem;"><?= Html::encode($santri->nama_lengkap) ?></div>
                            <div class="text-muted small">NIS: <?= Html::encode($santri->nis) ?> | Kelas: <?= Html::encode($santri->kelas->nama_kelas ?? '-') ?></div>
                        </td>
                        
                        <td class="text-center align-middle bg-light">
                            <?= Html::a('<i class="fas fa-print"></i> Cetak Ganjil', ['/rapor/cetak', 'id' => $santri->id, 'smt' => 'Ganjil', 'jenis' => 'formal'], ['class' => 'btn btn-sm btn-outline-info font-weight-bold btn-block', 'target' => '_blank']) ?>
                        </td>
                        <td class="text-center align-middle bg-light">
                            <?= Html::a('<i class="fas fa-print"></i> Cetak Genap', ['/rapor/cetak', 'id' => $santri->id, 'smt' => 'Genap', 'jenis' => 'formal'], ['class' => 'btn btn-sm btn-info font-weight-bold btn-block shadow-sm', 'target' => '_blank']) ?>
                        </td>

                        <td class="text-center align-middle">
                            <?= Html::a('<i class="fas fa-print"></i> Cetak Ganjil', ['/rapor/cetak', 'id' => $santri->id, 'smt' => 'Ganjil', 'jenis' => 'madin'], ['class' => 'btn btn-sm btn-outline-success font-weight-bold btn-block', 'target' => '_blank']) ?>
                        </td>
                        <td class="text-center align-middle">
                            <?= Html::a('<i class="fas fa-print"></i> Cetak Genap', ['/rapor/cetak', 'id' => $santri->id, 'smt' => 'Genap', 'jenis' => 'madin'], ['class' => 'btn btn-sm btn-success font-weight-bold btn-block shadow-sm', 'target' => '_blank']) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
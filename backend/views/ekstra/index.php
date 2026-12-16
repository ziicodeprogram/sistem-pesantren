<?php
use yii\helpers\Html;
$this->title = 'Manajemen Ekstrakurikuler';
$this->params['breadcrumbs'][] = $this->title;
$this->params['subtitle'] = 'Kelola program ekstrakurikuler dan penugasan pembina pondok';
?>

<!-- 🌟 INJEKSI CSS UNTUK TEMA PRO (SAMA DENGAN HALAMAN LAIN) 🌟 -->
<style>
    .hover-card {
        transition: all 0.3s ease;
    }
    .hover-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.12) !important;
    }
    .table-pro {
        border-bottom: 1px solid #dee2e6;
    }
    .table-pro th {
        background-color: #f8f9fc;
        color: #5a5c69;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 12px;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #e3e6f0 !important;
        vertical-align: middle;
        padding: 14px 12px;
        border-top: none;
    }
    .table-pro td {
        vertical-align: middle;
        padding: 12px;
    }
    .form-control-pro {
        border-radius: 8px;
        border: 1px solid #d1d3e2;
        padding: 10px 15px;
        font-size: 14px;
    }
    .form-control-pro:focus {
        border-color: #bac8f3;
        box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
    }
    .label-pro {
        font-weight: 600;
        color: #495057;
        font-size: 13px;
        margin-bottom: 6px;
    }
</style>

<div class="ekstrakurikuler-index pb-4">


    <?php if ($isAdmin): ?>
        <div class="row">
            
            <!-- ========================================== -->
            <!-- 🌟 KOLOM KIRI: FORM TAMBAH MASTER 🌟       -->
            <!-- ========================================== -->
            <div class="col-md-4 mb-4 mb-md-0">
                <div class="card border-0 shadow-sm h-100 hover-card" style="border-radius: 15px; border-top: 4px solid #4e73df;">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-2">
                        <h5 class="card-title font-weight-bold text-dark m-0"><i class="fas fa-plus-circle text-primary mr-2"></i> Tambah Master</h5>
                    </div>
                    
                    <?= Html::beginForm(['index'], 'post') ?>
                    <div class="card-body">
                        
                        <?php if ($isSuperadmin): ?>
                            <div class="form-group mb-3">
                                <label class="label-pro">Unit Pendidikan / Lembaga</label>
                                <?= Html::dropDownList('unit_id', null, $listUnit, ['class' => 'form-control form-control-pro', 'prompt' => '-- Pilih Lembaga Unit --', 'required' => true]) ?>
                            </div>
                        <?php endif; ?>

                        <div class="form-group mb-3">
                            <label class="label-pro">Nama Kegiatan Ekstrakurikuler</label>
                            <input type="text" name="nama_ekstra" class="form-control form-control-pro" placeholder="Contoh: Pramuka, PMR, Paskibra" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="label-pro">Jenis Partisipasi</label>
                            <select name="jenis" class="form-control form-control-pro">
                                <option value="Wajib">Wajib (Seluruh Siswa Unit Ini)</option>
                                <option value="Peminatan">Peminatan (Hanya Siswa Terpilih)</option>
                            </select>
                        </div>
                        
                        <div class="form-group mb-4">
                            <label class="label-pro">Penanggung Jawab (PJ / Pembina)</label>
                            <?= Html::dropDownList('pembina_id', null, $listGuru, ['class' => 'form-control form-control-pro', 'prompt' => '-- Pilih Guru Pembina --', 'required' => true]) ?>
                        </div>

                    </div>
                    <div class="card-footer bg-white border-top-0 pb-4 pt-0">
                        <?= Html::submitButton('<i class="fas fa-save mr-1"></i> Simpan Master Ekstra', ['class' => 'btn btn-primary btn-block font-weight-bold shadow-sm rounded-pill py-2']) ?>
                    </div>
                    <?= Html::endForm() ?>
                </div>
            </div>
            
            <!-- ========================================== -->
            <!-- 🌟 KOLOM KANAN: TABEL DAFTAR EKSTRA 🌟     -->
            <!-- ========================================== -->
            <div class="col-md-8">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 15px; border-top: 4px solid #36b9cc;">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-3">
                        <h5 class="card-title font-weight-bold text-dark m-0"><i class="fas fa-list text-info mr-2"></i> Daftar Kegiatan Lembaga</h5>
                    </div>
                    <div class="card-body p-0 table-responsive">
                        <table class="table table-striped table-hover table-pro m-0 text-sm">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 5%;">No</th>
                                    <th style="width: 20%;">Unit Lembaga</th>
                                    <th style="width: 25%;">Nama Ekstra</th>
                                    <th style="width: 15%; text-align: center;">Sifat</th>
                                    <th style="width: 25%;">Penanggung Jawab</th>
                                    <th class="text-center" style="width: 10%;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($masterEkstra)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-5">
                                            <i class="fas fa-folder-open fa-2x mb-2 opacity-50"></i><br>Belum ada data ekstrakurikuler.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php $no=1; foreach($masterEkstra as $e): ?>
                                    <tr>
                                        <td class="text-center text-muted font-weight-bold"><?= $no++ ?></td>
                                        <td><span class="badge badge-light border shadow-sm px-2 py-1 text-dark"><i class="fas fa-school text-warning mr-1"></i> <?= Html::encode($e['nama_unit']) ?></span></td>
                                        <td class="font-weight-bold text-primary" style="font-size: 1.05rem;"><?= Html::encode($e['nama_ekstra']) ?></td>
                                        <td class="text-center">
                                            <?php if ($e['jenis'] == 'Wajib'): ?>
                                                <span class="badge badge-danger shadow-sm px-3 py-1 rounded-pill">Wajib</span>
                                            <?php else: ?>
                                                <span class="badge badge-info shadow-sm px-3 py-1 rounded-pill">Peminatan</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="font-weight-bold text-dark"><i class="fas fa-user-tie text-muted mr-1"></i> <?= Html::encode($e['pembina']) ?></td>
                                        <td class="text-center">
                                            <?= Html::a('<i class="fas fa-trash-alt"></i>', ['hapus-master', 'id' => $e['id']], [
                                                'class' => 'btn btn-sm btn-outline-danger shadow-sm', 
                                                'title' => 'Hapus Ekstrakurikuler',
                                                'data-method' => 'post',
                                                'data-confirm' => 'Yakin ingin menghapus kegiatan ekstra beserta seluruh nilai santri di dalamnya?'
                                            ]) ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
        </div>

    <?php else: ?>
        
        <!-- ========================================== -->
        <!-- 🌟 HALAMAN KHUSUS GURU PEMBINA 🌟          -->
        <!-- ========================================== -->
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card border-0 shadow-sm hover-card mt-2" style="border-radius: 15px; border-top: 4px solid #1cc88a;">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-3">
                        <h5 class="card-title font-weight-bold text-dark m-0"><i class="fas fa-clipboard-check text-success mr-2"></i> Tugas Ekstrakurikuler Anda</h5>
                    </div>
                    <div class="card-body p-0 table-responsive">
                        <table class="table table-striped table-hover table-pro m-0 text-md">
                            <thead>
                                <tr>
                                    <th style="width: 25%;">Lembaga Unit</th>
                                    <th style="width: 30%;">Nama Ekstrakurikuler</th>
                                    <th style="width: 20%; text-align: center;">Sifat</th>
                                    <th class="text-center" style="width: 25%;">Aksi Manajemen</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($myEkstra)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-5">
                                            <i class="fas fa-mug-hot fa-3x mb-3 text-light"></i><br>
                                            <span class="font-weight-bold">Waktu Kosong!</span><br>Anda tidak terdaftar sebagai Penanggung Jawab ekstrakurikuler di unit manapun.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach($myEkstra as $e): ?>
                                    <tr>
                                        <td><span class="badge bg-light border shadow-xs px-3 py-2 text-dark text-nowrap" style="font-size: 13px;"><i class="fas fa-school text-warning me-1"></i> <?= Html::encode($e['nama_unit']) ?></span></td>
                                        <td class="fw-bold text-primary"><?= Html::encode($e['nama_ekstra']) ?></td>
                                        <td class="text-center">
                                            <?php if ($e['jenis'] == 'Wajib'): ?>
                                                <span class="badge bg-danger text-white shadow-xs px-3 py-2 rounded-pill">Wajib</span>
                                            <?php else: ?>
                                                <span class="badge bg-info text-white shadow-xs px-3 py-2 rounded-pill">Peminatan</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?= Html::a('<i class="fas fa-edit me-1"></i> Input Nilai Santri', ['input', 'id' => $e['id']], ['class' => 'btn btn-success btn-sm fw-bold shadow-sm rounded-pill px-3 text-nowrap']) ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    <?php endif; ?>
</div>
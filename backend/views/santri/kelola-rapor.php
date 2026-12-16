<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$this->title = 'Manajemen & Cetak Rapor: ' . $santri->nama_lengkap;
$this->params['breadcrumbs'][] = ['label' => 'Data Santri', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Kelola Rapor';
?>

<div class="kelola-rapor-container">
    <div class="row">
        <div class="col-md-7">
            <div class="card card-primary card-outline shadow-sm mb-3">
                <div class="card-header bg-white">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-chart-bar text-primary mr-1"></i> Preview Nilai & Kehadiran</h3>
                </div>
                <div class="card-body p-0 table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-striped table-hover m-0 text-sm">
                        <thead class="bg-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th>Mata Pelajaran</th>
                                <th class="text-center">Nilai Akhir</th>
                                <th>Capaian Kompetensi (Deskripsi)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $total = 0; foreach ($daftarNilai as $n): $total += $n->nilai_akhir; ?>
                            <tr>
                                <td class="font-weight-bold"><?= Html::encode($n->pengampu->mataPelajaran->nama_mapel ?? '-') ?></td>
                                <td class="text-center text-primary font-weight-bold" style="font-size: 16px;"><?= number_format($n->nilai_akhir, 0) ?></td>
                                <td><small class="text-muted">Menunjukkan penguasaan yang <?= $n->nilai_akhir >= 90 ? 'sangat baik' : ($n->nilai_akhir >= 80 ? 'baik' : 'cukup') ?> dalam materi ini.</small></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-light d-flex justify-content-between align-items-center">
                    <div class="font-weight-bold text-dark">Rekap Sistem:</div>
                    <div>
                        <span class="badge badge-warning px-2 py-1 mr-1 text-dark"><i class="fas fa-medkit"></i> Sakit: <?= $kehadiran['S'] ?></span>
                        <span class="badge badge-info px-2 py-1 mr-1"><i class="fas fa-envelope"></i> Izin: <?= $kehadiran['I'] ?></span>
                        <span class="badge badge-danger px-2 py-1"><i class="fas fa-times"></i> Alpa: <?= $kehadiran['A'] ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card card-success shadow-sm">
                <div class="card-header border-0">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-edit mr-1"></i> Lengkapi Data Rapor</h3>
                </div>
                <?= Html::beginForm(['cetak-rapor-kemenag', 'id' => $santri->id], 'post', ['target' => '_blank']) ?>
                
                <input type="hidden" name="sakit" value="<?= $kehadiran['S'] ?>">
                <input type="hidden" name="izin" value="<?= $kehadiran['I'] ?>">
                <input type="hidden" name="alpa" value="<?= $kehadiran['A'] ?>">

                <div class="card-body">
                    <h6 class="font-weight-bold text-muted border-bottom pb-1"><i class="fas fa-campground mr-1"></i> Ekstrakurikuler (Opsional)</h6>
                    <div class="row mb-3">
                        <div class="col-sm-5">
                            <input type="text" name="ekstra_nama" class="form-control form-control-sm" placeholder="Nama Kegiatan (Misal: Pramuka)" value="Pramuka">
                        </div>
                        <div class="col-sm-3">
                            <select name="ekstra_nilai" class="form-control form-control-sm">
                                <option value="Sangat Baik">Sangat Baik</option>
                                <option value="Baik" selected>Baik</option>
                                <option value="Cukup">Cukup</option>
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <input type="text" name="ekstra_ket" class="form-control form-control-sm" placeholder="Keterangan..." value="Aktif dalam kegiatan">
                        </div>
                    </div>

                    <h6 class="font-weight-bold text-muted border-bottom pb-1 mt-4"><i class="fas fa-comment-dots mr-1"></i> Catatan Wali Kelas</h6>
                    <div class="form-group mb-3">
                        <textarea name="catatan_wali" class="form-control" rows="3" placeholder="Tulis pesan penyemangat untuk siswa...">Ananda menunjukkan kedisiplinan yang sangat baik dalam mengikuti kegiatan belajar, hadir tepat waktu, serta mematuhi tata tertib sekolah.</textarea>
                    </div>

                    <h6 class="font-weight-bold text-muted border-bottom pb-1 mt-4"><i class="fas fa-level-up-alt mr-1"></i> Keputusan Akademik</h6>
                    <div class="form-group mb-1">
                        <div class="custom-control custom-radio mb-2">
                            <input class="custom-control-input custom-control-input-success" type="radio" id="naik" name="status_naik" value="NAIK ke kelas selanjutnya" checked>
                            <label for="naik" class="custom-control-label font-weight-bold text-success">Naik Kelas</label>
                        </div>
                        <div class="custom-control custom-radio">
                            <input class="custom-control-input custom-control-input-danger" type="radio" id="tinggal" name="status_naik" value="TINGGAL di kelas saat ini">
                            <label for="tinggal" class="custom-control-label font-weight-bold text-danger">Tinggal Kelas</label>
                        </div>
                    </div>
                </div>
                
                <div class="card-footer bg-white text-right">
                    <?= Html::submitButton('<i class="fas fa-print mr-1"></i> SIMPAN & CETAK RAPOR', ['class' => 'btn btn-primary font-weight-bold btn-block py-2 shadow-sm']) ?>
                </div>
                
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
</div>
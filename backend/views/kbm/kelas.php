<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Absensi Kelas: ' . $jadwal->nama_kelas;
?>

<div class="kbm-kelas">
    <div class="d-flex align-items-center mb-4">
        <a href="<?= Url::to(['kbm/index']) ?>" class="btn btn-outline-secondary rounded-circle mr-3" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-arrow-left"></i></a>
        <div>
            <h3 class="font-weight-bold text-dark mb-0"><?= Html::encode($jadwal->mata_pelajaran) ?></h3>
            <p class="text-muted m-0">Kelas: <b><?= Html::encode($jadwal->nama_kelas) ?></b> | Waktu: <?= date('H:i', strtotime($jadwal->jam_mulai)) ?> - <?= date('H:i', strtotime($jadwal->jam_selesai)) ?></p>
        </div>
    </div>

    <form method="POST" action="">
        <!-- Security Token Yii2 wajib disertakan jika form manual -->
        <input type="hidden" name="<?= Yii::$app->request->csrfParam; ?>" value="<?= Yii::$app->request->csrfToken; ?>" />
        
        <div class="row">
            <!-- Form Kiri: Materi -->
            <div class="col-lg-4 mb-4">
                <div class="card shadow-sm border-0" style="border-radius: 12px; position: sticky; top: 20px;">
                    <div class="card-header bg-white pt-4 border-0">
                        <h5 class="font-weight-bold m-0 text-primary"><i class="fas fa-book-open mr-2"></i>Materi Hari Ini</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="form-group">
                            <label class="font-weight-bold text-muted small">Pokok Bahasan / Jurnal Mengajar</label>
                            <textarea name="materi_diajarkan" class="form-control" rows="5" placeholder="Tuliskan materi atau bab yang dibahas hari ini..." required style="border-radius: 10px;"></textarea>
                        </div>
                        <button type="submit" class="btn btn-success btn-lg btn-block rounded-pill font-weight-bold shadow-sm mt-4">
                            <i class="fas fa-save mr-2"></i> Simpan & Selesai
                        </button>
                    </div>
                </div>
            </div>

            <!-- Form Kanan: Daftar Siswa -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-0" style="border-radius: 12px;">
                    <div class="card-header bg-white p-4 border-bottom d-flex justify-content-between align-items-center">
                        <h5 class="font-weight-bold m-0 text-dark"><i class="fas fa-clipboard-list text-warning mr-2"></i>Daftar Hadir Santri</h5>
                        <span class="badge badge-info px-3 py-2" style="font-size: 0.9rem;"><?= count($siswaList) ?> Santri</span>
                    </div>
                    <div class="card-body p-0 table-responsive">
                        <table class="table table-hover align-middle m-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="text-center" width="5%">No</th>
                                    <th width="45%">Nama Santri</th>
                                    <th class="text-center" width="50%">Status Kehadiran</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($siswaList)): ?>
                                    <tr><td colspan="3" class="text-center py-4 text-muted">Belum ada data siswa di kelas ini.</td></tr>
                                <?php else: ?>
                                    <?php foreach($siswaList as $index => $siswa): ?>
                                    <tr>
                                        <td class="text-center font-weight-bold text-muted"><?= $index + 1 ?></td>
                                        <td>
                                            <div class="font-weight-bold text-dark"><?= Html::encode($siswa->nama_siswa) ?></div>
                                            <small class="text-muted">NIS: <?= Html::encode($siswa->nis) ?></small>
                                        </td>
                                        <td>
                                            <!-- Tombol Radio Absen (Default Hadir) -->
                                            <div class="d-flex justify-content-center">
                                                <div class="custom-control custom-radio custom-control-inline">
                                                    <input type="radio" id="hadir_<?= $siswa->id ?>" name="kehadiran[<?= $siswa->id ?>]" value="H" class="custom-control-input" checked>
                                                    <label class="custom-control-label text-success font-weight-bold" for="hadir_<?= $siswa->id ?>">Hadir</label>
                                                </div>
                                                <div class="custom-control custom-radio custom-control-inline">
                                                    <input type="radio" id="izin_<?= $siswa->id ?>" name="kehadiran[<?= $siswa->id ?>]" value="I" class="custom-control-input">
                                                    <label class="custom-control-label text-info font-weight-bold" for="izin_<?= $siswa->id ?>">Izin</label>
                                                </div>
                                                <div class="custom-control custom-radio custom-control-inline">
                                                    <input type="radio" id="sakit_<?= $siswa->id ?>" name="kehadiran[<?= $siswa->id ?>]" value="S" class="custom-control-input">
                                                    <label class="custom-control-label text-warning font-weight-bold" for="sakit_<?= $siswa->id ?>">Sakit</label>
                                                </div>
                                                <div class="custom-control custom-radio custom-control-inline">
                                                    <input type="radio" id="alpa_<?= $siswa->id ?>" name="kehadiran[<?= $siswa->id ?>]" value="A" class="custom-control-input">
                                                    <label class="custom-control-label text-danger font-weight-bold" for="alpa_<?= $siswa->id ?>">Alpa</label>
                                                </div>
                                            </div>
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
    </form>
</div>

<style>
    /* Styling khusus biar radio button absennya keren */
    .custom-control-label::before { width: 1.25rem; height: 1.25rem; }
    .custom-control-label::after { width: 1.25rem; height: 1.25rem; }
    .custom-control-input:checked ~ .custom-control-label::before { border-color: transparent; }
    input[value="H"]:checked ~ label::before { background-color: #28a745; }
    input[value="I"]:checked ~ label::before { background-color: #17a2b8; }
    input[value="S"]:checked ~ label::before { background-color: #ffc107; }
    input[value="A"]:checked ~ label::before { background-color: #dc3545; }
</style>
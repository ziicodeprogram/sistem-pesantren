<?php
use yii\helpers\Html;

$this->title = 'Input Nilai Kolektif: ' . ($pengampu->mataPelajaran->nama_mapel ?? '-');
$this->params['breadcrumbs'][] = ['label' => 'Portal Guru', 'url' => ['portal-guru']];
$this->params['breadcrumbs'][] = 'Input Nilai';

$namaKelas = $pengampu->kelas->nama_kelas ?? '-';
?>

<div class="nilai-kolektif-form pb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h3 class="m-0 fw-bold text-dark" style="font-size: clamp(1.1rem, 4vw, 1.45rem);">
            <i class="fas fa-file-signature text-primary me-2"></i> Form Penilaian Santri
        </h3>
        <?= Html::a('<i class="fas fa-arrow-left me-1"></i> Kembali', ['portal-guru'], ['class' => 'btn btn-light border btn-sm shadow-sm fw-bold rounded-pill px-3']) ?>
    </div>

    <!-- KARTU INFORMASI JADWAL -->
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body py-3">
            <div class="row g-3">
                <div class="col-6 col-md-3">
                    <span class="text-muted small d-block">Mata Pelajaran</span>
                    <strong class="text-dark"><?= Html::encode($pengampu->mataPelajaran->nama_mapel ?? '-') ?></strong>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted small d-block">Kelas / Rombel</span>
                    <strong class="text-dark"><?= Html::encode($namaKelas) ?></strong>
                    <?= $isMadin ? '<span class="badge bg-success text-white ms-1">Madin</span>' : '<span class="badge bg-primary text-white ms-1">Formal</span>' ?>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted small d-block">Hari &amp; Waktu</span>
                    <strong class="text-dark"><?= Html::encode(ucfirst((string)$pengampu->hari)) ?>, <?= substr((string)$pengampu->waktu_mulai, 0, 5) ?> WIB</strong>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted small d-block">Sistem Penilaian</span>
                    <span class="badge bg-warning text-dark fw-bold text-wrap text-start">Tugas 30% | UTS 30% | UAS 40%</span>
                </div>
            </div>
        </div>
    </div>

    <!-- FORM INPUT KOLEKTIF -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-primary text-white border-0 py-3">
            <h5 class="card-title fw-bold m-0 text-white"><i class="fas fa-users me-2"></i> Daftar Santri</h5>
        </div>
        
        <form method="POST" action="">
            <!-- Kode Keamanan Yii2 Wajib Ada -->
            <input type="hidden" name="<?= Yii::$app->request->csrfParam; ?>" value="<?= Yii::$app->request->csrfToken; ?>" />
            
            <div class="card-body p-0 table-responsive">
                <table class="table table-striped table-hover m-0 align-middle">
                    <thead class="table-light text-center">
                        <tr>
                            <th style="width: 48px;">No</th>
                            <th class="text-start" style="min-width: 170px;">NIS &amp; Nama Santri</th>
                            <th class="text-info text-nowrap" style="min-width: 96px;">Tugas (30%)</th>
                            <th class="text-warning text-nowrap" style="min-width: 96px;">UTS (30%)</th>
                            <th class="text-danger text-nowrap" style="min-width: 96px;">UAS (40%)</th>
                            <th style="min-width: 170px;">Keterangan Tambahan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftarSantri)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada santri aktif di kelas ini.</td></tr>
                        <?php endif; ?>

                        <?php
                        $nilaiMap = \common\models\Nilai::find()
                            ->where(['pengampu_id' => $pengampu->id])
                            ->indexBy('santri_id')
                            ->all();
                        $no = 1;
                        foreach ($daftarSantri as $santri):
                            $nilaiLama = $nilaiMap[$santri->id] ?? null;
                        ?>
                            <tr>
                                <td class="text-center fw-bold"><?= $no++ ?></td>
                                <td>
                                    <span class="d-block fw-bold text-dark"><?= Html::encode($santri->nama_lengkap) ?></span>
                                    <small class="text-muted">NIS: <?= Html::encode($santri->nis) ?></small>
                                </td>
                                <td>
                                    <input type="number" step="0.1" min="0" max="100" class="form-control form-control-sm text-center fw-bold text-info" style="min-height:38px;" name="Nilai[<?= $santri->id ?>][nilai_tugas]" value="<?= $nilaiLama ? $nilaiLama->nilai_tugas : 0 ?>" required>
                                </td>
                                <td>
                                    <input type="number" step="0.1" min="0" max="100" class="form-control form-control-sm text-center fw-bold text-warning" style="min-height:38px;" name="Nilai[<?= $santri->id ?>][nilai_uts]" value="<?= $nilaiLama ? $nilaiLama->nilai_uts : 0 ?>" required>
                                </td>
                                <td>
                                    <input type="number" step="0.1" min="0" max="100" class="form-control form-control-sm text-center fw-bold text-danger" style="min-height:38px;" name="Nilai[<?= $santri->id ?>][nilai_uas]" value="<?= $nilaiLama ? $nilaiLama->nilai_uas : 0 ?>" required>
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm" style="min-height:38px;" name="Nilai[<?= $santri->id ?>][keterangan]" value="<?= $nilaiLama ? Html::encode($nilaiLama->keterangan) : '' ?>" placeholder="Catatan opsional...">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="card-footer bg-white text-end p-3">
                <button type="submit" class="btn btn-primary fw-bold px-4 py-2 shadow-sm rounded-pill w-100 w-sm-auto">
                    <i class="fas fa-save me-1"></i> Simpan &amp; Kalkulasi Nilai
                </button>
            </div>
        </form>
    </div>
</div>
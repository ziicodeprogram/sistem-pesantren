<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Buat Slip Gaji Guru / Pegawai';
$this->params['breadcrumbs'][] = ['label' => 'Payroll', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

// ========================================================
// 🌟 BIKIN LIST BULAN DINAMIS (SUPER FLEKSIBEL)
// ========================================================
$listBulanFilter = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];
$bulanSekarang = $listBulanFilter[date('n') - 1]; // Otomatis deteksi bulan saat ini
$tahunSekarang = date('Y'); // Otomatis deteksi tahun saat ini

$honorOptions = ['Gaji Pokok', 'Tunjangan Wali Kelas', 'Tunjangan Transport', 'Tunjangan Makan', 'Tunjangan Jabatan', 'Honor Jam Mengajar (HR)', 'Tunjangan Istri/Anak', 'Lainnya'];
?>

<div class="row justify-content-center">
    <div class="col-md-11">
        
        <!-- ======================================================= -->
        <!-- 🌟 KOTAK NOTIFIKASI (BIAR KETAHUAN KALAU ADA ERROR) 🌟  -->
        <!-- ======================================================= -->
        <?php if (Yii::$app->session->hasFlash('error')): ?>
            <div class="alert alert-danger shadow border-0 p-3 mb-4" style="border-radius: 12px; font-size: 1.1rem;">
                <i class="fas fa-times-circle mr-2 fa-lg"></i> <b>GAGAL MENYIMPAN!</b> <br>
                <small><?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('error')) ?></small>
            </div>
        <?php endif; ?>

        <?php if (Yii::$app->session->hasFlash('success')): ?>
            <div class="alert alert-success shadow border-0 p-3 mb-4" style="border-radius: 12px; font-size: 1.1rem;">
                <i class="fas fa-check-circle mr-2 fa-lg"></i> <?= \yii\helpers\HtmlPurifier::process(Yii::$app->session->getFlash('success')) ?>
            </div>
        <?php endif; ?>

        <div class="card shadow-lg border-0" style="border-radius: 12px; border-top: 5px solid #007bff !important;">
            <div class="card-header bg-white py-3">
                <h4 class="font-weight-bold text-dark m-0"><i class="fas fa-file-invoice-dollar text-primary mr-2"></i> Form Pembuatan Slip Gaji</h4>
            </div>

            <!-- 🌟 Sihir JS: Saat tombol simpan diklik, gabungkan input bulan dan tahun ke dalam input hidden 'bulan_gaji' 🌟 -->
            <form method="POST" action="<?= Url::to(['create']) ?>" onsubmit="document.getElementById('bulan_gaji_asli').value = document.getElementById('pilih_bulan').value + ' ' + document.getElementById('pilih_tahun').value;">
                <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                <div class="card-body p-4 bg-light">
                    
                    <div class="row">
                        <!-- BAGIAN KIRI: DATA PEGAWAI -->
                        <div class="col-md-5">
                            <h5 class="font-weight-bold text-secondary border-bottom pb-2 mb-3"><i class="fas fa-user-tie mr-1"></i> Data Penerima</h5>
                            
                            <div class="form-group">
                                <label>Tanggal Cetak</label>
                                <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            
                            <!-- 🌟 INPUT BULAN & TAHUN BEBAS KETIK 🌟 -->
                            <div class="form-group">
                                <label>Bulan Gaji</label>
                                <input type="hidden" name="bulan_gaji" id="bulan_gaji_asli">
                                <div class="d-flex">
                                    <select id="pilih_bulan" class="form-control mr-2 font-weight-bold text-dark" required>
                                        <?php foreach($listBulanFilter as $b): ?>
                                            <option value="<?= $b ?>" <?= $b == $bulanSekarang ? 'selected' : '' ?>><?= $b ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="number" id="pilih_tahun" class="form-control text-center font-weight-bold text-primary" value="<?= $tahunSekarang ?>" required style="width: 120px;" placeholder="Tahun">
                                </div>
                            </div>
                            
                            <?php if ($isPusat): ?>
                                <?php
                                $pesantrenId = \common\models\User::resolvePesantrenUnitId();
                                $allUnits = \common\models\UnitPendidikan::find()->orderBy(['id' => SORT_ASC])->all();
                                $tenantManager = Yii::$app->has('tenantManager') ? Yii::$app->tenantManager : null;
                                $planCategory = $tenantManager ? $tenantManager->getPlanCategory() : \common\models\saas\SaasPlan::CATEGORY_YAYASAN;
                                $isSekolahOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_SEKOLAH);
                                $isPesantrenOnly = ($planCategory === \common\models\saas\SaasPlan::CATEGORY_PESANTREN);
                                ?>
                                <div class="form-group">
                                    <label>Unit Pendidikan / Yayasan</label>
                                    <select name="kategori_unit" class="form-control" required>
                                        <option value="">-- Pilih Unit Pembayar --</option>
                                        <?php if (!$isPesantrenOnly): ?>
                                            <option value="Yayasan / Pusat">Yayasan / Pusat</option>
                                        <?php endif; ?>
                                        <?php foreach ($allUnits as $u):
                                            $nama = trim((string)$u->nama_unit);
                                            $upper = strtoupper($nama);
                                            $isPes = ((int)$u->id === $pesantrenId) || strpos($upper, 'MADIN') !== false || strpos($upper, 'DINIYAH') !== false || strpos($upper, 'PONDOK') !== false || strpos($upper, 'PESANTREN') !== false;
                                            if ($isPesantrenOnly && !$isPes) continue;
                                            if ($isSekolahOnly && $isPes) continue;
                                            if ($isPes) { $val = 'Madin'; $lbl = 'Madin / Pesantren (' . $nama . ')'; }
                                            elseif (preg_match('/\bMTS\b/i', $nama)) { $val = 'MTs'; $lbl = $nama; }
                                            elseif (preg_match('/\bMA\b/i', $nama)) { $val = 'MA'; $lbl = $nama; }
                                            else { $val = $nama; $lbl = $nama; }
                                        ?>
                                            <option value="<?= Html::encode($val) ?>" <?= ($isPesantrenOnly && $isPes) ? 'selected' : '' ?>><?= Html::encode($lbl) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info shadow-sm" style="border-radius: 8px;">
                                    <b>Unit Pembayar:</b> <?= Html::encode(strtoupper($unitAktif)) ?>
                                </div>
                            <?php endif; ?>

                            <!-- DROP DOWN NAMA GURU -->
                            <div class="form-group">
                                <label>Nama Guru / Pegawai</label>
                                <select name="guru_id" class="form-control font-weight-bold text-primary" required>
                                    <option value="">-- Pilih Guru di Unit Ini --</option>
                                    <?php foreach($guruList as $id => $nama): ?>
                                        <option value="<?= $id ?>"><?= Html::encode($nama) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Jabatan (Bebas Ketik)</label>
                                <input type="text" name="jabatan" class="form-control" placeholder="Contoh: Guru Mapel IPA / Wali Kelas">
                            </div>
                        </div>

                        <!-- BAGIAN KANAN: RINCIAN NOMINAL HONOR -->
                        <div class="col-md-7">
                            <h5 class="font-weight-bold text-success border-bottom pb-2 mb-3"><i class="fas fa-money-bill-wave mr-1"></i> Rincian Honor & Tunjangan</h5>
                            
                            <!-- LOOPING 5 SLOT HONOR -->
                            <?php for($i=1; $i<=5; $i++): ?>
                            <div class="row mb-2">
                                <div class="col-6">
                                    <input type="text" name="honor_<?= $i ?>_jenis" class="form-control form-control-sm" placeholder="Jenis Tunjangan <?= $i ?>" list="honorList">
                                </div>
                                <div class="col-6">
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-prepend"><span class="input-group-text font-weight-bold">Rp</span></div>
                                        <input type="number" name="honor_<?= $i ?>_nominal" class="form-control hitung-gaji text-right font-weight-bold text-success" value="0" min="0">
                                    </div>
                                </div>
                            </div>
                            <?php endfor; ?>

                            <datalist id="honorList">
                                <?php foreach($honorOptions as $opt) echo "<option value='$opt'>"; ?>
                            </datalist>

                            <h5 class="font-weight-bold text-danger border-bottom pb-2 mt-4 mb-3"><i class="fas fa-minus-circle mr-1"></i> Potongan</h5>
                            <div class="row mb-3">
                                <div class="col-6">
                                    <input type="text" name="potongan_keterangan" class="form-control form-control-sm" placeholder="Keterangan Potongan (Misal: Kasbon / Cicilan)">
                                </div>
                                <div class="col-6">
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-prepend"><span class="input-group-text font-weight-bold">Rp</span></div>
                                        <input type="number" name="potongan_nominal" class="form-control hitung-gaji text-right font-weight-bold text-danger" value="0" min="0">
                                    </div>
                                </div>
                            </div>

                            <!-- BOX TOTAL GAJI -->
                            <div class="bg-primary text-white p-3 rounded shadow-sm text-right mt-4">
                                <h6 class="font-weight-bold mb-1" style="opacity: 0.8; letter-spacing: 1px;">TOTAL TAKE HOME PAY</h6>
                                <h2 class="font-weight-bold m-0" id="tampilTotal">Rp 0</h2>
                            </div>

                        </div>
                    </div>

                </div>
                <div class="card-footer bg-white text-right p-3" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                    <a href="<?= Url::to(['index']) ?>" class="btn btn-default rounded-pill px-4 font-weight-bold border shadow-sm">Batal</a>
                    <button type="submit" class="btn btn-primary rounded-pill px-5 font-weight-bold shadow-sm ml-2">
                        <i class="fas fa-print mr-1"></i> Simpan & Buat Slip
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const inputs = document.querySelectorAll('.hitung-gaji');
        const tampilTotal = document.getElementById('tampilTotal');

        inputs.forEach(input => {
            input.addEventListener('input', function() {
                let totalTunjangan = 0;
                let potongan = 0;

                for(let i=1; i<=5; i++) {
                    let val = parseFloat(document.querySelector(`input[name="honor_${i}_nominal"]`).value) || 0;
                    totalTunjangan += val;
                }

                potongan = parseFloat(document.querySelector(`input[name="potongan_nominal"]`).value) || 0;

                let grandTotal = totalTunjangan - potongan;
                if(grandTotal < 0) grandTotal = 0;

                tampilTotal.innerHTML = 'Rp ' + grandTotal.toLocaleString('id-ID');
            });
        });
    });
</script>
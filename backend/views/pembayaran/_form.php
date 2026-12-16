<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\ArrayHelper;
use common\models\Tagihan;

/* @var $this yii\web\View */
/* @var $model common\models\Pembayaran */
/* @var $form yii\widgets\ActiveForm */

// =========================================================================
// 🌟 FIREWALL ROLE (ANTI KEBOCORAN TAGIHAN) 🌟
// =========================================================================
$user = Yii::$app->user->identity;
$role = strtolower(trim((string)($user->role ?? '')));

$isSuperAdmin     = ($user instanceof \common\models\User) ? $user->isSuperAdmin() : in_array($role, ['1', 'admin', 'superadmin'], true);
$isBendaharaPusat = ($user instanceof \common\models\User) ? $user->isBendaharaPusat() : in_array($role, ['bendahara_pusat', 'bendahara'], true);
$isUnitAdmin      = ($user instanceof \common\models\User) ? $user->isUnitAdmin() : (strpos($role, 'admin_') === 0);
$isBendaharaUnit  = ($user instanceof \common\models\User) ? $user->isBendaharaUnit() : (strpos($role, 'bendahara_') === 0 && !$isBendaharaPusat);

$searchQ = trim((string)Yii::$app->request->get('q', ''));
$limitRows = 200;

// Single SQL query dengan LEFT JOIN agregasi pembayaran Success (hilangkan 2N query & OOM)
$paidSub = (new \yii\db\Query())
    ->select([
        'tagihan_id',
        'total_terbayar' => new \yii\db\Expression("COALESCE(SUM(CASE WHEN status_transaksi = 'Success' THEN nominal_bayar ELSE 0 END), 0)"),
    ])
    ->from('pembayaran')
    ->groupBy('tagihan_id');

$queryTagihan = (new \yii\db\Query())
    ->select([
        't.id',
        't.santri_id',
        't.jenis_tagihan',
        't.nominal',
        't.status_tagihan',
        'nama_santri' => 's.nama_lengkap',
        'nis_santri' => 's.nis',
        'total_terbayar' => new \yii\db\Expression('COALESCE(p.total_terbayar, 0)'),
        'sisa_tagihan' => new \yii\db\Expression('GREATEST(0, t.nominal - COALESCE(p.total_terbayar, 0))'),
    ])
    ->from(['t' => 'tagihan'])
    ->leftJoin(['s' => 'santri'], 's.id = t.santri_id')
    ->leftJoin(['p' => $paidSub], 'p.tagihan_id = t.id')
    ->where(['!=', 't.status_tagihan', 'Lunas'])
    ->andWhere(new \yii\db\Expression('GREATEST(0, t.nominal - COALESCE(p.total_terbayar, 0)) > 0'));

if (!$isSuperAdmin && !$isBendaharaPusat) {
    if ($isUnitAdmin || $isBendaharaUnit) {
        $unitId = ($user instanceof \common\models\User) ? (int)$user->getMappedUnitId() : (int)preg_replace('/[^0-9]/', '', $role);
        $pesantrenUnitId = \common\models\User::resolvePesantrenUnitId();

        $isUserMadin = false;
        if ($unitId === $pesantrenUnitId || strpos($role, 'madin') !== false || strpos($role, 'pondok') !== false) {
            $isUserMadin = true;
        } elseif ($unitId > 0) {
            $unitData = \common\models\UnitPendidikan::findOne($unitId);
            if ($unitData && (stripos((string)$unitData->nama_unit, 'madin') !== false || stripos((string)$unitData->nama_unit, 'pondok') !== false || stripos((string)$unitData->nama_unit, 'pesantren') !== false)) {
                $isUserMadin = true;
            }
        }

        if ($isUserMadin) {
            $queryTagihan->andWhere([
                'or',
                ['s.unit_id' => $pesantrenUnitId],
                ['ilike', 't.jenis_tagihan', 'madin'],
                ['ilike', 't.jenis_tagihan', 'pondok'],
                ['ilike', 't.jenis_tagihan', 'pesantren'],
                ['ilike', 't.jenis_tagihan', 'top'],
                ['ilike', 't.jenis_tagihan', 'saku'],
                ['ilike', 't.jenis_tagihan', 'saldo'],
                ['ilike', 't.jenis_tagihan', 'deposit'],
            ]);
        } elseif ($unitId > 0) {
            $queryTagihan->andWhere(['s.unit_id' => $unitId]);
            $queryTagihan->andWhere([
                'and',
                ['not ilike', 't.jenis_tagihan', 'madin'],
                ['not ilike', 't.jenis_tagihan', 'pondok'],
                ['not ilike', 't.jenis_tagihan', 'pesantren'],
                ['not ilike', 't.jenis_tagihan', 'top'],
                ['not ilike', 't.jenis_tagihan', 'saku'],
                ['not ilike', 't.jenis_tagihan', 'saldo'],
                ['not ilike', 't.jenis_tagihan', 'deposit'],
            ]);
        } else {
            $queryTagihan->andWhere('0=1');
        }
    } else {
        $queryTagihan->andWhere('0=1');
    }
}

if ($searchQ !== '') {
    $queryTagihan->andWhere([
        'or',
        ['ilike', 's.nama_lengkap', $searchQ],
        ['ilike', 's.nis', $searchQ],
        ['ilike', 't.jenis_tagihan', $searchQ],
    ]);
}

$totalUnpaidMatched = (int)(clone $queryTagihan)->count();

// 🌟 SIAPKAN DATA UNTUK CHECKBOX (BATASI MAX 200 BARIS + PENCARIAN SERVER-SIDE) 🌟
$tagihans = $queryTagihan
    ->orderBy(['s.nama_lengkap' => SORT_ASC, 't.id' => SORT_DESC])
    ->limit($limitRows)
    ->all();

$dataTagihan = [];
$dataNominal = [];

foreach ($tagihans as $t) {
    $tid = (int)$t['id'];
    $namaSantri = !empty($t['nama_santri']) ? Html::encode(strtoupper((string)$t['nama_santri'])) : 'DATA SANTRI HILANG';
    $jenisEsc = Html::encode((string)$t['jenis_tagihan']);
    $nominalFormat = number_format((float)$t['nominal'], 0, ',', '.');
    $sisa = (float)$t['sisa_tagihan'];
    $sisaFormat = number_format($sisa, 0, ',', '.');
    $terbayar = (float)$t['total_terbayar'];

    if ($terbayar > 0) {
        $badgeCicilan = "<span class='badge badge-warning text-dark mr-1' style='font-size:10px;'><i class='fas fa-coins'></i> Cicilan</span>";
        $dataTagihan[$tid] = "{$badgeCicilan} <span class='font-weight-bold text-dark'>{$namaSantri}</span> — <small class='text-secondary'>{$jenisEsc}</small> <span class='float-right text-success font-weight-bold'>Rp {$sisaFormat} <small class='text-muted' style='font-size:11px;'>(Sisa Tagihan)</small></span>";
    } else {
        $dataTagihan[$tid] = "<span class='font-weight-bold text-dark'>{$namaSantri}</span> — <small class='text-secondary'>{$jenisEsc}</small> <span class='float-right text-success font-weight-bold'>Rp {$nominalFormat}</span>";
    }

    // Simpan nominal sisa untuk JS Kalkulator
    $dataNominal[$tid] = $sisa;
}

if ($model->isNewRecord) {
    if (empty($model->order_id)) $model->order_id = 'KASIR-' . date('YmdHis'); 
    if (empty($model->status_transaksi)) $model->status_transaksi = 'Success'; 
    if (empty($model->metode_pembayaran)) $model->metode_pembayaran = 'Kasir / Tunai'; 
    if (empty($model->waktu_bayar)) $model->waktu_bayar = date('Y-m-d H:i:s');
}
?>

<style>
    .hover-item { transition: background-color 0.2s ease; }
    .hover-item:hover { background-color: #f4fdf8; }
</style>

<div class="pembayaran-form">
    <div class="row justify-content-center">
        <div class="col-md-11">
            
            <div class="card card-outline card-success shadow-lg" style="border-radius: 12px;">
                <div class="card-header bg-white py-3">
                    <h3 class="card-title font-weight-bold text-dark">
                        <i class="fas fa-shopping-cart text-success mr-2"></i> Kasir Pembayaran Manual
                    </h3>
                </div>

                <?php $form = ActiveForm::begin(['options' => ['autocomplete' => 'off']]); ?>

                <div class="card-body p-4">
                    
                    <div class="alert alert-info text-sm shadow-sm" style="border-radius: 8px;">
                        <i class="fas fa-info-circle mr-1"></i> <b>Catatan:</b> 
                        Daftar tagihan sudah diurutkan berdasarkan nama santri. Silakan centang tagihan yang dibayar, dan nominal akan terakumulasi otomatis.
                    </div>

                    <div class="row mt-4">
                        
                        <!-- KOLOM KIRI (Daftar Tagihan Centang) -->
                        <div class="col-md-7 border-right pr-4">

                            <!-- PENCARIAN CEPAT (JS + SERVER-SIDE UNTUK >200 DATA) -->
                            <div class="input-group mb-2 shadow-sm" style="border-radius: 20px; overflow: hidden;">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span>
                                </div>
                                <input type="text" id="cari-tagihan" class="form-control border-left-0" value="<?= Html::encode($searchQ) ?>" placeholder="Ketik nama santri / NIS lalu Enter untuk cari di server..." style="box-shadow: none;">
                                <div class="input-group-append">
                                    <button type="button" id="btn-cari-server" class="btn btn-outline-success btn-sm font-weight-bold px-3">Cari</button>
                                </div>
                            </div>
                            <?php if ($totalUnpaidMatched > $limitRows): ?>
                                <div class="small text-muted mb-2">
                                    <i class="fas fa-info-circle text-info mr-1"></i> Menampilkan <?= count($dataTagihan) ?> dari <?= $totalUnpaidMatched ?> tagihan belum lunas. Gunakan kotak pencarian di atas untuk menyaring santri tertentu.
                                </div>
                            <?php endif; ?>

                            <!-- KOTAK SCROLL CHECKBOX -->
                            <div class="card shadow-none border mb-4">
                                <div class="card-body p-0" style="max-height: 400px; overflow-y: auto; overflow-x: hidden;">
                                    <?php if(empty($dataTagihan)): ?>
                                        <div class="text-center p-4 text-muted">
                                            <i class="fas fa-box-open fa-2x mb-2"></i><br>Seluruh tagihan santri sudah lunas.
                                        </div>
                                    <?php else: ?>
                                        <?= $form->field($model, 'tagihan_id')->checkboxList($dataTagihan, [
                                            'encode' => false,
                                            'item' => function($index, $label, $name, $checked, $value) use ($dataNominal) {
                                                $nominal = $dataNominal[$value] ?? 0;
                                                return "<div class='border-bottom p-2 hover-item item-tagihan'>
                                                            <div class='custom-control custom-checkbox ml-2'>
                                                                <input type='checkbox' class='custom-control-input cb-tagihan' id='cb-{$value}' name='{$name}' value='{$value}' data-nominal='{$nominal}'>
                                                                <label class='custom-control-label w-100' style='cursor:pointer; padding-top:2px;' for='cb-{$value}'>
                                                                    {$label}
                                                                </label>
                                                            </div>
                                                        </div>";
                                            }
                                        ])->label(false) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- KOLOM KANAN (Info Sistem & Kalkulator) -->
                        <div class="col-md-5 pl-4">
                            
                            <!-- KALKULATOR RAKSASA -->
                            <div class="card bg-success text-white shadow-sm mb-4" style="border-radius: 12px;">
                                <div class="card-body text-center py-4">
                                    <h6 class="text-uppercase mb-2 font-weight-bold" style="opacity: 0.9;">Total Akumulasi</h6>
                                    <?= $form->field($model, 'nominal_bayar')->textInput([
                                        'type' => 'number', 
                                        'readonly' => true, 
                                        'class' => 'form-control form-control-lg font-weight-bold text-center text-success border-0',
                                        'id' => 'nominal-bayar-input',
                                        'value' => 0, // Reset awal jadi 0
                                        'style' => 'font-size: 28px; border-radius: 8px; background-color: #fff;'
                                    ])->label(false) ?>
                                </div>
                            </div>

                            <h6 class="font-weight-bold text-secondary mb-3 border-bottom pb-2">
                                <i class="fas fa-cogs mr-1"></i> Rincian Transaksi
                            </h6>

                            <?= $form->field($model, 'waktu_bayar')->textInput([
                                'type' => 'datetime-local',
                                'value' => date('Y-m-d\TH:i', strtotime($model->waktu_bayar))
                            ])->label('Waktu Pembayaran') ?>

                            <?= $form->field($model, 'order_id')->textInput([
                                'maxlength' => true,
                                'readonly' => true,
                                'class' => 'form-control bg-light'
                            ])->label('Nomor Resi (Otomatis)') ?>

                            <?= $form->field($model, 'metode_pembayaran')->dropDownList([
                                'Kasir / Tunai' => 'Tunai (Bayar Langsung)',
                                'Transfer Bank (Manual)' => 'Transfer Bank (Manual)',
                                'Lainnya' => 'Lainnya...'
                            ])->label('Metode Bayar') ?>

                            <?= $form->field($model, 'status_transaksi')->hiddenInput(['value' => 'Success'])->label(false) ?>
                        </div>
                    </div>

                </div>

                <div class="card-footer bg-light border-0 d-flex justify-content-between p-3" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                    <?= Html::a('<i class="fas fa-arrow-left mr-1"></i> Batal', ['index'], ['class' => 'btn btn-default rounded-pill px-4 font-weight-bold']) ?>
                    <?= Html::submitButton('<i class="fas fa-save mr-1"></i> Proses Transaksi', ['class' => 'btn btn-success rounded-pill px-5 font-weight-bold shadow-sm', 'id' => 'btn-submit-bayar']) ?>
                </div>

                <?php ActiveForm::end(); ?>
            </div>

        </div>
    </div>
</div>

<!-- JAVASCRIPT: Kalkulator Otomatis & Fitur Pencarian Cepat -->
<?php
$js = <<<JS
    
    // 1. Kalkulator Otomatis: Setiap kali checkbox dicentang, akumulasi uangnya!
    $('.cb-tagihan').on('change', function() {
        var totalKeseluruhan = 0;
        
        // Loop semua checkbox yang statusnya "checked" (dicentang)
        $('.cb-tagihan:checked').each(function() {
            totalKeseluruhan += parseFloat($(this).data('nominal')) || 0;
        });
        
        // Masukkan hasilnya ke kolom kotak putih gede
        $('#nominal-bayar-input').val(totalKeseluruhan);
    });

    // 2. Fitur Pencarian Cepat (Ketik nama anak, list tersaring instan + Enter/klik Cari untuk pencarian server)
    $('#cari-tagihan').on('keyup', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            $('#btn-cari-server').trigger('click');
            return;
        }
        var value = $(this).val().toLowerCase();
        $('.item-tagihan').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
        });
    });

    $('#btn-cari-server').on('click', function() {
        var q = $.trim($('#cari-tagihan').val());
        var url = new URL(window.location.href);
        if (q) {
            url.searchParams.set('q', q);
        } else {
            url.searchParams.delete('q');
        }
        window.location.href = url.toString();
    });

    // 3. Validasi sebelum Checkout: Cegah sistem menyimpan kalau belum ada yang dicentang
    $('#btn-submit-bayar').on('click', function(e) {
        var dicentang = $('.cb-tagihan:checked').length;
        if (dicentang === 0) {
            e.preventDefault(); // Batalkan pengiriman form
            alert('Gagal: Silakan centang minimal 1 tagihan santri terlebih dahulu!');
        }
    });

JS;
$this->registerJs($js);
?>
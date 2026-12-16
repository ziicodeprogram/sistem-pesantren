<?php

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Kalender Kegiatan & Agenda';
$this->params['breadcrumbs'][] = $this->title;

// Daftar warna kategori pusat
$kategoriWarna = [
    'Libur' => '#dc3545', // Merah
    'Ujian' => '#ffc107', // Kuning
    'Kegiatan' => '#007bff', // Biru
    'Rapat' => '#28a745', // Hijau
    'Lainnya' => '#6c757d', // Abu-abu
];

$eventsUrl = Url::to(['agenda/json-agenda', 'unit_id' => $selectedUnitId]);
?>

<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js'></script>

<div class="agenda-index">

    <!-- 🌟 BANNER HAK AKSES & FILTER ROLE 🌟 -->
    <?php if ($isSuperAdmin): ?>
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px; background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); color: #fff;">
            <div class="card-body py-3 px-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center">
                    <div class="mb-2 mb-md-0">
                        <span class="badge badge-warning text-dark font-weight-bold px-3 py-2 mr-2" style="border-radius: 20px;">
                            <i class="fas fa-user-shield mr-1"></i> SUPER ADMIN
                        </span>
                        <span class="font-weight-bold text-white">Akses Penuh Seluruh Unit Pendidikan Pesantren</span>
                    </div>
                    <div class="d-flex align-items-center flex-wrap">
                        <label class="text-white font-weight-bold mb-0 mr-2 text-nowrap">
                            <i class="fas fa-filter mr-1"></i> Filter Unit:
                        </label>
                        <div class="btn-group flex-wrap">
                            <a href="<?= Url::to(['agenda/index']) ?>" class="btn btn-sm <?= ($selectedUnitId === null || $selectedUnitId === '') ? 'btn-light font-weight-bold text-primary shadow-sm' : 'btn-outline-light' ?> rounded-pill mr-1 mb-1 px-3">
                                <i class="fas fa-th-large mr-1"></i> Semua Unit
                            </a>
                            <a href="<?= Url::to(['agenda/index', 'unit_id' => 'global']) ?>" class="btn btn-sm <?= ($selectedUnitId === 'global' || $selectedUnitId === '0') ? 'btn-light font-weight-bold text-success shadow-sm' : 'btn-outline-light' ?> rounded-pill mr-1 mb-1 px-3">
                                <i class="fas fa-globe mr-1"></i> Umum Pesantren
                            </a>
                            <?php foreach ($listUnit as $u): ?>
                                <a href="<?= Url::to(['agenda/index', 'unit_id' => $u->id]) ?>" class="btn btn-sm <?= ($selectedUnitId == $u->id) ? 'btn-light font-weight-bold text-dark shadow-sm' : 'btn-outline-light' ?> rounded-pill mr-1 mb-1 px-3">
                                    <i class="fas fa-school mr-1"></i> <?= Html::encode($u->nama_unit) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-primary border-0 shadow-sm d-flex align-items-center justify-content-between mb-4" style="border-radius: 12px; background-color: #e8f4fd;">
            <div class="d-flex align-items-center">
                <div class="mr-3 text-primary" style="font-size: 1.8rem;">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div>
                    <h6 class="mb-0 font-weight-bold text-primary">
                        <i class="fas fa-school mr-1"></i> Mode Unit: <?= Html::encode($userUnitModel ? $userUnitModel->nama_unit : 'Unit Anda') ?>
                    </h6>
                    <small class="text-muted">Data kalender telah diisolasi. Anda hanya dapat melihat agenda unit Anda serta agenda umum seluruh pesantren.</small>
                </div>
            </div>
            <span class="badge badge-success px-3 py-2 font-weight-bold" style="border-radius: 20px;">
                <i class="fas fa-lock mr-1"></i> Data Terisolasi Aman
            </span>
        </div>
    <?php endif; ?>

    <div class="row">
        
        <!-- PANEL KIRI: INFO & AGENDA TERDEKAT -->
        <div class="col-md-3">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white border-0 pt-4 pb-0 text-center">
                    <?= Html::a('<i class="fas fa-plus-circle mr-1"></i> Tambah Agenda', ['create'], ['class' => 'btn btn-primary btn-block font-weight-bold shadow-sm rounded-pill py-2']) ?>
                </div>
                <div class="card-body">
                    <h6 class="font-weight-bold text-dark border-bottom pb-2 mb-3"><i class="fas fa-tags mr-1 text-info"></i> Label Kegiatan</h6>
                    <ul class="list-unstyled">
                        <?php foreach($kategoriWarna as $label => $warna): ?>
                            <li class="mb-2 d-flex align-items-center">
                                <i class="fas fa-square mr-2" style="color: <?= $warna ?>; font-size: 1.1rem;"></i>
                                <span class="font-weight-bold text-secondary"><?= $label ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-header bg-info text-white d-flex justify-content-between align-items-center" style="border-radius: 12px 12px 0 0;">
                    <h6 class="m-0 font-weight-bold"><i class="fas fa-bell mr-1"></i> Agenda Terdekat</h6>
                    <span class="badge badge-light text-info font-weight-bold"><?= count($agendaTerdekat) ?></span>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush" style="border-radius: 0 0 12px 12px; overflow: hidden;">
                        <?php if(empty($agendaTerdekat)): ?>
                            <li class="list-group-item text-muted text-center py-4 font-italic">
                                <i class="far fa-calendar-times d-block mb-2" style="font-size: 2rem; color: #ccc;"></i>
                                Tidak ada agenda terdekat.
                            </li>
                        <?php else: ?>
                            <?php foreach($agendaTerdekat as $at): ?>
                                <?php 
                                    $warnaBadge = !empty($at->warna) ? $at->warna : (isset($kategoriWarna[$at->kategori]) ? $kategoriWarna[$at->kategori] : '#007bff'); 
                                ?>
                                <a href="<?= Url::to(['view', 'id' => $at->id]) ?>" class="list-group-item list-group-item-action border-0 border-bottom p-3">
                                    <div class="d-flex w-100 justify-content-between align-items-start mb-1">
                                        <h6 class="mb-0 font-weight-bold text-dark text-truncate" style="max-width: 170px;">
                                            <?= Html::encode($at->nama_kegiatan) ?>
                                        </h6>
                                        <span class="badge badge-light border" style="color: <?= $warnaBadge ?>;"><i class="fas fa-circle"></i></span>
                                    </div>
                                    <div class="mb-1">
                                        <?php if ($at->isGlobal()): ?>
                                            <span class="badge badge-success px-2 py-1" style="font-size: 0.72rem; border-radius: 10px;">
                                                <i class="fas fa-globe mr-1"></i> Umum Pesantren
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-primary px-2 py-1" style="font-size: 0.72rem; border-radius: 10px;">
                                                <i class="fas fa-school mr-1"></i> <?= Html::encode($at->unit ? $at->unit->nama_unit : 'Unit ' . $at->unit_id) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted d-block">
                                        <i class="far fa-calendar-alt mr-1 text-secondary"></i> 
                                        <?= date('d M Y', strtotime($at->tanggal_mulai)) ?>
                                        <?php if ($at->tanggal_mulai !== $at->tanggal_selesai): ?>
                                            - <?= date('d M Y', strtotime($at->tanggal_selesai)) ?>
                                        <?php endif; ?>
                                    </small>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>

        <!-- PANEL KANAN: FULLCALENDAR -->
        <div class="col-md-9">
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-body p-4">
                    <div id='calendar'></div>
                </div>
            </div>
        </div>

    </div>
</div>

<style>
    .fc .fc-toolbar-title { font-weight: 700; color: #343a40; font-size: 1.5rem; text-transform: uppercase; }
    .fc .fc-button-primary { background-color: #f8f9fa; color: #343a40; border-color: #dee2e6; font-weight: bold; text-transform: capitalize;}
    .fc .fc-button-primary:hover { background-color: #e2e6ea; border-color: #dae0e5; color: #343a40;}
    .fc .fc-button-primary:not(:disabled).fc-button-active { background-color: #007bff; border-color: #007bff; color: #fff;}
    .fc-event { cursor: pointer; border-radius: 6px; padding: 3px 6px; font-size: 0.85rem; font-weight: 600; border: none; box-shadow: 0 2px 4px rgba(0,0,0,0.1); transition: transform 0.15s ease; }
    .fc-event:hover { transform: translateY(-1px); filter: brightness(1.05); }
    .fc-daygrid-day-number { color: #495057; font-weight: 600; text-decoration: none; }
    .fc-col-header-cell-cushion { color: #495057; text-transform: uppercase; font-size: 0.85rem; padding: 10px 0; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        themeSystem: 'bootstrap',
        locale: 'id',
        height: 720,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,listMonth'
        },
        buttonText: {
            today: 'Hari Ini',
            month: 'Bulan',
            list: 'Daftar Agenda'
        },
        events: '<?= $eventsUrl ?>', 
        
        dateClick: function(info) {
            var urlCreate = '<?= Url::to(['agenda/create']) ?>';
            var pemisah = urlCreate.indexOf('?') !== -1 ? '&' : '?';
            window.location.href = urlCreate + pemisah + 'date=' + info.dateStr;
        },
        
        eventDidMount: function(info) {
            if (info.event.extendedProps && info.event.extendedProps.unit_nama) {
                info.el.setAttribute('title', info.event.title + ' (' + info.event.extendedProps.unit_nama + ')');
            }
        }
    });
    calendar.render();
});
</script>
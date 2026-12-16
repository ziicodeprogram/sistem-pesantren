<?php

use common\models\Guru;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\ArrayHelper;

$this->title = 'Data Guru / Pendidik';
$this->params['breadcrumbs'][] = $this->title;

// =========================================================
// 1. SENSOR OTORITAS & DETEKSI UNIT
// =========================================================
$user = Yii::$app->user->identity;
$isSuperadmin = ($user->role == 1 || strtolower($user->role) === 'admin');
$userUnitId = method_exists($user, 'getMappedUnitId') ? $user->getMappedUnitId() : $user->unit_id;
$roleUser = strtolower(trim((string)$user->role));

if (empty($userUnitId) && strpos($roleUser, 'admin_') === 0) {
    $userUnitId = (int)substr($roleUser, 6);
}

$isAdminMadin = (!$isSuperadmin && ($roleUser === 'admin_3' || $userUnitId == 3));
$isAdminFormal = (!$isSuperadmin && !$isAdminMadin);


// =========================================================
// 3. MESIN STATISTIK KARTU (GLOW UP UI VERSION)
// =========================================================
$statsHTML = '';

if ($isSuperadmin) {
    // KARTU 1: TOTAL GLOBAL
    $tAll = Guru::find()->count();
    $lAll = Guru::find()->where(['jenis_kelamin' => 'L'])->count();
    $pAll = Guru::find()->where(['jenis_kelamin' => 'P'])->count();

    $statsHTML .= "
    <div class='col-12 col-sm-6 col-md-4 col-lg-3'>
        <div class='info-box mb-4 shadow-sm hover-card' style='border-radius: 12px; border: 1px solid #e9ecef; background: #fff;'>
            <span class='info-box-icon bg-primary elevation-1' style='border-radius: 12px;'><i class='fas fa-users'></i></span>
            <div class='info-box-content'>
                <span class='info-box-text font-weight-bold text-uppercase text-muted' style='font-size: 11px; letter-spacing: 0.5px;'>Total Guru Global</span>
                <span class='info-box-number text-dark' style='font-size: 1.8rem; line-height: 1.1; margin-top: 5px;'>{$tAll} <small style='font-size: 12px; font-weight: normal; color: #6c757d;'>Orang</small></span>
                <div class='mt-2 pt-2 border-top' style='font-size: 13px;'>
                    <span class='text-info font-weight-bold'><i class='fas fa-male'></i> {$lAll}</span> <span class='text-muted'>Laki</span>
                    <span class='mx-1 text-muted'>|</span>
                    <span class='text-danger font-weight-bold'><i class='fas fa-female'></i> {$pAll}</span> <span class='text-muted'>Prp</span>
                </div>
            </div>
        </div>
    </div>";

    // KARTU 2+: TOTAL PER UNIT
    $units = \common\models\UnitPendidikan::find()->all();
    $colors = ['bg-warning', 'bg-success', 'bg-info', 'bg-danger'];
    $i = 0;
    
    foreach ($units as $u) {
        $guruIdsDiUnitIni = \common\models\GuruUnit::find()
            ->select('guru_id')
            ->where(['unit_id' => $u->id])
            ->distinct()
            ->column();
        
        $queryUnit = Guru::find()->where(['or', 
            ['id' => $guruIdsDiUnitIni], 
            ['unit_id' => $u->id]
        ]);
        
        $tU = (clone $queryUnit)->count();
        
        if ($tU > 0) {
            $lU = (clone $queryUnit)->andWhere(['jenis_kelamin' => 'L'])->count();
            $pU = (clone $queryUnit)->andWhere(['jenis_kelamin' => 'P'])->count();
            
            $bg = $colors[$i % count($colors)];
            $ikon = ($u->id == 3) ? 'fa-moon' : 'fa-school';
            $ikonColor = ($bg == 'bg-warning') ? 'text-white' : '';

            $statsHTML .= "
            <div class='col-12 col-sm-6 col-md-4 col-lg-3'>
                <div class='info-box mb-4 shadow-sm hover-card' style='border-radius: 12px; border: 1px solid #e9ecef; background: #fff;'>
                    <span class='info-box-icon {$bg} elevation-1' style='border-radius: 12px;'><i class='fas {$ikon} {$ikonColor}'></i></span>
                    <div class='info-box-content'>
                        <span class='info-box-text font-weight-bold text-uppercase text-muted' style='font-size: 11px; letter-spacing: 0.5px;'>Pengajar {$u->nama_unit}</span>
                        <span class='info-box-number text-dark' style='font-size: 1.8rem; line-height: 1.1; margin-top: 5px;'>{$tU} <small style='font-size: 12px; font-weight: normal; color: #6c757d;'>Orang</small></span>
                        <div class='mt-2 pt-2 border-top' style='font-size: 13px;'>
                            <span class='text-info font-weight-bold'><i class='fas fa-male'></i> {$lU}</span> <span class='text-muted'>Laki</span>
                            <span class='mx-1 text-muted'>|</span>
                            <span class='text-danger font-weight-bold'><i class='fas fa-female'></i> {$pU}</span> <span class='text-muted'>Prp</span>
                        </div>
                    </div>
                </div>
            </div>";
            $i++;
        }
    }
} else {
    // KARTU LOKAL (Khusus Admin Unit)
    $myUnitIdLokal = $isAdminMadin ? 3 : $userUnitId;
    
    $guruIdsYangNgajarLokal = \common\models\GuruUnit::find()
        ->select('guru_id')
        ->where(['unit_id' => $myUnitIdLokal])
        ->distinct()
        ->column();

    $queryLokal = Guru::find()->where(['or', 
        ['id' => $guruIdsYangNgajarLokal], 
        ['unit_id' => $myUnitIdLokal]
    ]);

    $tLokal = (clone $queryLokal)->count();
    $lLokal = (clone $queryLokal)->andWhere(['jenis_kelamin' => 'L'])->count();
    $pLokal = (clone $queryLokal)->andWhere(['jenis_kelamin' => 'P'])->count();

    $statsHTML .= "
    <div class='col-12 col-sm-6 col-md-4 col-lg-3'>
        <div class='info-box mb-4 shadow-sm hover-card' style='border-radius: 12px; border: 1px solid #e9ecef; background: #fff;'>
            <span class='info-box-icon bg-primary elevation-1' style='border-radius: 12px;'><i class='fas fa-chalkboard-teacher'></i></span>
            <div class='info-box-content'>
                <span class='info-box-text font-weight-bold text-uppercase text-muted' style='font-size: 11px; letter-spacing: 0.5px;'>Pengajar Unit Anda</span>
                <span class='info-box-number text-dark' style='font-size: 1.8rem; line-height: 1.1; margin-top: 5px;'>{$tLokal} <small style='font-size: 12px; font-weight: normal; color: #6c757d;'>Orang</small></span>
                <div class='mt-2 pt-2 border-top' style='font-size: 13px;'>
                    <span class='text-info font-weight-bold'><i class='fas fa-male'></i> {$lLokal}</span> <span class='text-muted'>Laki</span>
                    <span class='mx-1 text-muted'>|</span>
                    <span class='text-danger font-weight-bold'><i class='fas fa-female'></i> {$pLokal}</span> <span class='text-muted'>Prp</span>
                </div>
            </div>
        </div>
    </div>";
}

// =========================================================
// 4. PERAKITAN KOLOM TABEL 
// =========================================================
$gridColumns = [
    ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 5%;']],
    [
        'label' => 'Foto',
        'format' => 'raw',
        'value' => function ($model) {
            if ($model->foto) {
                return Html::img('@web/uploads/guru/' . $model->foto, ['class' => 'img-circle elevation-1', 'style' => 'width: 45px; height: 45px; object-fit: cover; border: 2px solid #fff;']);
            }
            return '<img src="https://ui-avatars.com/api/?name='.urlencode($model->nama_lengkap).'&background=random" class="img-circle elevation-1" style="width: 45px; height: 45px; border: 2px solid #fff;">';
        },
        'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 8%;'],
    ],
    [
        'attribute' => 'nip',
        'label' => 'NIP',
        'contentOptions' => ['style' => 'vertical-align: middle; font-weight: bold; width: 10%;'],
    ],
    [
        'attribute' => 'nama_lengkap',
        'label' => 'Nama Lengkap',
        'contentOptions' => ['style' => 'vertical-align: middle; font-weight: 600; color: #343a40; width: 25%;'],
    ],
    [
        'attribute' => 'no_telepon',
        'label' => 'No. Telepon',
        'contentOptions' => ['style' => 'vertical-align: middle; width: 12%;'],
    ],
];

// Kolom Unit Utama (HANYA SUPERADMIN)
if ($isSuperadmin) {
    $listUnitFormal = isset($units) ? ArrayHelper::map($units, 'id', 'nama_unit') : ArrayHelper::map(\common\models\UnitPendidikan::find()->all(), 'id', 'nama_unit');
    $gridColumns[] = [
        'attribute' => 'unit_id',
        'label' => 'Unit Utama',
        'filter' => $listUnitFormal,
        'format' => 'raw',
        'value' => function($model) {
            return $model->unit 
                ? '<span class="badge badge-light border px-2 py-1 shadow-sm" style="font-size:12px;"><i class="fas fa-school text-warning mr-1"></i> ' . Html::encode($model->unit->nama_unit) . '</span>' 
                : '<span class="badge badge-secondary px-2 py-1 shadow-sm"><i class="fas fa-question-circle mr-1"></i> Belum diset</span>';
        },
        'contentOptions' => ['style' => 'vertical-align: middle; width: 15%;'],
    ];
}

// Preload User map untuk mencegah N+1 query pada kolom Status Akun GPS
$guruUserIds = array_values(array_unique(array_filter(ArrayHelper::getColumn($dataProvider->getModels(), 'user_id'))));
$userMapById = !empty($guruUserIds)
    ? ArrayHelper::map(\common\models\User::find()->select(['id', 'username'])->where(['id' => $guruUserIds])->asArray()->all(), 'id', 'username')
    : [];

// 🌟 TAMBAHAN KOLOM: STATUS TAUTAN AKUN GPS 🌟
$gridColumns[] = [
    'attribute' => 'user_id',
    'label' => 'Status Akun GPS',
    'format' => 'raw',
    'value' => function($model) use ($userMapById) {
        if ($model->user_id) {
            $username = $userMapById[$model->user_id] ?? ('ID: ' . $model->user_id);
            return "<span class='badge badge-info px-3 py-1 shadow-sm' style='border-radius: 20px;'><i class='fas fa-link mr-1'></i> Tertaut (" . Html::encode($username) . ")</span>";
        } else {
            return "<span class='badge badge-warning px-3 py-1 shadow-sm text-dark' style='border-radius: 20px;'><i class='fas fa-exclamation-triangle mr-1'></i> Belum Ada Akun</span>";
        }
    },
    'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 12%;'],
];

$gridColumns[] = [
    'attribute' => 'status_aktif',
    'label' => 'Status',
    'format' => 'raw',
    'value' => function($model) {
        return $model->status_aktif == 1 
            ? '<span class="badge badge-success px-3 py-1 shadow-sm" style="border-radius: 20px;"><i class="fas fa-check mr-1"></i> Aktif</span>' 
            : '<span class="badge badge-danger px-3 py-1 shadow-sm" style="border-radius: 20px;"><i class="fas fa-times mr-1"></i> Non-Aktif</span>';
    },
    'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 10%;'],
];

$gridColumns[] = [
    'class' => ActionColumn::className(),
    'header' => 'Aksi',
    'urlCreator' => function ($action, Guru $model, $key, $index, $column) {
        return Url::toRoute([$action, 'id' => $model->id]);
     },
    'contentOptions' => ['class' => 'text-center', 'style' => 'vertical-align: middle; width: 10%; white-space: nowrap;'],
    'buttonOptions' => ['class' => 'btn btn-sm btn-light border shadow-sm mx-1', 'style' => 'border-radius: 6px;']
];
?>



<div class="guru-index">

    <div class="row">
        <?= $statsHTML ?>
    </div>
    
    <div class="card card-outline card-primary shadow-sm mt-1" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white border-bottom-0 py-3 d-flex justify-content-between align-items-center">
            <h3 class="card-title m-0 font-weight-bold text-dark"><i class="fas fa-chalkboard-teacher text-primary mr-2"></i> Daftar Induk Guru</h3>
            <div class="card-tools m-0">
                <?= Html::a('<i class="fas fa-plus mr-1"></i> Tambah Guru', ['create'], ['class' => 'btn btn-primary btn-sm font-weight-bold shadow-sm rounded-pill px-3 mr-1']) ?>
                <?= Html::a(
                    '<i class="fas fa-file-excel mr-1"></i> Export Excel', 
                    array_merge(['index'], Yii::$app->request->queryParams, ['export' => 'excel']), 
                    ['class' => 'btn btn-success btn-sm font-weight-bold shadow-sm rounded-pill px-3']
                ) ?>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                // Layout dimodifikasi agar letak Pager (Pagination) berada di tengah kotak footer putih
                'layout' => "{items}\n<div class='card-footer bg-white d-flex justify-content-center align-items-center py-4 border-top-0'>{pager}</div>",
                'tableOptions' => ['class' => 'table table-hover align-middle m-0'],
                // Konfigurasi Pager (Tombol Next/Prev) yang super elegan
                'pager' => [
                    'options' => ['class' => 'pagination pagination-md m-0'],
                    'linkContainerOptions' => ['class' => 'page-item mx-1'],
                    'linkOptions' => ['class' => 'page-link rounded shadow-sm font-weight-bold text-primary', 'style' => 'border: 1px solid #dee2e6;'],
                    'disabledListItemSubTagOptions' => ['tag' => 'a', 'class' => 'page-link rounded text-muted bg-light', 'style' => 'border: 1px solid #dee2e6;'],
                    'prevPageLabel' => '<i class="fas fa-chevron-left mr-1"></i> Sebelumnya',
                    'nextPageLabel' => 'Selanjutnya <i class="fas fa-chevron-right ml-1"></i>',
                ],
                'columns' => $gridColumns, 
            ]); ?>
        </div>
    </div>
</div>
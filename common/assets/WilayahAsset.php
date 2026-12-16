<?php

namespace common\assets;

use yii\web\AssetBundle;

/**
 * Shared cascading Indonesian region (Wilayah) dropdown asset bundle.
 * Single source of truth across backend and frontend (CQ-02).
 */
class WilayahAsset extends AssetBundle
{
    public $sourcePath = '@common/assets/js';

    public $js = [
        'wilayah-dropdown.js',
    ];

    public $depends = [
        'yii\web\JqueryAsset',
    ];
}

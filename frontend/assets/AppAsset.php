<?php

namespace frontend\assets;

use yii\web\AssetBundle;

/**
 * Main frontend application asset bundle.
 */
class AppAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [];
    public $js = [];
    public $depends = [
        'yii\web\YiiAsset',
        'yii\bootstrap5\BootstrapAsset',
        'yii\bootstrap5\BootstrapPluginAsset',
    ];

    public function init()
    {
        parent::init();
        
        // 🌟 Auto Cache-Busting via filemtime timestamp
        // Menjamin browser pengguna SELALU mengambil CSS & JS animasi paling baru tanpa tertahan cache lama
        $cssPath = \Yii::getAlias('@webroot/css/site.css');
        $jsPath = \Yii::getAlias('@webroot/js/site.js');
        $pwaPath = \Yii::getAlias('@webroot/js/pwa-install.js');
        $cssVer = file_exists($cssPath) ? filemtime($cssPath) : time();
        $jsVer = file_exists($jsPath) ? filemtime($jsPath) : time();
        $pwaVer = file_exists($pwaPath) ? filemtime($pwaPath) : time();

        $this->css = [
            'css/site.css?v=' . $cssVer . '_rev8',
        ];
        $this->js = [
            'js/site.js?v=' . $jsVer . '_rev8',
            'js/pwa-install.js?v=' . $pwaVer,
        ];
    }
}

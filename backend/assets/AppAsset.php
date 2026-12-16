<?php

namespace backend\assets;

use yii\web\AssetBundle;

/**
 * Main backend application asset bundle.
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

        // Auto cache-busting via filemtime so browsers immediately load the latest backend CSS & JS
        $cssPath = \Yii::getAlias('@webroot/css/site.css');
        $jsPath = \Yii::getAlias('@webroot/js/site.js');
        $pwaPath = \Yii::getAlias('@webroot/js/pwa-install.js');
        $cssVer = file_exists($cssPath) ? filemtime($cssPath) : time();
        $jsVer = file_exists($jsPath) ? filemtime($jsPath) : time();
        $pwaVer = file_exists($pwaPath) ? filemtime($pwaPath) : time();

        $this->css = [
            'css/site.css?v=' . $cssVer . '_v5',
        ];
        $this->js = [
            'js/site.js?v=' . $jsVer . '_v5',
            'js/pwa-install.js?v=' . $pwaVer,
        ];
    }
}

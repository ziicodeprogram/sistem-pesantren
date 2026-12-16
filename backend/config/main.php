<?php

$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);

$webSec = require __DIR__ . '/../../common/config/web-security.php';
$isHttps = $webSec['isHttps'];

return [
    'id' => 'app-backend',
    'basePath' => dirname(__DIR__),
    'controllerNamespace' => 'backend\controllers',
    'bootstrap' => ['log'],
    'modules' => [],
    'components' => [
        'request' => [
            'csrfParam' => '_csrf-backend',
            'csrfCookie' => [
                'httpOnly' => true,
                'secure' => $isHttps,
                'sameSite' => \yii\web\Cookie::SAME_SITE_LAX,
            ],
        ],
        'response' => [
            'on beforeSend' => $webSec['responseBeforeSend'],
        ],
        'user' => [
            'identityClass' => 'common\models\User',
            'enableAutoLogin' => true,
            'identityCookie' => [
                'name' => '_identity-backend',
                'httpOnly' => true,
                'secure' => $isHttps,
                'sameSite' => \yii\web\Cookie::SAME_SITE_LAX,
            ],
        ],
        // Komponen Autentikasi Super Admin SaaS Platform (Terpisah Total dari Tenant)
        'saasAdmin' => [
            'class' => 'yii\web\User',
            'identityClass' => 'common\models\saas\SaasAdmin',
            'enableAutoLogin' => true,
            'identityCookie' => [
                'name' => '_identity-saas-platform',
                'httpOnly' => true,
                'secure' => $isHttps,
                'sameSite' => \yii\web\Cookie::SAME_SITE_STRICT,
            ],
            'idParam' => '__saas_admin_id',
            'loginUrl' => ['/saas-auth/login'],
        ],
        'session' => [
            'name' => 'advanced-backend',
            'cookieParams' => [
                'httpOnly' => true,
                'secure' => $isHttps,
                'sameSite' => \yii\web\Cookie::SAME_SITE_LAX,
            ],
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                    'maxFileSize' => 5120,
                    'maxLogFiles' => 5,
                ],
            ],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'view' => [
            'theme' => [
                'pathMap' => [
                    '@app/views' => '@app/views',
                ],
            ],
        ],
    ],
    'as tenantAccessGuard' => [
        'class' => \backend\components\TenantAccessGuard::class,
    ],
    'as editorWebGuard' => [
        'class' => \backend\components\EditorWebAccessFilter::class,
    ],
    'as pengasuhGuard' => [
        'class' => \backend\components\PengasuhAccessFilter::class,
    ],
    'params' => $params,
];

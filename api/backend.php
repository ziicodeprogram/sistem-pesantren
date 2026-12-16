<?php

// Vercel serverless entrypoint for Yii2 Backend
if (!is_dir('/tmp/yii-backend-runtime')) {
    @mkdir('/tmp/yii-backend-runtime', 0777, true);
}
if (!is_dir('/tmp/yii-sessions')) {
    @mkdir('/tmp/yii-sessions', 0777, true);
}
@session_save_path('/tmp/yii-sessions');

$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../backend/web/index.php';
$_SERVER['SCRIPT_NAME'] = '/backend/index.php';
$_SERVER['PHP_SELF'] = '/backend/index.php';

require __DIR__ . '/../common/config/env.php';

$appDebug = filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN);
$appEnv = getenv('APP_ENV') ?: 'prod';

defined('YII_DEBUG') or define('YII_DEBUG', $appDebug);
defined('YII_ENV') or define('YII_ENV', $appEnv);

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';
require __DIR__ . '/../common/config/bootstrap.php';
require __DIR__ . '/../backend/config/bootstrap.php';

$config = yii\helpers\ArrayHelper::merge(
    require __DIR__ . '/../common/config/main.php',
    require __DIR__ . '/../common/config/main-local.php',
    require __DIR__ . '/../backend/config/main.php',
    require __DIR__ . '/../backend/config/main-local.php',
    [
        'runtimePath' => '/tmp/yii-backend-runtime',
        'components' => [
            'request' => [
                'baseUrl' => '/backend',
            ],
            'cache' => [
                'class' => \yii\caching\FileCache::class,
                'cachePath' => '/tmp/yii-backend-runtime/cache',
            ],
            'log' => [
                'targets' => [
                    [
                        'class' => \yii\log\FileTarget::class,
                        'levels' => ['error', 'warning'],
                        'logFile' => '/tmp/yii-backend-runtime/app.log',
                    ],
                ],
            ],
        ],
    ]
);

(new yii\web\Application($config))->run();

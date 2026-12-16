<?php

// Vercel serverless entrypoint for Yii2 Frontend
if (!is_dir('/tmp/yii-frontend-runtime')) {
    @mkdir('/tmp/yii-frontend-runtime', 0777, true);
}
if (!is_dir('/tmp/yii-sessions')) {
    @mkdir('/tmp/yii-sessions', 0777, true);
}
@session_save_path('/tmp/yii-sessions');

$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../frontend/web/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require __DIR__ . '/../common/config/env.php';

$appDebug = filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN);
$appEnv = getenv('APP_ENV') ?: 'prod';

defined('YII_DEBUG') or define('YII_DEBUG', $appDebug);
defined('YII_ENV') or define('YII_ENV', $appEnv);

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';
require __DIR__ . '/../common/config/bootstrap.php';
require __DIR__ . '/../frontend/config/bootstrap.php';

$config = yii\helpers\ArrayHelper::merge(
    require __DIR__ . '/../common/config/main.php',
    require __DIR__ . '/../common/config/main-local.php',
    require __DIR__ . '/../frontend/config/main.php',
    require __DIR__ . '/../frontend/config/main-local.php',
    [
        'runtimePath' => '/tmp/yii-frontend-runtime',
        'components' => [
            'cache' => [
                'class' => \yii\caching\FileCache::class,
                'cachePath' => '/tmp/yii-frontend-runtime/cache',
            ],
            'log' => [
                'targets' => [
                    [
                        'class' => \yii\log\FileTarget::class,
                        'levels' => ['error', 'warning'],
                        'logFile' => '/tmp/yii-frontend-runtime/app.log',
                    ],
                ],
            ],
        ],
    ]
);

(new yii\web\Application($config))->run();

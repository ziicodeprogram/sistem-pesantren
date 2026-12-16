<?php

$cookieKey = getenv('FRONTEND_COOKIE_VALIDATION_KEY') ?: '';
if ($cookieKey === '') {
    throw new \RuntimeException('FRONTEND_COOKIE_VALIDATION_KEY environment variable is required.');
}

$config = [
    'components' => [
        'request' => [
            'cookieValidationKey' => $cookieKey,
        ],
    ],
];

if (YII_ENV_DEV && YII_DEBUG) {
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => \yii\debug\Module::class,
        'allowedIPs' => ['127.0.0.1', '::1'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => \yii\gii\Module::class,
        'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}

return $config;

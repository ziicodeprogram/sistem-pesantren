<?php

return [
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'vendorPath' => dirname(dirname(__DIR__)) . '/vendor',
    'bootstrap' => [
        'tenantManager',
    ],
    'components' => [
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],
        'tenantManager' => [
            'class' => \common\components\tenant\TenantManager::class,
            'mainDomain' => 'cendekia.id',
            'defaultTenantCode' => 'darulhikmah',
        ],
        'tenantProvisioner' => [
            'class' => \common\components\tenant\TenantProvisioner::class,
        ],
    ],
];

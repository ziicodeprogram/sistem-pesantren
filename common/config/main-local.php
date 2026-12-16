<?php

$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '5432';
$dbName = getenv('DB_NAME') ?: 'sistem_pesantren';
$dbUser = getenv('DB_USER') ?: 'postgres';
$dbPass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$dbSslMode = getenv('DB_SSLMODE') ?: '';
$dsn = "pgsql:host={$dbHost};port={$dbPort};dbname={$dbName}" . ($dbSslMode !== '' ? ";sslmode={$dbSslMode}" : '');
$useFileTransport = filter_var(getenv('MAILER_USE_FILE_TRANSPORT') ?: 'true', FILTER_VALIDATE_BOOLEAN);

return [
    'components' => [
        'db' => [
            'class' => \yii\db\Connection::class,
            'dsn' => $dsn,
            'username' => $dbUser,
            'password' => $dbPass,
            'charset' => 'utf8',
            'enableSchemaCache' => !YII_DEBUG,
            'schemaCacheDuration' => 3600,
            'schemaCache' => 'cache',
            'attributes' => [
                \PDO::ATTR_TIMEOUT => 10,
            ],
        ],
        'mailer' => [
            'class' => \yii\symfonymailer\Mailer::class,
            'viewPath' => '@common/mail',
            'useFileTransport' => $useFileTransport,
        ],
    ],
];

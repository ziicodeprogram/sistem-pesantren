<?php

return [
    'adminEmail' => 'ponpeskyaiabdan@gmail.com',
    'supportEmail' => 'ponpeskyaiabdan@gmail.com',
    'senderEmail' => 'ponpeskyaiabdan@gmail.com',
    'senderName' => 'Pondok Pesantren Darul Hikmah Kyai Abdan',
    'user.passwordResetTokenExpire' => 3600,
    'user.passwordMinLength' => 8,

    // All secrets loaded exclusively from environment (.env / server env)
    'midtrans_server_key' => getenv('MIDTRANS_SERVER_KEY') ?: '',
    'midtrans_client_key' => getenv('MIDTRANS_CLIENT_KEY') ?: '',
    'midtrans_is_production' => filter_var(getenv('MIDTRANS_IS_PRODUCTION') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    'fonnte_token' => getenv('FONNTE_TOKEN') ?: '',
    'tenant_secret_key' => getenv('TENANT_SECRET_KEY') ?: '',
    'gemini_model' => getenv('GEMINI_MODEL') ?: 'gemini-3.8-flash',
    'frontendBaseUrl' => getenv('FRONTEND_BASE_URL') ?: '',
    'pg_psql_bin' => getenv('PG_PSQL_BIN') ?: 'psql',
    'pg_dump_bin' => getenv('PG_DUMP_BIN') ?: 'pg_dump',
];

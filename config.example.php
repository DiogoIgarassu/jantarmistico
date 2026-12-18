<?php
return [
    'app' => [
        'environment' => 'local', // set to production on the live host
        'base_url' => 'https://meulocal.org/jantarmistico',
        'timezone' => 'America/Recife',
        'storage_path' => dirname(__DIR__) . '/jantarmistico-private',
        'demo_payments' => true, // MUST be false in production
    ],
    'database' => [
        'host' => 'localhost', // use o hostname mostrado no cPanel, se diferente
        'port' => 3306,
        'name' => 'cpanelprefix_jantarmistico',
        'user' => 'cpanelprefix_dbuser',
        'password' => 'COLOQUE_A_SENHA_AQUI',
        'charset' => 'utf8mb4',
    ],
    'sales' => ['opens_at' => '2027-01-09 00:00:00', 'hold_minutes' => 15],
    'event' => ['starts_at' => '2027-03-06 20:00:00', 'ends_at' => '2027-03-07 05:00:00'],
    'mercadopago' => ['access_token' => '', 'webhook_secret' => ''],
    'chat' => [
        'presence_ttl_seconds' => 60,
        'notification_email' => 'diogoigarassu@gmail.com',
    ],
    'smtp' => [
        'host' => 'smtp.titan.email',
        'port' => 587,
        'user' => 'sedes@meulocal.org',
        'password' => '',
        'from' => 'sedes@meulocal.org',
        
        'cafile' => '',
    ],
];

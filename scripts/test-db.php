<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/database/connect.php';

try {
    $pdo = databaseConnection();
    $info = $pdo->query('SELECT VERSION() AS version, DATABASE() AS db_name')->fetch();
    fwrite(STDOUT, "Conexão MySQL estabelecida. Banco: {$info['db_name']} · versão: {$info['version']}\n");
} catch (Throwable $error) {
    fwrite(STDERR, "Não foi possível conectar ao MySQL: {$error->getMessage()}\n");
    exit(1);
}

<?php
declare(strict_types=1);

require_once __DIR__ . '/database/connect.php';

header('Content-Type: text/plain; charset=utf-8');

try {
    $pdo = databaseConnection();
    $pdo->query('SELECT 1');
    echo 'Conectado com o banco.';
} catch (Throwable $error) {
    http_response_code(500);
    echo 'Erro ao conectar com o banco: ' . $error->getMessage();
}

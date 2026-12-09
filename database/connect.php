<?php
declare(strict_types=1);

function databaseConnection(): PDO
{
    $configFile = dirname(__DIR__) . '/config.php';
    if (!is_file($configFile)) {
        throw new RuntimeException('Arquivo config.php não encontrado.');
    }
    $settings = require $configFile;
    $db = $settings['database'] ?? [];
    foreach (['host', 'name', 'user'] as $key) {
        if (!isset($db[$key]) || $db[$key] === '' || str_starts_with((string)$db[$key], 'PREENCHA_')) {
            throw new RuntimeException("Preencha o campo database.{$key} em config.php.");
        }
    }
    if (!array_key_exists('password', $db) || str_starts_with((string)$db['password'], 'PREENCHA_')) {
        throw new RuntimeException('Preencha o campo database.password em config.php. Senha vazia é permitida no ambiente local.');
    }

    $port = (int)($db['port'] ?? 3306);
    $charset = (string)($db['charset'] ?? 'utf8mb4');
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $port, $db['name'], $charset);
    return new PDO($dsn, (string)$db['user'], (string)$db['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

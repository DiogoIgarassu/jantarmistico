<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/database/connect.php';
$pdo = databaseConnection();
$deleted = $pdo->exec("DELETE FROM chat_messages WHERE created_at_utc < UTC_TIMESTAMP() - INTERVAL 30 DAY");
fwrite(STDOUT, sprintf("Mensagens antigas removidas: %d\n", $deleted));

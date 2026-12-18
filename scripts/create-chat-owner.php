<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if ($argc !== 2) {
    fwrite(STDERR, "Usage: send the password through stdin: php scripts/create-chat-owner.php <username>\nPassword length: 8 to 128 characters.\n");
    exit(2);
}

$username = trim($argv[1]);
$password = rtrim((string)fgets(STDIN), "\r\n");

if (!preg_match('/^[A-Za-z0-9_.-]{3,24}$/', $username)) {
    fwrite(STDERR, "Username must be 3 to 24 ASCII letters, numbers, dots, hyphens, or underscores.\n");
    exit(2);
}

$passwordLength = preg_match_all('/./us', $password);
if ($passwordLength === false || $passwordLength < 8 || $passwordLength > 128) {
    fwrite(STDERR, "Use a password between 8 and 128 characters.\n");
    exit(2);
}

require dirname(__DIR__) . '/database/connect.php';
$pdo = databaseConnection();
require_once dirname(__DIR__) . '/database/chat-settings.php';

$reserved = $pdo->prepare(
    'SELECT EXISTS(SELECT 1 FROM chat_accounts WHERE username=:account_name)
     OR EXISTS(SELECT 1 FROM chat_moderators WHERE username=:moderator_name)'
);
$reserved->execute(['account_name' => $username, 'moderator_name' => $username]);
if ($reserved->fetchColumn()) {
    fwrite(STDERR, "That username already belongs to a member account or moderator.\n");
    exit(2);
}

$occupied = $pdo->prepare(
    'SELECT 1 FROM chat_presence
     WHERE nickname=:username AND last_seen_utc >= UTC_TIMESTAMP() - INTERVAL ' . chatPresenceTtlSeconds() . ' SECOND
     LIMIT 1'
);
$occupied->execute(['username' => $username]);
if ($occupied->fetchColumn()) {
    fwrite(STDERR, "That username is currently in the room. Sign it out and try again.\n");
    exit(2);
}

$save = $pdo->prepare(
    'INSERT INTO chat_owners(username,password_hash,active,created_at_utc)
     VALUES(:username,:hash,1,UTC_TIMESTAMP())
     ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),active=1'
);
$save->execute([
    'username' => $username,
    'hash' => password_hash($password, PASSWORD_DEFAULT),
]);

fwrite(STDOUT, "Owner account created or updated: {$username}\n");

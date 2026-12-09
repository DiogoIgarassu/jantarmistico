<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
    'path' => '/',
]);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

function respond(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function payload(): array
{
    $raw = file_get_contents('php://input');
    $parsed = json_decode($raw ?: '', true);
    return is_array($parsed) ? $parsed : $_POST;
}

function backendError(Throwable $error): string
{
    if ($error instanceof PDOException) {
        $mysqlCode = (int)($error->errorInfo[1] ?? 0);
        if ($mysqlCode === 1146) return 'As tabelas do chat ainda não foram encontradas. Importe database/chat-schema.sql.';
        return 'Não foi possível conectar ao banco. Confira host, banco, usuário e senha em config.php.';
    }
    if ($error instanceof RuntimeException && str_starts_with($error->getMessage(), 'Preencha o campo database.')) {
        return $error->getMessage();
    }
    return 'A sala está temporariamente indisponível. Confira a conexão com o banco de dados.';
}

function chatMessages(PDO $pdo, int $after = 0, bool $latest = false, string $viewerKey = ''): array
{
    if ($latest) {
        $rows = $pdo->query("SELECT id, sender_key, nickname, message, created_at_utc FROM chat_messages WHERE state='visible' ORDER BY id DESC LIMIT 50")->fetchAll();
        $rows = array_reverse($rows);
    } else {
        $query = $pdo->prepare("SELECT id, sender_key, nickname, message, created_at_utc FROM chat_messages WHERE state='visible' AND id > :after_id ORDER BY id ASC LIMIT 100");
        $query->execute(['after_id' => $after]);
        $rows = $query->fetchAll();
    }
    return array_map(static fn(array $row): array => [
        'id' => (int)$row['id'],
        'nickname' => $row['nickname'],
        'message' => $row['message'],
        'mine' => $viewerKey !== '' && hash_equals((string)$row['sender_key'], $viewerKey),
        'createdAt' => str_replace(' ', 'T', $row['created_at_utc']) . 'Z',
    ], $rows);
}

$action = (string)($_GET['action'] ?? '');
if ($action === 'bootstrap') {
    if (empty($_SESSION['chat_csrf'])) $_SESSION['chat_csrf'] = bin2hex(random_bytes(32));
    try {
        require __DIR__ . '/database/connect.php';
        $messages = chatMessages(databaseConnection(), 0, true, hash('sha256', session_id()));
        respond(['ok' => true, 'csrf' => $_SESSION['chat_csrf'], 'nickname' => $_SESSION['chat_nickname'] ?? '', 'messages' => $messages]);
    } catch (Throwable $error) {
        respond(['ok' => false, 'error' => backendError($error)], 503);
    }
}

$input = payload();
$token = (string)($input['csrf'] ?? '');
if (empty($_SESSION['chat_csrf']) || !hash_equals((string)$_SESSION['chat_csrf'], $token)) {
    respond(['ok' => false, 'error' => 'Sua sessão expirou. Atualize a página e tente novamente.'], 403);
}

if ($action === 'join') {
    $nickname = trim((string)($input['nickname'] ?? ''));
    $nickname = preg_replace('/[\p{C}]/u', '', $nickname) ?? '';
    $length = preg_match_all('/./us', $nickname, $matches);
    if ($length === false || $length < 2 || $length > 24) respond(['ok' => false, 'error' => 'Escolha um apelido de 2 a 24 caracteres.'], 422);
    $_SESSION['chat_nickname'] = $nickname;
    session_regenerate_id(true);
    respond(['ok' => true, 'nickname' => $nickname, 'csrf' => $_SESSION['chat_csrf']]);
}

if ($action === 'send') {
    $nickname = (string)($_SESSION['chat_nickname'] ?? '');
    if ($nickname === '') respond(['ok' => false, 'error' => 'Escolha um apelido antes de escrever.'], 401);
    $message = trim((string)($input['message'] ?? ''));
    $message = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $message) ?? '';
    $length = preg_match_all('/./us', $message, $matches);
    if ($length === false || $length < 1 || $length > 500) respond(['ok' => false, 'error' => 'A mensagem deve ter entre 1 e 500 caracteres.'], 422);
    try {
        require __DIR__ . '/database/connect.php';
        $pdo = databaseConnection();
        $sender = hash('sha256', session_id());
        $recent = $pdo->prepare('SELECT COUNT(*) FROM chat_messages WHERE sender_key=:sender AND created_at_utc >= UTC_TIMESTAMP() - INTERVAL 1 MINUTE');
        $recent->execute(['sender' => $sender]);
        if ((int)$recent->fetchColumn() >= 12) respond(['ok' => false, 'error' => 'Você atingiu o limite de mensagens. Aguarde um minuto.'], 429);
        $last = $pdo->prepare('SELECT created_at_utc FROM chat_messages WHERE sender_key=:sender ORDER BY id DESC LIMIT 1');
        $last->execute(['sender' => $sender]);
        $lastAt = $last->fetchColumn();
        if ($lastAt && (time() - strtotime((string)$lastAt . ' UTC')) < 2) respond(['ok' => false, 'error' => 'Aguarde um instante antes de enviar outra mensagem.'], 429);
        $insert = $pdo->prepare("INSERT INTO chat_messages(sender_key,nickname,message,state,created_at_utc) VALUES(:sender,:nickname,:message,'visible',UTC_TIMESTAMP())");
        $insert->execute(['sender' => $sender, 'nickname' => $nickname, 'message' => $message]);
        $created = $pdo->prepare('SELECT id, sender_key, nickname, message, created_at_utc FROM chat_messages WHERE id=:id');
        $created->execute(['id' => $pdo->lastInsertId()]);
        respond(['ok' => true, 'message' => chatMessagesFromRow($created->fetch(), $sender)]);
    } catch (Throwable $error) {
        respond(['ok' => false, 'error' => 'Não foi possível enviar agora. Tente novamente em instantes.'], 503);
    }
}

if ($action === 'poll') {
    if (empty($_SESSION['chat_nickname'])) respond(['ok' => false, 'error' => 'Escolha um apelido para entrar na conversa.'], 401);
    try {
        require __DIR__ . '/database/connect.php';
        respond(['ok' => true, 'messages' => chatMessages(databaseConnection(), 0, true, hash('sha256', session_id()))]);
    } catch (Throwable $error) {
        respond(['ok' => false, 'error' => 'A conversa está temporariamente indisponível.'], 503);
    }
}

if ($action === 'report') {
    if (empty($_SESSION['chat_nickname'])) respond(['ok' => false, 'error' => 'Entre na conversa antes de sinalizar uma mensagem.'], 401);
    $messageId = max(0, (int)($input['message_id'] ?? 0));
    if (!$messageId) respond(['ok' => false, 'error' => 'Mensagem inválida.'], 422);
    try {
        require __DIR__ . '/database/connect.php';
        $pdo = databaseConnection();
        $reporter = hash('sha256', session_id());
        $owner = $pdo->prepare('SELECT sender_key FROM chat_messages WHERE id=:id');
        $owner->execute(['id' => $messageId]);
        $sender = $owner->fetchColumn();
        if (!$sender || hash_equals((string)$sender, $reporter)) respond(['ok' => false, 'error' => 'Não foi possível sinalizar essa mensagem.'], 422);
        $report = $pdo->prepare('INSERT IGNORE INTO chat_reports(message_id,reporter_key,created_at_utc) VALUES(:message,:reporter,UTC_TIMESTAMP())');
        $report->execute(['message' => $messageId, 'reporter' => $reporter]);
        $count = $pdo->prepare('SELECT COUNT(*) FROM chat_reports WHERE message_id=:message');
        $count->execute(['message' => $messageId]);
        if ((int)$count->fetchColumn() >= 3) {
            $hide = $pdo->prepare("UPDATE chat_messages SET state='hidden' WHERE id=:message");
            $hide->execute(['message' => $messageId]);
        }
        respond(['ok' => true, 'error' => null]);
    } catch (Throwable $error) {
        respond(['ok' => false, 'error' => 'Não foi possível sinalizar. Tente novamente.'], 503);
    }
}

respond(['ok' => false, 'error' => 'Ação inválida.'], 404);

function chatMessagesFromRow(array $row, string $viewerKey): array
{
    return ['id' => (int)$row['id'], 'nickname' => $row['nickname'], 'message' => $row['message'], 'mine' => hash_equals((string)$row['sender_key'], $viewerKey), 'createdAt' => str_replace(' ', 'T', $row['created_at_utc']) . 'Z'];
}

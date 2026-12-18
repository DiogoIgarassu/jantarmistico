<?php
declare(strict_types=1);

function chatSmtpReadResponse($socket, array $expectedCodes, float $deadline): string
{
    $response = '';
    do {
        $remaining = $deadline - microtime(true);
        if ($remaining <= 0) {
            throw new RuntimeException('SMTP response timed out.');
        }
        $timeout = min(3.0, $remaining);
        stream_set_timeout($socket, (int)$timeout, (int)(($timeout - (int)$timeout) * 1000000));
        $line = fgets($socket, 8192);
        if ($line === false) {
            throw new RuntimeException('SMTP server closed the connection.');
        }
        $response .= $line;
    } while (isset($line[3]) && $line[3] === '-');

    $code = (int)substr($line, 0, 3);
    if (!in_array($code, $expectedCodes, true)) {
        throw new RuntimeException('SMTP server returned status ' . $code . '.');
    }
    return $response;
}

function chatSmtpCommand($socket, string $command, array $expectedCodes, float $deadline): string
{
    $line = $command . "\r\n";
    while ($line !== '') {
        $written = fwrite($socket, $line);
        if ($written === false || $written === 0) {
            throw new RuntimeException('Could not write to SMTP server.');
        }
        $line = substr($line, $written);
    }
    return chatSmtpReadResponse($socket, $expectedCodes, $deadline);
}

function sendChatEntryNotice(string $nickname, string $role): bool
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $config = require dirname(__DIR__) . '/config.php';
    $smtp = is_array($config['smtp'] ?? null) ? $config['smtp'] : [];
    $recipient = trim((string)($config['chat']['notification_email'] ?? ''));
    $host = trim((string)($smtp['host'] ?? ''));
    $port = (int)($smtp['port'] ?? 587);
    $username = trim((string)($smtp['user'] ?? ''));
    $password = (string)($smtp['password'] ?? '');
    $from = trim((string)($smtp['from'] ?? ''));
    $fromName = trim((string)($smtp['from_name'] ?? 'Jantar Místico'));

    if (
        $host === '' || $port < 1 || $port > 65535 || $username === '' || $password === '' ||
        filter_var($recipient, FILTER_VALIDATE_EMAIL) === false ||
        filter_var($from, FILTER_VALIDATE_EMAIL) === false
    ) {
        error_log('Chat entry notification skipped: SMTP settings are incomplete.');
        return false;
    }

    $roleLabels = [
        'guest' => 'Visitante',
        'member' => 'Membro',
        'moderator' => 'Moderador',
        'owner' => 'Dono',
    ];
    $roleLabel = $roleLabels[$role] ?? 'Visitante';
    $nickname = trim(preg_replace('/[\r\n\x00-\x1F\x7F]/', '', $nickname) ?? '');
    $body = "Uma nova pessoa entrou na sala de chat do Jantar Místico.\r\n\r\n"
        . "Nome na sala: {$nickname}\r\n"
        . "Perfil: {$roleLabel}\r\n"
        . "Acesse: https://meulocal.org/jantarmistico/chat\r\n"
        . 'Horário: ' . gmdate('Y-m-d H:i:s') . " UTC\r\n";

    $subject = 'Nova pessoa entrou no chat do Jantar Místico';
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
    $fromDomain = substr(strrchr($from, '@') ?: 'localhost', 1);
    $headers = [
        'Date: ' . gmdate('D, d M Y H:i:s O'),
        'From: ' . $encodedFromName . ' <' . $from . '>',
        'To: <' . $recipient . '>',
        'Subject: ' . $encodedSubject,
        'Message-ID: <chat-' . bin2hex(random_bytes(12)) . '@' . $fromDomain . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    $message = implode("\r\n", $headers) . "\r\n\r\n"
        . chunk_split(base64_encode($body), 76, "\r\n");
    $deadline = microtime(true) + 12.0;
    $socket = null;

    set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
        if (!(error_reporting() & $severity)) {
            return false;
        }
        throw new ErrorException($message, 0, $severity, $file, $line);
    });
    try {
        $sslOptions = [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'peer_name' => $host,
            'SNI_enabled' => true,
        ];
        $caFile = trim((string)($smtp['cafile'] ?? ''));
        if ($caFile !== '') {
            if (!is_file($caFile)) {
                throw new RuntimeException('The configured SMTP CA file was not found.');
            }
            $sslOptions['cafile'] = $caFile;
        }
        $context = stream_context_create(['ssl' => $sslOptions]);
        $errno = 0;
        $error = '';
        $socket = stream_socket_client(
            'tcp://' . $host . ':' . $port,
            $errno,
            $error,
            6,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if ($socket === false) {
            throw new RuntimeException('Could not connect to SMTP server (' . $errno . ').');
        }

        chatSmtpReadResponse($socket, [220], $deadline);
        chatSmtpCommand($socket, 'EHLO jantarmistico.local', [250], $deadline);
        chatSmtpCommand($socket, 'STARTTLS', [220], $deadline);
        $remaining = max(1, (int)ceil($deadline - microtime(true)));
        stream_set_timeout($socket, min(4, $remaining));
        if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
            throw new RuntimeException('Could not establish TLS with the SMTP server.');
        }
        chatSmtpCommand($socket, 'EHLO jantarmistico.local', [250], $deadline);
        chatSmtpCommand($socket, 'AUTH LOGIN', [334], $deadline);
        chatSmtpCommand($socket, base64_encode($username), [334], $deadline);
        chatSmtpCommand($socket, base64_encode($password), [235], $deadline);
        chatSmtpCommand($socket, 'MAIL FROM:<' . $from . '>', [250], $deadline);
        chatSmtpCommand($socket, 'RCPT TO:<' . $recipient . '>', [250, 251], $deadline);
        chatSmtpCommand($socket, 'DATA', [354], $deadline);
        chatSmtpCommand($socket, $message . '.', [250], $deadline);
        chatSmtpCommand($socket, 'QUIT', [221], $deadline);
        return true;
    } catch (Throwable $error) {
        error_log('Chat entry notification failed: ' . $error->getMessage());
        return false;
    } finally {
        restore_error_handler();
        if (is_resource($socket)) {
            fclose($socket);
        }
    }
}

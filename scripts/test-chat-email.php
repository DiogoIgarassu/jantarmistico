<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/database/chat-email.php';

if (sendChatEntryNotice('Teste de entrega do chat', 'guest')) {
    fwrite(STDOUT, "O servidor SMTP aceitou a notificação de teste. Confira a caixa de entrada e o spam.\n");
    exit(0);
}

fwrite(STDERR, "O envio de teste falhou. Confira o log de erros do PHP para o motivo SMTP.\n");
exit(1);

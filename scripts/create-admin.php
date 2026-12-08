<?php
// Run from CLI after implementing/configuring database access: php scripts/create-admin.php email name
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if ($argc < 3) { fwrite(STDERR, "Uso: php scripts/create-admin.php email nome\nConfigure o usuário no banco e gere a senha com password_hash() antes da publicação.\n"); exit(2); }
fwrite(STDOUT, "Preparação de administrador solicitada para {$argv[1]} ({$argv[2]}). Este scaffold ainda requer o adaptador PDO configurado.\n");

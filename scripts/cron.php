<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('UTC');
echo "Rotina de expiração/conciliação/fila de e-mail reservada para ativação após configuração dos provedores.\n";

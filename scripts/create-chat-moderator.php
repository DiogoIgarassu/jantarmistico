<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
if($argc!==2){fwrite(STDERR,"Uso: receba a senha pelo stdin: php scripts/create-chat-moderator.php <usuario>\nSenha mínima: 8 caracteres.\n");exit(2);}
$username=trim($argv[1]);$password=rtrim((string)fgets(STDIN),chr(13).chr(10));
if(!preg_match('/^[A-Za-z0-9_.-]{3,24}$/',$username)){fwrite(STDERR,"O usuário deve ter de 3 a 24 caracteres (letras, números, ponto, hífen e sublinhado).\n");exit(2);}
$passwordLength=preg_match_all('/./us',$password);
if($passwordLength===false||$passwordLength<8||$passwordLength>128){fwrite(STDERR,"Use uma senha com pelo menos 8 caracteres (máximo de 128).\n");exit(2);}
require dirname(__DIR__).'/database/connect.php';$pdo=databaseConnection();
require_once dirname(__DIR__).'/database/chat-settings.php';
$reserved=$pdo->prepare('SELECT EXISTS(SELECT 1 FROM chat_accounts WHERE username=:account_name) OR EXISTS(SELECT 1 FROM chat_owners WHERE username=:owner_name)');$reserved->execute(['account_name'=>$username,'owner_name'=>$username]);
if($reserved->fetchColumn()){fwrite(STDERR,"Esse nome já pertence a uma conta comum do chat.\n");exit(2);}
$occupied=$pdo->prepare('SELECT 1 FROM chat_presence WHERE nickname=:username AND last_seen_utc >= UTC_TIMESTAMP() - INTERVAL '.chatPresenceTtlSeconds().' SECOND LIMIT 1');$occupied->execute(['username'=>$username]);
if($occupied->fetchColumn()){fwrite(STDERR,"Esse nome está sendo usado na sala agora; tente novamente quando estiver livre.\n");exit(2);}
$q=$pdo->prepare('INSERT INTO chat_moderators(username,password_hash,active,created_at_utc) VALUES(:username,:hash,1,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),active=1');
$q->execute(['username'=>$username,'hash'=>password_hash($password,PASSWORD_DEFAULT)]);
fwrite(STDOUT,"Conta de moderador criada/atualizada: {$username}\n");

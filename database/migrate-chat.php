<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/connect.php';
$pdo=databaseConnection();
$pdo->exec("CREATE TABLE IF NOT EXISTS chat_accounts (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,username VARCHAR(24) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,avatar VARCHAR(32) NOT NULL DEFAULT 'fantasma',active TINYINT(1) NOT NULL DEFAULT 1,created_at_utc DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS chat_moderators (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,username VARCHAR(24) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,active TINYINT(1) NOT NULL DEFAULT 1,created_at_utc DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS chat_owners (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,username VARCHAR(24) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,active TINYINT(1) NOT NULL DEFAULT 1,created_at_utc DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS chat_presence (room_key CHAR(64) NOT NULL,user_key CHAR(64) NOT NULL,nickname VARCHAR(24) NOT NULL,role ENUM('owner','moderator','member','guest') NOT NULL DEFAULT 'guest',avatar VARCHAR(32) NOT NULL DEFAULT 'fantasma',color CHAR(7) NOT NULL DEFAULT '#557a45',last_seen_utc DATETIME NOT NULL,PRIMARY KEY(room_key,user_key),INDEX idx_chat_presence_seen(last_seen_utc)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS chat_kicks (room_key CHAR(64) NOT NULL,user_key CHAR(64) NOT NULL,target_role ENUM('guest','member','moderator') NOT NULL,target_principal_id BIGINT UNSIGNED NULL,target_nickname VARCHAR(24) NOT NULL,actor_nickname VARCHAR(24) NOT NULL,expires_at_utc DATETIME NOT NULL,created_at_utc DATETIME NOT NULL,PRIMARY KEY(room_key,user_key),INDEX idx_chat_kicks_principal(room_key,target_role,target_principal_id,expires_at_utc),INDEX idx_chat_kicks_expiry(expires_at_utc)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$columns=$pdo->query('SHOW COLUMNS FROM chat_messages')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('room_key',$columns,true)) {
    $pdo->exec("ALTER TABLE chat_messages ADD COLUMN room_key CHAR(64) NOT NULL DEFAULT '' AFTER id, ADD INDEX idx_chat_room_visible(room_key,state,id), ADD INDEX idx_chat_room_sender_time(room_key,sender_key,created_at_utc)");
    $pdo->exec("UPDATE chat_messages SET room_key=SHA2(sender_key,256) WHERE room_key=''");
}
$messageColumns=$pdo->query('SHOW COLUMNS FROM chat_messages')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('sender_role',$messageColumns,true)) $pdo->exec("ALTER TABLE chat_messages ADD COLUMN sender_role ENUM('owner','moderator','member','guest') NOT NULL DEFAULT 'guest' AFTER nickname");
if (!in_array('sender_avatar',$messageColumns,true)) $pdo->exec("ALTER TABLE chat_messages ADD COLUMN sender_avatar VARCHAR(32) NOT NULL DEFAULT 'fantasma' AFTER sender_role");
$messageColumns=$pdo->query('SHOW COLUMNS FROM chat_messages')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('recipient_key',$messageColumns,true)) $pdo->exec("ALTER TABLE chat_messages ADD COLUMN recipient_key CHAR(64) NULL AFTER sender_key, ADD INDEX idx_chat_room_recipient(room_key,recipient_key,id)");
if (!in_array('message_type',$messageColumns,true)) $pdo->exec("ALTER TABLE chat_messages ADD COLUMN message_type ENUM('chat','system') NOT NULL DEFAULT 'chat' AFTER sender_avatar");
$reportColumns=$pdo->query('SHOW COLUMNS FROM chat_reports')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('room_key',$reportColumns,true)) {
    $pdo->exec("ALTER TABLE chat_reports ADD COLUMN room_key CHAR(64) NOT NULL DEFAULT '' AFTER id, ADD INDEX idx_chat_reports_room(room_key)");
    $pdo->exec('UPDATE chat_reports r JOIN chat_messages m ON m.id=r.message_id SET r.room_key=m.room_key');
}
$presenceColumns=$pdo->query('SHOW COLUMNS FROM chat_presence')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('avatar',$presenceColumns,true)) $pdo->exec("ALTER TABLE chat_presence ADD COLUMN avatar VARCHAR(32) NOT NULL DEFAULT 'fantasma'");
if (!in_array('color',$presenceColumns,true)) $pdo->exec("ALTER TABLE chat_presence ADD COLUMN color CHAR(7) NOT NULL DEFAULT '#557a45'");
$pdo->exec("ALTER TABLE chat_presence MODIFY role ENUM('owner','moderator','member','guest') NOT NULL DEFAULT 'guest'");
$pdo->exec("ALTER TABLE chat_presence MODIFY avatar VARCHAR(32) NOT NULL DEFAULT 'fantasma'");
fwrite(STDOUT,"Migração do chat concluída.\n");

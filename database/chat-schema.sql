SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS chat_presence (
  room_key CHAR(64) NOT NULL, user_key CHAR(64) NOT NULL,
  nickname VARCHAR(24) NOT NULL,
  role ENUM('owner','moderator','member','guest') NOT NULL DEFAULT 'guest',
  avatar VARCHAR(32) NOT NULL DEFAULT 'fantasma', color CHAR(7) NOT NULL DEFAULT '#557a45',
  last_seen_utc DATETIME NOT NULL,
  PRIMARY KEY (room_key,user_key), INDEX idx_chat_presence_seen (last_seen_utc)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chat_kicks (
  room_key CHAR(64) NOT NULL, user_key CHAR(64) NOT NULL,
  target_role ENUM('guest','member','moderator') NOT NULL,
  target_principal_id BIGINT UNSIGNED NULL,
  target_nickname VARCHAR(24) NOT NULL, actor_nickname VARCHAR(24) NOT NULL,
  expires_at_utc DATETIME NOT NULL, created_at_utc DATETIME NOT NULL,
  PRIMARY KEY (room_key,user_key),
  INDEX idx_chat_kicks_principal (room_key,target_role,target_principal_id,expires_at_utc),
  INDEX idx_chat_kicks_expiry (expires_at_utc)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chat_accounts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(24) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
  avatar VARCHAR(32) NOT NULL DEFAULT 'fantasma',
  active TINYINT(1) NOT NULL DEFAULT 1, created_at_utc DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chat_moderators (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(24) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1, created_at_utc DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chat_owners (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(24) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1, created_at_utc DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chat_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_key CHAR(64) NOT NULL, sender_key CHAR(64) NOT NULL,
  recipient_key CHAR(64) NULL,
  nickname VARCHAR(24) NOT NULL, sender_role ENUM('owner','moderator','member','guest') NOT NULL DEFAULT 'guest',
  sender_avatar VARCHAR(32) NOT NULL DEFAULT 'fantasma',
  message_type ENUM('chat','system') NOT NULL DEFAULT 'chat',
  message VARCHAR(500) NOT NULL,
  state ENUM('visible','hidden') NOT NULL DEFAULT 'visible', created_at_utc DATETIME NOT NULL,
  INDEX idx_chat_room_visible (room_key,state,id),
  INDEX idx_chat_room_sender_time (room_key,sender_key,created_at_utc),
  INDEX idx_chat_room_recipient (room_key,recipient_key,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chat_reports (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_key CHAR(64) NOT NULL, message_id BIGINT UNSIGNED NOT NULL,
  reporter_key CHAR(64) NOT NULL, created_at_utc DATETIME NOT NULL,
  UNIQUE KEY uq_chat_reporter (message_id,reporter_key), INDEX idx_chat_reports_room (room_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

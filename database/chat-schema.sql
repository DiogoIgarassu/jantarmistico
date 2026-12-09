SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE chat_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sender_key CHAR(64) NOT NULL,
  nickname VARCHAR(24) NOT NULL,
  message VARCHAR(500) NOT NULL,
  state ENUM('visible','hidden') NOT NULL DEFAULT 'visible',
  created_at_utc DATETIME NOT NULL,
  INDEX idx_chat_visible (state, id),
  INDEX idx_chat_sender_time (sender_key, created_at_utc)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE chat_reports (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  message_id BIGINT UNSIGNED NOT NULL,
  reporter_key CHAR(64) NOT NULL,
  created_at_utc DATETIME NOT NULL,
  UNIQUE KEY uq_chat_reporter (message_id, reporter_key),
  CONSTRAINT fk_chat_report_message FOREIGN KEY (message_id)
    REFERENCES chat_messages(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

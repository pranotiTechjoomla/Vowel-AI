-- Run this manually on existing installs that already have plg_system_vowelproctor v1.0.0
-- Adds the screen recording table introduced in v1.1.0

CREATE TABLE IF NOT EXISTS `#__vowel_proctoring_recordings` (
  `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `attempt_id`      INT UNSIGNED    NOT NULL,
  `user_id`         INT UNSIGNED    NOT NULL,
  `quiz_id`         INT UNSIGNED    NOT NULL,
  `file_path`       VARCHAR(500)    DEFAULT NULL COMMENT 'Local relative path or full S3 URL',
  `storage_type`    ENUM('local','s3') NOT NULL DEFAULT 'local',
  `duration_secs`   INT             DEFAULT NULL,
  `file_size_bytes` BIGINT          DEFAULT NULL,
  `status`          ENUM('recording','processing','ready','failed') NOT NULL DEFAULT 'recording',
  `created_at`      DATETIME        NOT NULL,
  `updated_at`      DATETIME        NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uidx_attempt` (`attempt_id`),
  KEY `idx_rec_user`   (`user_id`),
  KEY `idx_rec_quiz`   (`quiz_id`),
  KEY `idx_rec_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

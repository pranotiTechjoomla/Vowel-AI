CREATE TABLE IF NOT EXISTS `#__vowel_proctoring_logs` (
  `id`            INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_id`    INT(11) UNSIGNED NOT NULL,
  `user_id`       INT(11) UNSIGNED NOT NULL,
  `event_type`    VARCHAR(100)     NOT NULL,
  `severity`      TINYINT          NOT NULL DEFAULT 1,
  `description`   TEXT             DEFAULT NULL,
  `snapshot_path` VARCHAR(500)     DEFAULT NULL,
  `ai_confidence` FLOAT            DEFAULT NULL,
  `created`       DATETIME         NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_attempt`  (`attempt_id`),
  KEY `idx_user`     (`user_id`),
  KEY `idx_severity` (`severity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `#__vowel_proctoring_recordings` (
  `id`              INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_id`      INT(11) UNSIGNED NOT NULL,
  `user_id`         INT(11) UNSIGNED NOT NULL,
  `quiz_id`         INT(11) UNSIGNED NOT NULL,
  `file_path`       VARCHAR(500)     DEFAULT NULL,
  `storage_type`    ENUM('local','s3') DEFAULT 'local',
  `duration_secs`   INT(11)          DEFAULT NULL,
  `file_size_bytes` BIGINT(20)       DEFAULT NULL,
  `status`          ENUM('recording','processing','ready','failed','incomplete') DEFAULT 'recording',
  `created_at`      DATETIME         DEFAULT NULL,
  `updated_at`      DATETIME         DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

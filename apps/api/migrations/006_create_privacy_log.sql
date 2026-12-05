CREATE TABLE privacy_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  created_at DATETIME NOT NULL,
  action ENUM('export','delete') NOT NULL,
  email_hash CHAR(64) NOT NULL,
  rows_affected INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_privacy_log_email_hash (email_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

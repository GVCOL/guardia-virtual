CREATE TABLE page_hits (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  day DATE NOT NULL,
  event VARCHAR(24) NOT NULL,
  path VARCHAR(120) NOT NULL,
  referrer VARCHAR(80) NOT NULL DEFAULT '',
  visitor CHAR(16) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_page_hits_day_event (day, event)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

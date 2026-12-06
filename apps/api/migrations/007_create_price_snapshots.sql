CREATE TABLE price_snapshots (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  created_at DATETIME NOT NULL,
  admin_id INT UNSIGNED NULL,
  note VARCHAR(255) NULL,
  PRIMARY KEY (id),
  KEY idx_price_snapshots_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

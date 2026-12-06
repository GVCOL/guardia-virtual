CREATE TABLE price_references (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  snapshot_id INT UNSIGNED NOT NULL,
  item_key VARCHAR(32) NOT NULL,
  price_cop INT UNSIGNED NOT NULL,
  source VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY idx_price_references_snapshot (snapshot_id, item_key),
  CONSTRAINT fk_price_references_snapshot FOREIGN KEY (snapshot_id) REFERENCES price_snapshots (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

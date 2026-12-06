CREATE TABLE price_items (
  snapshot_id INT UNSIGNED NOT NULL,
  item_key VARCHAR(32) NOT NULL,
  reference_cop INT UNSIGNED NOT NULL,
  cost_cop INT UNSIGNED NOT NULL,
  discount_pct TINYINT UNSIGNED NOT NULL,
  unit_cop INT UNSIGNED NOT NULL,
  floor_applied TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (snapshot_id, item_key),
  CONSTRAINT fk_price_items_snapshot FOREIGN KEY (snapshot_id) REFERENCES price_snapshots (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

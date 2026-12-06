ALTER TABLE quotes
  ADD COLUMN snapshot_id INT UNSIGNED NULL,
  ADD CONSTRAINT fk_quotes_snapshot FOREIGN KEY (snapshot_id) REFERENCES price_snapshots (id);

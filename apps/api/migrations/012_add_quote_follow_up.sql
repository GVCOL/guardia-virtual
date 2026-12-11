ALTER TABLE quotes
  ADD COLUMN follow_up ENUM('new','contacted','closed') NOT NULL DEFAULT 'new',
  ADD COLUMN admin_note VARCHAR(500) NOT NULL DEFAULT '',
  ADD KEY idx_quotes_follow_up (follow_up);

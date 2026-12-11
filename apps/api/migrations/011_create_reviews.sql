CREATE TABLE reviews (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  public_id CHAR(12) NOT NULL,
  created_at DATETIME NOT NULL,
  author VARCHAR(120) NOT NULL,
  detail VARCHAR(120) NULL,
  category ENUM('hogar','negocios','constructoras') NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  body VARCHAR(400) NOT NULL,
  consent_id BIGINT UNSIGNED NOT NULL,
  status ENUM('pending','published','rejected') NOT NULL DEFAULT 'pending',
  purge_after DATE NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reviews_public_id (public_id),
  KEY idx_reviews_status (status, created_at),
  KEY idx_reviews_purge_after (purge_after),
  CONSTRAINT fk_reviews_consent FOREIGN KEY (consent_id) REFERENCES consents (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

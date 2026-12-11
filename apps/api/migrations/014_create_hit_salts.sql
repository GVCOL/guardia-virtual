CREATE TABLE hit_salts (
  day DATE NOT NULL,
  salt CHAR(32) NOT NULL,
  PRIMARY KEY (day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

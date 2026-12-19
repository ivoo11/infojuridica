CREATE TABLE IF NOT EXISTS newsletter_options (
 edition_id BIGINT UNSIGNED PRIMARY KEY,
 include_debate TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY (edition_id) REFERENCES newsletters(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS newsletter_values_options (
 edition_id BIGINT UNSIGNED PRIMARY KEY,
 include_values TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY (edition_id) REFERENCES newsletters(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

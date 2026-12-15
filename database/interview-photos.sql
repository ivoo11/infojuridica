CREATE TABLE IF NOT EXISTS interview_photo_blocks (
 post_id BIGINT UNSIGNED NOT NULL,
 block_key INT UNSIGNED NOT NULL,
 layout VARCHAR(20) NOT NULL,
 images_json TEXT NOT NULL,
 caption VARCHAR(500) NOT NULL DEFAULT '',
 credit VARCHAR(240) NOT NULL DEFAULT '',
 PRIMARY KEY(post_id,block_key),
 CONSTRAINT interview_photo_post FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

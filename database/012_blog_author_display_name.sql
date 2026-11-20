-- 012_blog_author_display_name.sql
-- Add optional author display name override for posts.

CREATE TABLE IF NOT EXISTS schema_migrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  migration VARCHAR(120) NOT NULL UNIQUE,
  executed_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$

DROP PROCEDURE IF EXISTS sp_012_blog_author_display_name $$
CREATE PROCEDURE sp_012_blog_author_display_name()
BEGIN
  DECLARE v_posts INT DEFAULT 0;
  DECLARE v_col INT DEFAULT 0;

  SELECT COUNT(*) INTO v_posts
  FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts';

  IF v_posts = 1 THEN
    SELECT COUNT(*) INTO v_col
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'posts'
      AND COLUMN_NAME = 'author_display_name';

    IF v_col = 0 THEN
      SET @sql = "ALTER TABLE posts ADD COLUMN author_display_name VARCHAR(120) NULL AFTER featured_image";
      PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    END IF;
  END IF;
END $$

CALL sp_012_blog_author_display_name() $$
DROP PROCEDURE IF EXISTS sp_012_blog_author_display_name $$

DELIMITER ;

INSERT INTO schema_migrations (migration)
VALUES ('012_blog_author_display_name.sql')
ON DUPLICATE KEY UPDATE migration = VALUES(migration);

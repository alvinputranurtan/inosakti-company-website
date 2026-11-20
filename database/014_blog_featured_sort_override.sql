-- 014_blog_featured_sort_override.sql
-- Add manual blog ordering and explicit featured article flag.

CREATE TABLE IF NOT EXISTS schema_migrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  migration VARCHAR(120) NOT NULL UNIQUE,
  executed_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$

DROP PROCEDURE IF EXISTS sp_014_blog_featured_sort_override $$
CREATE PROCEDURE sp_014_blog_featured_sort_override()
BEGIN
  DECLARE v_posts INT DEFAULT 0;
  DECLARE v_is_featured INT DEFAULT 0;
  DECLARE v_sort_order INT DEFAULT 0;

  SELECT COUNT(*) INTO v_posts
  FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts';

  IF v_posts = 1 THEN
    SELECT COUNT(*) INTO v_is_featured
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'posts'
      AND COLUMN_NAME = 'is_featured';

    IF v_is_featured = 0 THEN
      SET @sql = "ALTER TABLE posts ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0 AFTER featured_image";
      PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    END IF;

    SELECT COUNT(*) INTO v_sort_order
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'posts'
      AND COLUMN_NAME = 'sort_order';

    IF v_sort_order = 0 THEN
      SET @sql = "ALTER TABLE posts ADD COLUMN sort_order INT NULL AFTER is_featured";
      PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    END IF;

    SET @sql = "CREATE INDEX idx_posts_featured_sort ON posts (is_featured, sort_order)";
    SET @idx_exists = (
      SELECT COUNT(*)
      FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'posts'
        AND INDEX_NAME = 'idx_posts_featured_sort'
    );
    IF @idx_exists = 0 THEN
      PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    END IF;
  END IF;
END $$

CALL sp_014_blog_featured_sort_override() $$
DROP PROCEDURE IF EXISTS sp_014_blog_featured_sort_override $$

DELIMITER ;

INSERT INTO schema_migrations (migration)
VALUES ('014_blog_featured_sort_override.sql')
ON DUPLICATE KEY UPDATE migration = VALUES(migration);

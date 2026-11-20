-- 020_lms_module_overview.sql
-- Add overview_html to course_modules for per-module overview content management.

SET @col_exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'course_modules'
    AND COLUMN_NAME = 'overview_html'
);

SET @ddl := IF(
  @col_exists > 0,
  'SELECT 1',
  'ALTER TABLE course_modules ADD COLUMN overview_html MEDIUMTEXT NULL AFTER title'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS schema_migrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  migration VARCHAR(120) NOT NULL UNIQUE,
  executed_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations (migration)
VALUES ('020_lms_module_overview.sql')
ON DUPLICATE KEY UPDATE
  migration = VALUES(migration);

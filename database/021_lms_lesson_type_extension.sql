-- 021_lms_lesson_type_extension.sql
-- Extend lesson_type to support presentation and test.

SET @tbl_exists := (
  SELECT COUNT(*)
  FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'course_lessons'
);

SET @ddl := IF(
  @tbl_exists = 0,
  'SELECT 1',
  'ALTER TABLE course_lessons MODIFY COLUMN lesson_type ENUM(''video'',''article'',''file'',''quiz'',''presentation'',''test'') NOT NULL DEFAULT ''video'''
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
VALUES ('021_lms_lesson_type_extension.sql')
ON DUPLICATE KEY UPDATE
  migration = VALUES(migration);

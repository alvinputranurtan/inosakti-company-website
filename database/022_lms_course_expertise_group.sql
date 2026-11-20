-- 022_lms_course_expertise_group.sql
-- Extend courses.level to support group/custom audience and store custom label at course level.

SET @tbl_exists := (
  SELECT COUNT(*)
  FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'courses'
);

SET @ddl_level := IF(
  @tbl_exists = 0,
  'SELECT 1',
  'ALTER TABLE courses MODIFY COLUMN level ENUM(''beginner'',''intermediate'',''advanced'',''group'') NOT NULL DEFAULT ''beginner'''
);
PREPARE stmt_level FROM @ddl_level;
EXECUTE stmt_level;
DEALLOCATE PREPARE stmt_level;

SET @col_exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'courses'
    AND COLUMN_NAME = 'level_group_label'
);

SET @ddl_col := IF(
  @col_exists > 0,
  'SELECT 1',
  'ALTER TABLE courses ADD COLUMN level_group_label VARCHAR(255) NULL AFTER level'
);
PREPARE stmt_col FROM @ddl_col;
EXECUTE stmt_col;
DEALLOCATE PREPARE stmt_col;

CREATE TABLE IF NOT EXISTS schema_migrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  migration VARCHAR(120) NOT NULL UNIQUE,
  executed_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations (migration)
VALUES ('022_lms_course_expertise_group.sql')
ON DUPLICATE KEY UPDATE
  migration = VALUES(migration);

-- 023_lms_lesson_variant.sql
-- Add lesson_variant to support granular module kinds (quiz/test variants).

SET @tbl_exists := (
  SELECT COUNT(*)
  FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'course_lessons'
);

SET @col_exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'course_lessons'
    AND COLUMN_NAME = 'lesson_variant'
);

SET @ddl_col := IF(
  @tbl_exists = 0 OR @col_exists > 0,
  'SELECT 1',
  'ALTER TABLE course_lessons ADD COLUMN lesson_variant VARCHAR(60) NULL AFTER lesson_type'
);
PREPARE stmt_col FROM @ddl_col;
EXECUTE stmt_col;
DEALLOCATE PREPARE stmt_col;

UPDATE course_lessons
SET lesson_variant = CASE lesson_type
  WHEN 'article' THEN 'article'
  WHEN 'video' THEN 'video'
  WHEN 'quiz' THEN 'quiz_multiple_choice'
  WHEN 'test' THEN 'test_multiple_choice'
  ELSE lesson_variant
END
WHERE lesson_variant IS NULL OR lesson_variant = '';

CREATE TABLE IF NOT EXISTS schema_migrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  migration VARCHAR(120) NOT NULL UNIQUE,
  executed_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations (migration)
VALUES ('023_lms_lesson_variant.sql')
ON DUPLICATE KEY UPDATE
  migration = VALUES(migration);

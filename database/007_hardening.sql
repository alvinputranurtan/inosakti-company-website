-- 007_hardening_idempotent.sql
-- Safe to run multiple times.
-- Applies relation hardening and baseline migration tracking.

CREATE TABLE IF NOT EXISTS schema_migrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  migration VARCHAR(120) NOT NULL UNIQUE,
  executed_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$

DROP PROCEDURE IF EXISTS sp_007_hardening_idempotent $$
CREATE PROCEDURE sp_007_hardening_idempotent()
BEGIN
  DECLARE v_count INT DEFAULT 0;

  -- posts: indexes
  SELECT COUNT(*) INTO v_count
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'posts'
    AND INDEX_NAME = 'idx_posts_created_by';
  IF v_count = 0 THEN
    SET @sql = 'ALTER TABLE posts ADD INDEX idx_posts_created_by (created_by)';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  SELECT COUNT(*) INTO v_count
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'posts'
    AND INDEX_NAME = 'idx_posts_updated_by';
  IF v_count = 0 THEN
    SET @sql = 'ALTER TABLE posts ADD INDEX idx_posts_updated_by (updated_by)';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  -- posts: foreign keys
  SELECT COUNT(*) INTO v_count
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'posts'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    AND CONSTRAINT_NAME = 'fk_posts_created_by_user';
  IF v_count = 0 THEN
    SET @sql = 'ALTER TABLE posts ADD CONSTRAINT fk_posts_created_by_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  SELECT COUNT(*) INTO v_count
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'posts'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    AND CONSTRAINT_NAME = 'fk_posts_updated_by_user';
  IF v_count = 0 THEN
    SET @sql = 'ALTER TABLE posts ADD CONSTRAINT fk_posts_updated_by_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  -- post_revisions: index + fk
  SELECT COUNT(*) INTO v_count
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'post_revisions'
    AND INDEX_NAME = 'idx_post_revisions_created_by';
  IF v_count = 0 THEN
    SET @sql = 'ALTER TABLE post_revisions ADD INDEX idx_post_revisions_created_by (created_by)';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  SELECT COUNT(*) INTO v_count
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'post_revisions'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    AND CONSTRAINT_NAME = 'fk_post_revisions_created_by_user';
  IF v_count = 0 THEN
    SET @sql = 'ALTER TABLE post_revisions ADD CONSTRAINT fk_post_revisions_created_by_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  -- leave_requests: index + fk
  SELECT COUNT(*) INTO v_count
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'leave_requests'
    AND INDEX_NAME = 'idx_leave_approved_by';
  IF v_count = 0 THEN
    SET @sql = 'ALTER TABLE leave_requests ADD INDEX idx_leave_approved_by (approved_by)';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  SELECT COUNT(*) INTO v_count
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'leave_requests'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    AND CONSTRAINT_NAME = 'fk_leave_approved_by_user';
  IF v_count = 0 THEN
    SET @sql = 'ALTER TABLE leave_requests ADD CONSTRAINT fk_leave_approved_by_user FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  -- instructors -> employees
  SELECT COUNT(*) INTO v_count
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'instructors'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    AND CONSTRAINT_NAME = 'fk_instructors_employee';
  IF v_count = 0 THEN
    SET @sql = 'ALTER TABLE instructors ADD CONSTRAINT fk_instructors_employee FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  -- enrollments: drop old unique and add indexes
  SELECT COUNT(*) INTO v_count
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'enrollments'
    AND INDEX_NAME = 'idx_enrollments_course_id';
  IF v_count = 0 THEN
    SET @sql = 'ALTER TABLE enrollments ADD INDEX idx_enrollments_course_id (course_id)';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  SELECT COUNT(*) INTO v_count
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'enrollments'
    AND INDEX_NAME = 'idx_enrollments_course_email';
  IF v_count = 0 THEN
    SET @sql = 'ALTER TABLE enrollments ADD INDEX idx_enrollments_course_email (course_id, learner_email)';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  SELECT COUNT(*) INTO v_count
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'enrollments'
    AND INDEX_NAME = 'uq_enrollment_course_email';
  IF v_count > 0 THEN
    SET @sql = 'ALTER TABLE enrollments DROP INDEX uq_enrollment_course_email';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  SELECT COUNT(*) INTO v_count
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'enrollments'
    AND INDEX_NAME = 'idx_enrollments_course_email_status';
  IF v_count = 0 THEN
    SET @sql = 'ALTER TABLE enrollments ADD INDEX idx_enrollments_course_email_status (course_id, learner_email, status)';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  -- check constraints for JSON validity
  SELECT COUNT(*) INTO v_count
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'payments'
    AND CONSTRAINT_TYPE = 'CHECK'
    AND CONSTRAINT_NAME = 'chk_payments_payload_json';
  IF v_count = 0 THEN
    SET @sql = 'ALTER TABLE payments ADD CONSTRAINT chk_payments_payload_json CHECK (payload IS NULL OR JSON_VALID(payload))';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  SELECT COUNT(*) INTO v_count
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'quiz_questions'
    AND CONSTRAINT_TYPE = 'CHECK'
    AND CONSTRAINT_NAME = 'chk_quiz_questions_options_json';
  IF v_count = 0 THEN
    SET @sql = 'ALTER TABLE quiz_questions ADD CONSTRAINT chk_quiz_questions_options_json CHECK (JSON_VALID(options_json))';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;
END $$

CALL sp_007_hardening_idempotent() $$
DROP PROCEDURE IF EXISTS sp_007_hardening_idempotent $$

DELIMITER ;

INSERT INTO schema_migrations (migration)
VALUES ('007_hardening_idempotent.sql')
ON DUPLICATE KEY UPDATE
  migration = VALUES(migration);

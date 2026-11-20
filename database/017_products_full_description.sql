-- 017_products_full_description.sql
-- Add long description field for product management form and storefront detail usage.

CREATE TABLE IF NOT EXISTS schema_migrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  migration VARCHAR(120) NOT NULL UNIQUE,
  executed_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$

DROP PROCEDURE IF EXISTS sp_017_products_full_description $$
CREATE PROCEDURE sp_017_products_full_description()
BEGIN
  DECLARE v_count INT DEFAULT 0;

  SELECT COUNT(*) INTO v_count
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'products'
    AND COLUMN_NAME = 'full_description';

  IF v_count = 0 THEN
    SET @sql = 'ALTER TABLE products ADD COLUMN full_description MEDIUMTEXT NULL AFTER description';
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;
END $$

CALL sp_017_products_full_description() $$
DROP PROCEDURE IF EXISTS sp_017_products_full_description $$

DELIMITER ;

INSERT INTO schema_migrations (migration)
VALUES ('017_products_full_description.sql')
ON DUPLICATE KEY UPDATE
  migration = VALUES(migration);

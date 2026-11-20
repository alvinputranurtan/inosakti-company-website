-- 010_catalog_products_cms.sql
-- Upgrade commerce catalog from hardcoded UI to DB-managed CMS content.

CREATE TABLE IF NOT EXISTS schema_migrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  migration VARCHAR(120) NOT NULL UNIQUE,
  executed_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$

DROP PROCEDURE IF EXISTS sp_010_catalog_upgrade $$
CREATE PROCEDURE sp_010_catalog_upgrade()
BEGIN
  DECLARE v_count INT DEFAULT 0;

  -- 1) product_categories table
  SELECT COUNT(*) INTO v_count
  FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'product_categories';
  IF v_count = 0 THEN
    SET @sql = "CREATE TABLE product_categories (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      slug VARCHAR(191) NOT NULL UNIQUE,
      name VARCHAR(120) NOT NULL,
      is_active TINYINT(1) NOT NULL DEFAULT 1,
      created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  -- 2) add products.category_id
  SELECT COUNT(*) INTO v_count
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'products'
    AND COLUMN_NAME = 'category_id';
  IF v_count = 0 THEN
    SET @sql = "ALTER TABLE products ADD COLUMN category_id BIGINT UNSIGNED NULL AFTER stock";
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  -- 3) add products.image_path
  SELECT COUNT(*) INTO v_count
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'products'
    AND COLUMN_NAME = 'image_path';
  IF v_count = 0 THEN
    SET @sql = "ALTER TABLE products ADD COLUMN image_path VARCHAR(255) NULL AFTER description";
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  -- 4) add index + FK (if missing)
  SELECT COUNT(*) INTO v_count
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'products'
    AND INDEX_NAME = 'idx_products_category_id';
  IF v_count = 0 THEN
    SET @sql = "ALTER TABLE products ADD INDEX idx_products_category_id (category_id)";
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;

  SELECT COUNT(*) INTO v_count
  FROM information_schema.REFERENTIAL_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND CONSTRAINT_NAME = 'fk_products_category';
  IF v_count = 0 THEN
    SET @sql = "ALTER TABLE products
      ADD CONSTRAINT fk_products_category
      FOREIGN KEY (category_id) REFERENCES product_categories(id)
      ON DELETE SET NULL";
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;
END $$

CALL sp_010_catalog_upgrade() $$
DROP PROCEDURE IF EXISTS sp_010_catalog_upgrade $$

DELIMITER ;

-- Seed categories
INSERT INTO product_categories (slug, name, is_active)
VALUES
  ('smart-systems', 'Sistem Pintar', 1),
  ('components', 'Komponen', 1)
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  is_active = VALUES(is_active);

-- Seed initial products (from previous hardcoded shop cards)
INSERT INTO products (sku, slug, name, description, price, stock, is_active, category_id, image_path)
SELECT
  'IS-SMART-001',
  'modul-early-warning-system',
  'Modul Early Warning System',
  'IoT menggunakan ESP32 untuk deteksi dini kebencanaan dan sistem peringatan real-time.',
  450000.00,
  20,
  1,
  pc.id,
  'assets/content/shop/images/produk_1.png'
FROM product_categories pc
WHERE pc.slug='smart-systems'
ON DUPLICATE KEY UPDATE
  name=VALUES(name),
  description=VALUES(description),
  price=VALUES(price),
  stock=VALUES(stock),
  is_active=VALUES(is_active),
  category_id=VALUES(category_id),
  image_path=VALUES(image_path);

INSERT INTO products (sku, slug, name, description, price, stock, is_active, category_id, image_path)
SELECT
  'IS-SMART-002',
  'modul-monitoring-greenhouse',
  'Modul Monitoring Greenhouse',
  'Monitoring Greenhouse menggunakan ESP32 dengan sensor suhu, kelembaban, dan intensitas cahaya.',
  450000.00,
  15,
  1,
  pc.id,
  'assets/content/shop/images/produk_2.png'
FROM product_categories pc
WHERE pc.slug='smart-systems'
ON DUPLICATE KEY UPDATE
  name=VALUES(name),
  description=VALUES(description),
  price=VALUES(price),
  stock=VALUES(stock),
  is_active=VALUES(is_active),
  category_id=VALUES(category_id),
  image_path=VALUES(image_path);

INSERT INTO products (sku, slug, name, description, price, stock, is_active, category_id, image_path)
SELECT
  'IS-COMP-001',
  'raspberry-pi-4',
  'Raspberry Pi 4',
  'Raspberry Pi 4 kondisi baru dengan RAM varian tinggi untuk kebutuhan komputasi edge.',
  450000.00,
  10,
  1,
  pc.id,
  'assets/content/shop/images/produk_3.png'
FROM product_categories pc
WHERE pc.slug='components'
ON DUPLICATE KEY UPDATE
  name=VALUES(name),
  description=VALUES(description),
  price=VALUES(price),
  stock=VALUES(stock),
  is_active=VALUES(is_active),
  category_id=VALUES(category_id),
  image_path=VALUES(image_path);

INSERT INTO products (sku, slug, name, description, price, stock, is_active, category_id, image_path)
SELECT
  'IS-COMP-002',
  'adaptor-12v-3a',
  'Adaptor 12v 3a',
  'Merk Taffware, output stabil 12v 3a untuk power supply proyek elektronik dan router.',
  450000.00,
  25,
  1,
  pc.id,
  'assets/content/shop/images/produk_4.png'
FROM product_categories pc
WHERE pc.slug='components'
ON DUPLICATE KEY UPDATE
  name=VALUES(name),
  description=VALUES(description),
  price=VALUES(price),
  stock=VALUES(stock),
  is_active=VALUES(is_active),
  category_id=VALUES(category_id),
  image_path=VALUES(image_path);

INSERT INTO schema_migrations (migration)
VALUES ('010_catalog_products_cms.sql')
ON DUPLICATE KEY UPDATE migration=VALUES(migration);

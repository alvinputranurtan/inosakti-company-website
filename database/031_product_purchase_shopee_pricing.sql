-- Purchase cost, editable channel prices, and a global safe Shopee fee estimate.
ALTER TABLE products
  ADD COLUMN IF NOT EXISTS purchase_price DECIMAL(12,2) NULL AFTER price,
  ADD COLUMN IF NOT EXISTS shopee_price DECIMAL(12,2) NULL AFTER purchase_price;

CREATE TABLE IF NOT EXISTS commerce_settings (
  setting_key VARCHAR(100) NOT NULL,
  setting_value VARCHAR(255) NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO commerce_settings(setting_key,setting_value)
VALUES('shopee_safe_fee_percent','8')
ON DUPLICATE KEY UPDATE setting_key=VALUES(setting_key);

INSERT INTO schema_migrations(migration)
VALUES('031_product_purchase_shopee_pricing.sql')
ON DUPLICATE KEY UPDATE migration=VALUES(migration);

-- Additional physical inventory counted on 12 July 2026.
-- Duplicate "TDS meter 1pcs" lines are consolidated into stock 2.
-- Selling prices remain zero until a purchase price is entered in admin.

INSERT INTO product_categories (slug,name,is_active)
VALUES ('components','Komponen',1)
ON DUPLICATE KEY UPDATE name=VALUES(name),is_active=VALUES(is_active);

SET @components_category_id=(SELECT id FROM product_categories WHERE slug='components' LIMIT 1);

INSERT INTO products (sku,slug,name,description,image_path,price,stock,category_id,is_active)
VALUES
 ('INV-LCD-16X2-YELLOW','lcd-16x2-yellow','LCD 16×2 Kuning','Layar karakter LCD 16×2 dengan backlight kuning.','assets/content/shop/images/inventory-placeholder.svg',0.00,1,@components_category_id,1),
 ('INV-LCD-16X2-BLUE','lcd-16x2-blue','LCD 16×2 Biru','Layar karakter LCD 16×2 dengan backlight biru.','assets/content/shop/images/inventory-placeholder.svg',0.00,1,@components_category_id,1),
 ('INV-LCD-20X4-BLUE','lcd-20x4-blue','LCD 20×4 Biru','Layar karakter LCD 20×4 dengan backlight biru.','assets/content/shop/images/inventory-placeholder.svg',0.00,1,@components_category_id,1),
 ('INV-TDS-METER','tds-meter','TDS Meter','Sensor/meter Total Dissolved Solids untuk pengukuran kualitas air.','assets/content/shop/images/inventory-placeholder.svg',0.00,2,@components_category_id,1),
 ('INV-ESP32-DEVKITC-V1-TYPEC-CP2102','esp32-devkitc-v1-usb-type-c-cp2102','ESP32 DevKitC V1 USB Type-C CP2102','Board ESP32 DevKitC V1 dengan konektor USB Type-C dan USB-to-serial CP2102.','assets/content/shop/images/inventory-placeholder.svg',0.00,1,@components_category_id,1),
 ('INV-DURADUS-MINI','duradus-mini','Duradus Mini','Baterai Duradus ukuran mini.','assets/img/product-image/electronics/Duradus-Mini-1.png|assets/img/product-image/electronics/Duradus-Mini-2.png',0.00,2,@components_category_id,1)
ON DUPLICATE KEY UPDATE
 name=VALUES(name),description=VALUES(description),stock=VALUES(stock),category_id=VALUES(category_id),is_active=VALUES(is_active),image_path=VALUES(image_path);

INSERT INTO schema_migrations (migration)
VALUES ('032_stock_opname_additional_electronics_20260712.sql')
ON DUPLICATE KEY UPDATE migration=VALUES(migration);

-- 025_product_images_electronics_20260711.sql
-- Assign product galleries supplied in assets/img/product-image/electronics.

UPDATE products
SET image_path = CASE sku
  WHEN 'INV-ARDUINO-NANO' THEN 'assets/img/product-image/electronics/Arduino-Nano-1.png|assets/img/product-image/electronics/Arduino-Nano-2.png|assets/img/product-image/electronics/Arduino-Nano-3.png'
  WHEN 'INV-STM32' THEN 'assets/img/product-image/electronics/STM32-Blue-Pill-1.png|assets/img/product-image/electronics/STM32-Blue-Pill-2.png|assets/img/product-image/electronics/STM32-Blue-Pill-3.png'
  WHEN 'INV-PH-SENSOR' THEN 'assets/img/product-image/electronics/Sensor-PH-Air-1.png|assets/img/product-image/electronics/Sensor-PH-Air-2.png'
  WHEN 'INV-DS18B20-3M' THEN 'assets/img/product-image/electronics/DS18B20-1.png'
  WHEN 'INV-DURADUS-JUMBO' THEN 'assets/img/product-image/electronics/Duradus-Jumbo-1.png|assets/img/product-image/electronics/Duradus-Jumbo-2.png|assets/img/product-image/electronics/Duradus-Jumbo-3.png'
  ELSE image_path
END
WHERE sku IN (
  'INV-ARDUINO-NANO',
  'INV-STM32',
  'INV-PH-SENSOR',
  'INV-DS18B20-3M',
  'INV-DURADUS-JUMBO'
);

INSERT INTO schema_migrations (migration)
VALUES ('025_product_images_electronics_20260711.sql')
ON DUPLICATE KEY UPDATE migration = VALUES(migration);

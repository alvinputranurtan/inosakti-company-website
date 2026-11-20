-- Assign newly supplied electronic product photos.
UPDATE products
SET image_path = CASE sku
  WHEN 'IS-COMP-001' THEN 'assets/img/product-image/electronics/Raspberrry-PI-4-1.png'
  WHEN 'IS-COMP-002' THEN 'assets/img/product-image/electronics/Taffware-12VDC-Adaptor-1.png'
  WHEN 'INV-MATRIX-PCB-9X12' THEN 'assets/img/product-image/electronics/PCB-Matrix-9x12cm-1.png'
  WHEN 'INV-BROCO-UNIVERSAL-PLUG' THEN 'assets/img/product-image/electronics/Steker-Broco-Arde-1.png'
  ELSE image_path
END
WHERE sku IN ('IS-COMP-001', 'IS-COMP-002', 'INV-MATRIX-PCB-9X12', 'INV-BROCO-UNIVERSAL-PLUG');

INSERT INTO schema_migrations (migration)
VALUES ('027_product_images_electronics_additional_20260711.sql')
ON DUPLICATE KEY UPDATE migration = VALUES(migration);

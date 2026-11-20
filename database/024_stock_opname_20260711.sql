-- 024_stock_opname_20260711.sql
-- Records physical inventory counted on 11 July 2026. Prices are intentionally
-- zero for newly added items because this opname did not provide selling prices.

INSERT INTO product_categories (slug, name, is_active)
VALUES ('components', 'Komponen', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), is_active = VALUES(is_active);

SET @components_category_id = (
  SELECT id FROM product_categories WHERE slug = 'components' LIMIT 1
);

INSERT INTO products (sku, slug, name, description, image_path, price, stock, category_id, is_active)
VALUES
  ('INV-BUZZER-PASSIVE-3-5V', 'buzzer-passive-3v-5v', 'Buzzer Passive 3V–5V', 'Buzzer pasif untuk proyek elektronik, rentang tegangan 3V hingga 5V.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 3, @components_category_id, 1),
  ('INV-BUZZER-ACTIVE-LOW-3V', 'buzzer-module-active-low-3v', 'Buzzer Module Active Low 3V', 'Modul buzzer aktif dengan trigger active-low, 3V.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 3, @components_category_id, 1),
  ('INV-RELAY-3V', 'relay-3v', 'Relay 3V', 'Modul relay 3V.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 2, @components_category_id, 1),
  ('INV-RELAY-12V', 'relay-12v', 'Relay 12V', 'Modul relay 12V.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 1, @components_category_id, 1),
  ('INV-LM2596', 'lm2596-module', 'Modul LM2596', 'Modul step-down DC-DC LM2596.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 1, @components_category_id, 1),
  ('INV-SKUN-O-1MM', 'skun-o-1mm', 'Skun O 1 mm', 'Terminal ring (skun O) ukuran 1 mm.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 10, @components_category_id, 1),
  ('INV-SKUN-O-2MM', 'skun-o-2mm', 'Skun O 2 mm', 'Terminal ring (skun O) ukuran 2 mm.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 10, @components_category_id, 1),
  ('INV-SKUN-O-3MM', 'skun-o-3mm', 'Skun O 3 mm', 'Terminal ring (skun O) ukuran 3 mm.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 10, @components_category_id, 1),
  ('INV-SKUN-O-4MM', 'skun-o-4mm', 'Skun O 4 mm', 'Terminal ring (skun O) ukuran 4 mm.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 10, @components_category_id, 1),
  ('INV-SKUN-O-5MM', 'skun-o-5mm', 'Skun O 5 mm', 'Terminal ring (skun O) ukuran 5 mm.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 10, @components_category_id, 1),
  ('INV-SKUN-O-6MM', 'skun-o-6mm', 'Skun O 6 mm', 'Terminal ring (skun O) ukuran 6 mm.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 10, @components_category_id, 1),
  ('INV-ARDUINO-NANO', 'arduino-nano', 'Arduino Nano', 'Board mikrokontroler Arduino Nano.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 2, @components_category_id, 1),
  ('INV-OLED-096-WHITE', 'oled-screen-096-inch-white', 'OLED Screen 0.96 Inch Putih', 'Layar OLED 0.96 inci warna putih.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 1, @components_category_id, 1),
  ('INV-ESP-CYD-TFT', 'esp-cyd-tft', 'ESP CYD TFT', 'ESP Cheap Yellow Display dengan layar TFT.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 1, @components_category_id, 1),
  ('INV-STM32', 'stm32', 'STM32', 'Board mikrokontroler STM32.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 3, @components_category_id, 1),
  ('INV-WATER-LEVEL-SENSOR', 'water-level-sensor', 'Water Level Sensor', 'Sensor ketinggian atau level air.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 3, @components_category_id, 1),
  ('INV-RAIN-SENSOR', 'rain-sensor', 'Sensor Hujan', 'Sensor pendeteksi hujan.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 3, @components_category_id, 1),
  ('INV-MICROSERVO-SG90', 'microservo-sg90', 'Microservo SG90', 'Motor servo mikro SG90.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 1, @components_category_id, 1),
  ('INV-ELCO-1000UF-25V', 'kapasitor-elco-chongx-1000uf-25v', 'Kapasitor Elco Chongx 1000µF 25V', 'Kapasitor elektrolit Chongx 1000µF 25V.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 15, @components_category_id, 1),
  ('INV-PUSH-BUTTON-SMALL', 'push-button-bulat-kecil', 'Push Button Bulat Kecil', 'Tombol tekan bulat ukuran kecil.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 5, @components_category_id, 1),
  ('INV-ROTARY-ENCODER-KY', 'rotary-encoder-ky', 'Rotary Encoder KY', 'Modul rotary encoder seri KY.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 2, @components_category_id, 1),
  ('INV-ESP32-CAM', 'esp32-cam', 'ESP32-CAM', 'Modul ESP32 dengan kamera.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 4, @components_category_id, 1),
  ('INV-ESP32-CAM-PROGRAMMER', 'esp32-cam-programmer', 'ESP32-CAM Programmer', 'Board programmer untuk ESP32-CAM.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 1, @components_category_id, 1),
  ('INV-LEVEL-SHIFTER-4CH', 'level-shifter-4-channel-bidirectional', 'Level Shifter 4 Channel Bidirectional', 'Modul level shifter dua arah, 4 kanal.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 18, @components_category_id, 1),
  ('INV-ESP32-DOIT-DEVKITC-V1-USB-C', 'esp32-doit-devkitc-v1-usb-c', 'ESP32 DOIT DevKitC V1 USB Type-C', 'Board ESP32 DOIT DevKitC V1 dengan USB Type-C.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 8, @components_category_id, 1),
  ('INV-ESP-01', 'esp-01', 'ESP-01', 'Modul Wi-Fi ESP-01.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 2, @components_category_id, 1),
  ('INV-ADS1115', 'ads1115', 'ADS1115', 'Modul ADC ADS1115.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 3, @components_category_id, 1),
  ('INV-EDGE-CONNECTOR-5PIN', 'edge-connector-5-pin', 'Edge Connector 5 Pin', 'Konektor edge 5 pin.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 3, @components_category_id, 1),
  ('INV-EDGE-CONNECTOR-4PIN', 'edge-connector-4-pin', 'Edge Connector 4 Pin', 'Konektor edge 4 pin.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 4, @components_category_id, 1),
  ('INV-EDGE-CONNECTOR-3PIN', 'edge-connector-3-pin', 'Edge Connector 3 Pin', 'Konektor edge 3 pin.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 9, @components_category_id, 1),
  ('INV-EDGE-CONNECTOR-2PIN', 'edge-connector-2-pin', 'Edge Connector 2 Pin', 'Konektor edge 2 pin.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 5, @components_category_id, 1),
  ('INV-TBLOCK-2PIN', 'tblock-2-pin', 'T-Block 2 Pin', 'Terminal block 2 pin.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 7, @components_category_id, 1),
  ('INV-BOX-X1', 'box-x1', 'Box X1', 'Box proyek ukuran X1.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 2, @components_category_id, 1),
  ('INV-MATRIX-PCB-9X12', 'matrix-pcb-9x12', 'Matrix PCB 9×12', 'PCB matriks ukuran 9×12 cm.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 1, @components_category_id, 1),
  ('INV-BROCO-UNIVERSAL-PLUG', 'broco-steker-universal', 'Broco Steker Universal', 'Steker universal merek Broco.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 1, @components_category_id, 1),
  ('INV-JETSON-ORIN-NANO-SUPER', 'jetson-orin-nano-super', 'Jetson Orin Nano Super', 'NVIDIA Jetson Orin Nano Super.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 3, @components_category_id, 1),
  ('INV-PH-SENSOR', 'sensor-ph', 'Sensor pH', 'Sensor untuk pengukuran pH.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 1, @components_category_id, 1),
  ('INV-ESP-01-DHT11-MODULE', 'esp-01-dht11-module', 'ESP-01 DHT11 Module', 'Modul ESP-01 dengan sensor suhu dan kelembapan DHT11.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 2, @components_category_id, 1),
  ('INV-DS18B20-3M', 'ds18b20-3-meter', 'DS18B20 3 Meter', 'Sensor suhu DS18B20 dengan kabel 3 meter.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 2, @components_category_id, 1),
  ('INV-DURADUS-JUMBO', 'duradus-jumbo', 'Duradus Jumbo', 'Baterai Duradus ukuran jumbo.', 'assets/content/shop/images/inventory-placeholder.svg', 0.00, 1, @components_category_id, 1)
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  description = VALUES(description),
  stock = VALUES(stock),
  category_id = VALUES(category_id),
  is_active = VALUES(is_active),
  image_path = VALUES(image_path);

-- Existing catalog rows matched the opname list and retain their established
-- descriptions, prices, and product photos.
UPDATE products SET stock = 1, is_active = 1 WHERE sku IN ('IS-COMP-001', 'IS-COMP-002');

INSERT INTO schema_migrations (migration)
VALUES ('024_stock_opname_20260711.sql')
ON DUPLICATE KEY UPDATE migration = VALUES(migration);

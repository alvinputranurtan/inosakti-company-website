-- 018_lms_content_management.sql
-- Add resource table for LMS and seed Basic IoT with ESP32 course content.

CREATE TABLE IF NOT EXISTS schema_migrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  migration VARCHAR(120) NOT NULL UNIQUE,
  executed_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS course_resources (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id BIGINT UNSIGNED NOT NULL,
  resource_order INT UNSIGNED NOT NULL DEFAULT 1,
  title VARCHAR(255) NOT NULL,
  resource_type ENUM('file','link','dataset','code') NOT NULL DEFAULT 'file',
  resource_url VARCHAR(255) NULL,
  description TEXT NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_course_resource_order (course_id, resource_order),
  INDEX idx_course_resources_course (course_id),
  CONSTRAINT fk_course_resources_course
    FOREIGN KEY (course_id) REFERENCES courses(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @lang_id := (
  SELECT id FROM languages WHERE code = 'id' ORDER BY id ASC LIMIT 1
);
SET @lang_id := COALESCE(@lang_id, (SELECT id FROM languages ORDER BY id ASC LIMIT 1));

INSERT INTO course_categories (slug, name)
SELECT 'iot-embedded', 'IoT & Embedded'
WHERE NOT EXISTS (SELECT 1 FROM course_categories WHERE slug = 'iot-embedded');

SET @category_id := (
  SELECT id FROM course_categories WHERE slug = 'iot-embedded' LIMIT 1
);

INSERT INTO instructors (display_name, bio, expertise)
SELECT
  'Tim InoSakti Learning',
  'Tim instruktur praktisi embedded, AIoT, dan otomasi industri.',
  'ESP32, MQTT, Dashboard, Industrial IoT'
WHERE NOT EXISTS (SELECT 1 FROM instructors WHERE display_name = 'Tim InoSakti Learning');

SET @instructor_id := (
  SELECT id FROM instructors WHERE display_name = 'Tim InoSakti Learning' LIMIT 1
);

SET @course_slug := 'basic-iot-esp32';

SET @existing_course_id := (
  SELECT ct.course_id
  FROM course_translations ct
  WHERE ct.slug = @course_slug AND ct.language_id = @lang_id
  LIMIT 1
);

INSERT INTO courses (category_id, instructor_id, level, price, status, featured_image, published_at, created_at, updated_at)
SELECT
  @category_id,
  @instructor_id,
  'beginner',
  450000.00,
  'published',
  'https://images.unsplash.com/photo-1553406830-ef2513450d76?q=80&w=1600&auto=format&fit=crop',
  NOW(),
  NOW(),
  NOW()
WHERE @existing_course_id IS NULL;

SET @course_id := COALESCE(@existing_course_id, LAST_INSERT_ID());

INSERT INTO course_translations (
  course_id,
  language_id,
  slug,
  title,
  short_description,
  full_description,
  seo_title,
  seo_description,
  created_at,
  updated_at
)
SELECT
  @course_id,
  @lang_id,
  @course_slug,
  'Basic IoT dengan ESP32 dari Nol sampai Siap Deploy',
  'Belajar IoT end-to-end: sensor, konektivitas WiFi, MQTT, dashboard, dan deployment mini project dengan ESP32.',
  'Kelas ini dirancang untuk pemula yang ingin langsung membangun sistem IoT praktis menggunakan ESP32. Materi meliputi fondasi hardware, pemrograman mikrokontroler, komunikasi data (HTTP/MQTT), integrasi dashboard, troubleshooting, dan best practice keamanan dasar.',
  'Basic IoT dengan ESP32 - InoSakti Learning',
  'Pelajari Basic IoT dengan ESP32 dari dasar hingga mini project siap deploy.',
  NOW(),
  NOW()
WHERE @course_id IS NOT NULL
  AND @lang_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM course_translations
    WHERE course_id = @course_id AND language_id = @lang_id
  );

INSERT INTO course_modules (course_id, module_order, title, created_at, updated_at)
SELECT @course_id, 1, 'Fondasi IoT dan ESP32', NOW(), NOW()
WHERE @course_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_modules WHERE course_id = @course_id AND module_order = 1);

INSERT INTO course_modules (course_id, module_order, title, created_at, updated_at)
SELECT @course_id, 2, 'Sensor, Aktuator, dan Data', NOW(), NOW()
WHERE @course_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_modules WHERE course_id = @course_id AND module_order = 2);

INSERT INTO course_modules (course_id, module_order, title, created_at, updated_at)
SELECT @course_id, 3, 'Konektivitas WiFi, HTTP, dan MQTT', NOW(), NOW()
WHERE @course_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_modules WHERE course_id = @course_id AND module_order = 3);

INSERT INTO course_modules (course_id, module_order, title, created_at, updated_at)
SELECT @course_id, 4, 'Dashboard, Deployment, dan Security Basic', NOW(), NOW()
WHERE @course_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_modules WHERE course_id = @course_id AND module_order = 4);

SET @module1 := (SELECT id FROM course_modules WHERE course_id = @course_id AND module_order = 1 LIMIT 1);
SET @module2 := (SELECT id FROM course_modules WHERE course_id = @course_id AND module_order = 2 LIMIT 1);
SET @module3 := (SELECT id FROM course_modules WHERE course_id = @course_id AND module_order = 3 LIMIT 1);
SET @module4 := (SELECT id FROM course_modules WHERE course_id = @course_id AND module_order = 4 LIMIT 1);

INSERT INTO course_lessons (module_id, lesson_order, title, lesson_type, content_url, content_body, duration_seconds, is_preview, created_at, updated_at)
SELECT @module1, 1, 'Mindset Project IoT dan Arsitektur Sistem', 'video', '', 'Membedah arsitektur edge-device, broker, backend, dashboard.', 780, 1, NOW(), NOW()
WHERE @module1 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_lessons WHERE module_id = @module1 AND lesson_order = 1);

INSERT INTO course_lessons (module_id, lesson_order, title, lesson_type, content_url, content_body, duration_seconds, is_preview, created_at, updated_at)
SELECT @module1, 2, 'ESP32 Pinout, Power, dan Toolchain Setup', 'video', '', 'Setup board manager ESP32, serial monitor, struktur sketch.', 950, 0, NOW(), NOW()
WHERE @module1 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_lessons WHERE module_id = @module1 AND lesson_order = 2);

INSERT INTO course_lessons (module_id, lesson_order, title, lesson_type, content_url, content_body, duration_seconds, is_preview, created_at, updated_at)
SELECT @module2, 1, 'Membaca Sensor DHT dan Filtering Data Dasar', 'video', '', 'Baca sensor suhu/kelembapan, validasi range, smoothing sederhana.', 1020, 0, NOW(), NOW()
WHERE @module2 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_lessons WHERE module_id = @module2 AND lesson_order = 1);

INSERT INTO course_lessons (module_id, lesson_order, title, lesson_type, content_url, content_body, duration_seconds, is_preview, created_at, updated_at)
SELECT @module2, 2, 'Kontrol Relay/LED dengan State Machine Ringan', 'article', '', 'Pola non-blocking loop untuk actuator control yang stabil.', 870, 0, NOW(), NOW()
WHERE @module2 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_lessons WHERE module_id = @module2 AND lesson_order = 2);

INSERT INTO course_lessons (module_id, lesson_order, title, lesson_type, content_url, content_body, duration_seconds, is_preview, created_at, updated_at)
SELECT @module3, 1, 'Koneksi WiFi yang Tahan Putus', 'video', '', 'Implementasi retry/backoff dan reconnect strategy.', 900, 0, NOW(), NOW()
WHERE @module3 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_lessons WHERE module_id = @module3 AND lesson_order = 1);

INSERT INTO course_lessons (module_id, lesson_order, title, lesson_type, content_url, content_body, duration_seconds, is_preview, created_at, updated_at)
SELECT @module3, 2, 'Interfacing ESP32 dengan MQTT Broker', 'video', '', 'Publish telemetry, subscribe command, QoS, dan topic naming.', 1260, 0, NOW(), NOW()
WHERE @module3 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_lessons WHERE module_id = @module3 AND lesson_order = 2);

INSERT INTO course_lessons (module_id, lesson_order, title, lesson_type, content_url, content_body, duration_seconds, is_preview, created_at, updated_at)
SELECT @module3, 3, 'HTTP API untuk Device Provisioning', 'article', '', 'Endpoint sederhana untuk konfigurasi awal perangkat.', 840, 0, NOW(), NOW()
WHERE @module3 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_lessons WHERE module_id = @module3 AND lesson_order = 3);

INSERT INTO course_lessons (module_id, lesson_order, title, lesson_type, content_url, content_body, duration_seconds, is_preview, created_at, updated_at)
SELECT @module4, 1, 'Monitoring Dashboard dan Alerting Dasar', 'video', '', 'Visualisasi data dan aturan threshold alert.', 1080, 0, NOW(), NOW()
WHERE @module4 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_lessons WHERE module_id = @module4 AND lesson_order = 1);

INSERT INTO course_lessons (module_id, lesson_order, title, lesson_type, content_url, content_body, duration_seconds, is_preview, created_at, updated_at)
SELECT @module4, 2, 'Mini Project: Smart Environment Monitor', 'quiz', '', 'Uji pemahaman akhir: arsitektur, coding, dan troubleshooting.', 1500, 0, NOW(), NOW()
WHERE @module4 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_lessons WHERE module_id = @module4 AND lesson_order = 2);

INSERT INTO course_resources (course_id, resource_order, title, resource_type, resource_url, description, created_at, updated_at)
SELECT @course_id, 1, 'MQTT Architecture Guide', 'file', '/assets/learning/esp32-basic/resources/mqtt-architecture-guide.md', 'Panduan arsitektur MQTT untuk perangkat IoT', NOW(), NOW()
WHERE @course_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_resources WHERE course_id = @course_id AND resource_order = 1);

INSERT INTO course_resources (course_id, resource_order, title, resource_type, resource_url, description, created_at, updated_at)
SELECT @course_id, 2, 'ESP32 MQTT Starter Code', 'code', '/assets/learning/esp32-basic/resources/esp32-mqtt-starter.ino', 'Starter code publish/subscribe untuk ESP32', NOW(), NOW()
WHERE @course_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_resources WHERE course_id = @course_id AND resource_order = 2);

INSERT INTO course_resources (course_id, resource_order, title, resource_type, resource_url, description, created_at, updated_at)
SELECT @course_id, 3, 'Sample Sensor Dataset', 'dataset', '/assets/learning/esp32-basic/resources/sensor-dataset.csv', 'Dataset telemetry suhu/kelembapan sample', NOW(), NOW()
WHERE @course_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_resources WHERE course_id = @course_id AND resource_order = 3);

INSERT INTO schema_migrations (migration)
VALUES ('018_lms_content_management.sql')
ON DUPLICATE KEY UPDATE
  migration = VALUES(migration);


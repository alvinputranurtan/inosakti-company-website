-- 019_lms_fully_dynamic_content.sql
-- Fully database-driven LMS content for course pages, media, and assessments.

CREATE TABLE IF NOT EXISTS course_page_configs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id BIGINT UNSIGNED NOT NULL,
  page_key ENUM('landing','classroom','resources','slides','quiz','exam','essay','certificate') NOT NULL,
  title VARCHAR(255) NULL,
  subtitle VARCHAR(255) NULL,
  description TEXT NULL,
  content_html MEDIUMTEXT NULL,
  layout_json JSON NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_course_page_key (course_id, page_key),
  CONSTRAINT fk_course_page_configs_course
    FOREIGN KEY (course_id) REFERENCES courses(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS course_media (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id BIGINT UNSIGNED NOT NULL,
  media_order INT UNSIGNED NOT NULL DEFAULT 1,
  title VARCHAR(255) NOT NULL,
  media_kind ENUM('image','video','audio','document','spreadsheet','presentation','code','dataset') NOT NULL DEFAULT 'document',
  file_url VARCHAR(255) NOT NULL,
  mime_type VARCHAR(120) NULL,
  description TEXT NULL,
  meta_json JSON NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_course_media_order (course_id, media_order),
  INDEX idx_course_media_kind (course_id, media_kind),
  CONSTRAINT fk_course_media_course
    FOREIGN KEY (course_id) REFERENCES courses(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS course_assessments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id BIGINT UNSIGNED NOT NULL,
  assessment_key ENUM('quiz','exam','essay') NOT NULL,
  title VARCHAR(255) NOT NULL,
  instruction_text MEDIUMTEXT NULL,
  pass_score INT UNSIGNED NOT NULL DEFAULT 70,
  layout_json JSON NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_course_assessment_key (course_id, assessment_key),
  CONSTRAINT fk_course_assessments_course
    FOREIGN KEY (course_id) REFERENCES courses(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS course_assessment_questions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  assessment_id BIGINT UNSIGNED NOT NULL,
  question_order INT UNSIGNED NOT NULL DEFAULT 1,
  question_type ENUM('mcq_single','mcq_multi','essay') NOT NULL DEFAULT 'mcq_single',
  question_text MEDIUMTEXT NOT NULL,
  answer_text MEDIUMTEXT NULL,
  hint_text TEXT NULL,
  layout_json JSON NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_assessment_question_order (assessment_id, question_order),
  CONSTRAINT fk_course_assessment_questions_assessment
    FOREIGN KEY (assessment_id) REFERENCES course_assessments(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS course_assessment_options (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question_id BIGINT UNSIGNED NOT NULL,
  option_order INT UNSIGNED NOT NULL DEFAULT 1,
  option_text TEXT NOT NULL,
  is_correct TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_question_option_order (question_id, option_order),
  CONSTRAINT fk_course_assessment_options_question
    FOREIGN KEY (question_id) REFERENCES course_assessment_questions(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @lang_id := (
  SELECT id FROM languages WHERE code = 'id' ORDER BY id ASC LIMIT 1
);
SET @lang_id := COALESCE(@lang_id, (SELECT id FROM languages ORDER BY id ASC LIMIT 1));

SET @course_slug := 'basic-iot-esp32';
SET @course_id := (
  SELECT ct.course_id
  FROM course_translations ct
  WHERE ct.slug = @course_slug AND ct.language_id = @lang_id
  LIMIT 1
);

INSERT INTO course_modules (course_id, module_order, title, created_at, updated_at)
SELECT @course_id, 5, 'Integrasi Cloud dan Operasional', NOW(), NOW()
WHERE @course_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_modules WHERE course_id = @course_id AND module_order = 5);

INSERT INTO course_modules (course_id, module_order, title, created_at, updated_at)
SELECT @course_id, 6, 'Reliability, Security, dan Finalisasi', NOW(), NOW()
WHERE @course_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_modules WHERE course_id = @course_id AND module_order = 6);

SET @module5 := (SELECT id FROM course_modules WHERE course_id = @course_id AND module_order = 5 LIMIT 1);
SET @module6 := (SELECT id FROM course_modules WHERE course_id = @course_id AND module_order = 6 LIMIT 1);

INSERT INTO course_lessons (module_id, lesson_order, title, lesson_type, content_url, content_body, duration_seconds, is_preview, created_at, updated_at)
SELECT @module5, 1, 'Data Pipeline ke Dashboard Cloud', 'article', '', 'Struktur pipeline telemetry dari ESP32 ke cloud dashboard, termasuk validasi payload dan retensi data.', 900, 0, NOW(), NOW()
WHERE @module5 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_lessons WHERE module_id = @module5 AND lesson_order = 1);

INSERT INTO course_lessons (module_id, lesson_order, title, lesson_type, content_url, content_body, duration_seconds, is_preview, created_at, updated_at)
SELECT @module5, 2, 'Logging, Alerting, dan Rule Otomasi', 'article', '', 'Mendesain alert suhu/kelembapan, logging event kritis, dan otomasi respon berbasis rule.', 960, 0, NOW(), NOW()
WHERE @module5 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_lessons WHERE module_id = @module5 AND lesson_order = 2);

INSERT INTO course_lessons (module_id, lesson_order, title, lesson_type, content_url, content_body, duration_seconds, is_preview, created_at, updated_at)
SELECT @module6, 1, 'Hardening Perangkat ESP32 di Produksi', 'article', '', 'Pengenalan secure credential storage, OTA safety, dan checklist deployment perangkat.', 1080, 0, NOW(), NOW()
WHERE @module6 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_lessons WHERE module_id = @module6 AND lesson_order = 1);

INSERT INTO course_lessons (module_id, lesson_order, title, lesson_type, content_url, content_body, duration_seconds, is_preview, created_at, updated_at)
SELECT @module6, 2, 'Presentasi Mini Project & Review Akhir', 'file', '', 'Peserta menyiapkan laporan hasil implementasi, analisis error, dan rencana scaling.', 840, 0, NOW(), NOW()
WHERE @module6 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_lessons WHERE module_id = @module6 AND lesson_order = 2);

INSERT INTO course_page_configs (course_id, page_key, title, subtitle, description, content_html, layout_json, created_at, updated_at)
SELECT
  @course_id,
  cfg.page_key,
  cfg.title,
  cfg.subtitle,
  cfg.description,
  cfg.content_html,
  cfg.layout_json,
  NOW(),
  NOW()
FROM (
  SELECT
    'landing' AS page_key,
    'Basic IoT dengan ESP32 dari Nol sampai Siap Deploy' AS title,
    'Kelas Data-Driven' AS subtitle,
    'Belajar IoT end-to-end: sensor, konektivitas WiFi, MQTT, dashboard, dan deployment mini project dengan ESP32.' AS description,
    '<p>Kelas ini dirancang untuk pemula hingga praktisi yang ingin membangun solusi IoT siap produksi dengan ESP32.</p>' AS content_html,
    JSON_OBJECT('hero_cta_primary','Mulai Kelas','hero_cta_secondary','Resources','theme','slate-accent') AS layout_json
  UNION ALL
  SELECT
    'classroom',
    'Kelas Berjalan',
    'Belajar berbasis modul',
    'Semua lesson, bacaan, dan media ditarik dari database.',
    '<p>Pilih lesson pada sidebar untuk memulai. Gunakan tombol mark complete untuk menandai progres.</p>',
    JSON_OBJECT('show_progress', true, 'sidebar_collapsible', true)
  UNION ALL
  SELECT
    'resources',
    'Downloadable Resources',
    'Materi pendukung kelas',
    'Semua file dokumen, gambar, video, audio, kode, dan dataset ada di sini.',
    '<p>Instructor dapat mengganti daftar resource kapan saja dari panel admin.</p>',
    JSON_OBJECT('download_label','Download', 'show_type_badge', true)
  UNION ALL
  SELECT
    'slides',
    'Slide Materi ESP32',
    'Presenter mode',
    'Gunakan slide untuk pendalaman konsep arsitektur dan deployment.',
    '<p>Slide terhubung ke resource jenis presentation/document pada database.</p>',
    JSON_OBJECT('viewer_mode','image_or_pdf')
  UNION ALL
  SELECT
    'quiz',
    'Quiz Evaluasi Lesson',
    'Pilihan ganda',
    'Kerjakan quiz untuk menguji pemahaman tiap lesson.',
    '<p>Soal quiz bersifat dinamis dan dapat diubah instructor kapan saja.</p>',
    JSON_OBJECT('question_per_page', 1, 'randomize', false)
  UNION ALL
  SELECT
    'exam',
    'Final Test',
    'Ujian Akhir Kelas',
    'Ujian akhir untuk validasi pemahaman secara menyeluruh.',
    '<p>Gunakan navigasi nomor soal. Jawaban tersimpan sebelum submit akhir.</p>',
    JSON_OBJECT('question_per_page', 1, 'show_navigation', true)
  UNION ALL
  SELECT
    'essay',
    'Essay Assessment',
    'Analisis konseptual',
    'Jawab pertanyaan essay secara teknis dan terstruktur.',
    '<p>Gunakan contoh kasus mini project untuk memperkuat jawaban Anda.</p>',
    JSON_OBJECT('min_words', 120, 'show_tips', true)
  UNION ALL
  SELECT
    'certificate',
    'Certificate of Completion',
    'Kelas selesai',
    'Sertifikat diterbitkan setelah semua evaluasi diselesaikan.',
    '<p>Sertifikat dapat diunduh dan dibagikan sebagai bukti kelulusan.</p>',
    JSON_OBJECT('issuer_name', 'InoSakti Learning')
) cfg
WHERE @course_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM course_page_configs cpc
    WHERE cpc.course_id = @course_id AND cpc.page_key = cfg.page_key
  );

INSERT INTO course_media (course_id, media_order, title, media_kind, file_url, mime_type, description, meta_json, created_at, updated_at)
SELECT
  @course_id,
  m.media_order,
  m.title,
  m.media_kind,
  m.file_url,
  m.mime_type,
  m.description,
  m.meta_json,
  NOW(),
  NOW()
FROM (
  SELECT
    1 AS media_order,
    'ESP32 MQTT Starter' AS title,
    'code' AS media_kind,
    '/assets/learning/esp32-basic/resources/esp32-mqtt-starter.ino' AS file_url,
    'text/plain' AS mime_type,
    'Starter code publish-subscribe ESP32' AS description,
    JSON_OBJECT('ext','.ino') AS meta_json
  UNION ALL
  SELECT
    2,
    'Sensor Dataset',
    'dataset',
    '/assets/learning/esp32-basic/resources/sensor-dataset.csv',
    'text/csv',
    'Sample data suhu & kelembapan',
    JSON_OBJECT('ext','.csv')
  UNION ALL
  SELECT
    3,
    'Panduan Arsitektur MQTT',
    'document',
    '/assets/learning/esp32-basic/resources/mqtt-architecture-guide.pdf',
    'application/pdf',
    'Dokumen arsitektur messaging IoT',
    JSON_OBJECT('ext','.pdf')
  UNION ALL
  SELECT
    4,
    'ESP32 Pinout Poster',
    'image',
    '/assets/learning/esp32-basic/resources/esp32-pinout.webp',
    'image/webp',
    'Ringkasan pinout ESP32',
    JSON_OBJECT('ext','.webp')
  UNION ALL
  SELECT
    5,
    'Demo Integrasi Dashboard',
    'video',
    '/assets/learning/esp32-basic/resources/dashboard-demo.mp4',
    'video/mp4',
    'Video alur data telemetry',
    JSON_OBJECT('ext','.mp4')
  UNION ALL
  SELECT
    6,
    'Audio Penjelasan MQTT',
    'audio',
    '/assets/learning/esp32-basic/resources/mqtt-overview.mp3',
    'audio/mpeg',
    'Ringkasan konsep MQTT',
    JSON_OBJECT('ext','.mp3')
  UNION ALL
  SELECT
    7,
    'Slide Kelas ESP32',
    'presentation',
    '/assets/learning/esp32-basic/resources/esp32-class.pptx',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'Slide presentasi kelas',
    JSON_OBJECT('ext','.pptx')
) m
WHERE @course_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM course_media cm
    WHERE cm.course_id = @course_id AND cm.media_order = m.media_order
  );

INSERT INTO course_assessments (course_id, assessment_key, title, instruction_text, pass_score, layout_json, created_at, updated_at)
SELECT
  @course_id,
  a.assessment_key,
  a.title,
  a.instruction_text,
  a.pass_score,
  a.layout_json,
  NOW(),
  NOW()
FROM (
  SELECT
    'quiz' AS assessment_key,
    'Quiz Lesson ESP32' AS title,
    'Pilih jawaban paling tepat untuk setiap pertanyaan.' AS instruction_text,
    70 AS pass_score,
    JSON_OBJECT('button_next','Submit & Next','button_back','Kembali') AS layout_json
  UNION ALL
  SELECT
    'exam',
    'Final Test ESP32',
    'Ujian final mencakup seluruh modul. Baca soal dengan teliti.',
    75,
    JSON_OBJECT('show_navigation', true, 'total_slots', 40)
  UNION ALL
  SELECT
    'essay',
    'Essay Assessment ESP32',
    'Jawab tiap pertanyaan secara argumentatif dan teknis.',
    0,
    JSON_OBJECT('textarea_min_height', 300)
) a
WHERE @course_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM course_assessments ca
    WHERE ca.course_id = @course_id AND ca.assessment_key = a.assessment_key
  );

SET @quiz_id := (
  SELECT id FROM course_assessments WHERE course_id = @course_id AND assessment_key = 'quiz' LIMIT 1
);
SET @exam_id := (
  SELECT id FROM course_assessments WHERE course_id = @course_id AND assessment_key = 'exam' LIMIT 1
);
SET @essay_id := (
  SELECT id FROM course_assessments WHERE course_id = @course_id AND assessment_key = 'essay' LIMIT 1
);

INSERT INTO course_assessment_questions (assessment_id, question_order, question_type, question_text, answer_text, hint_text, layout_json, created_at, updated_at)
SELECT @quiz_id, 1, 'mcq_single', 'Protokol mana yang paling ringan untuk komunikasi telemetry IoT bandwidth rendah?', 'MQTT', 'Perhatikan model publish-subscribe.', JSON_OBJECT('difficulty','easy'), NOW(), NOW()
WHERE @quiz_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_questions WHERE assessment_id = @quiz_id AND question_order = 1);

INSERT INTO course_assessment_questions (assessment_id, question_order, question_type, question_text, answer_text, hint_text, layout_json, created_at, updated_at)
SELECT @quiz_id, 2, 'mcq_single', 'Strategi reconnect yang baik pada ESP32 ketika WiFi terputus adalah?', 'Exponential backoff dengan batas retry', 'Hindari reconnect loop tanpa jeda.', JSON_OBJECT('difficulty','medium'), NOW(), NOW()
WHERE @quiz_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_questions WHERE assessment_id = @quiz_id AND question_order = 2);

INSERT INTO course_assessment_questions (assessment_id, question_order, question_type, question_text, answer_text, hint_text, layout_json, created_at, updated_at)
SELECT @quiz_id, 3, 'mcq_single', 'Format payload paling umum untuk telemetry lintas sistem adalah?', 'JSON', 'Pastikan mudah diparse backend dan dashboard.', JSON_OBJECT('difficulty','easy'), NOW(), NOW()
WHERE @quiz_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_questions WHERE assessment_id = @quiz_id AND question_order = 3);

INSERT INTO course_assessment_questions (assessment_id, question_order, question_type, question_text, answer_text, hint_text, layout_json, created_at, updated_at)
SELECT @exam_id, 1, 'mcq_single', 'Teknologi LPWAN yang paling cocok untuk IoT jarak jauh berdaya rendah adalah?', 'LoRaWAN', 'Bandingkan konsumsi daya dan jangkauan.', JSON_OBJECT('difficulty','medium'), NOW(), NOW()
WHERE @exam_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_questions WHERE assessment_id = @exam_id AND question_order = 1);

INSERT INTO course_assessment_questions (assessment_id, question_order, question_type, question_text, answer_text, hint_text, layout_json, created_at, updated_at)
SELECT @exam_id, 2, 'mcq_multi', 'Pilih praktik yang meningkatkan reliabilitas sistem ESP32 (jawaban lebih dari satu).', 'Retry MQTT; Watchdog timer; Validasi payload', 'Fokus pada reliability di device dan transport.', JSON_OBJECT('difficulty','hard'), NOW(), NOW()
WHERE @exam_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_questions WHERE assessment_id = @exam_id AND question_order = 2);

INSERT INTO course_assessment_questions (assessment_id, question_order, question_type, question_text, answer_text, hint_text, layout_json, created_at, updated_at)
SELECT @exam_id, 3, 'mcq_single', 'Mekanisme paling tepat untuk update firmware ESP32 di lapangan adalah?', 'OTA update dengan validasi image', 'Perhatikan rollback dan keamanan binary.', JSON_OBJECT('difficulty','medium'), NOW(), NOW()
WHERE @exam_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_questions WHERE assessment_id = @exam_id AND question_order = 3);

INSERT INTO course_assessment_questions (assessment_id, question_order, question_type, question_text, answer_text, hint_text, layout_json, created_at, updated_at)
SELECT @essay_id, 1, 'essay', 'Jelaskan peran MQTT dalam jaringan IoT low-power dan bagaimana publish-subscribe membantu efisiensi bandwidth.', 'Jawaban ideal mencakup broker, topic design, QoS, keepalive, dan trade-off latency/reliability.', 'Sertakan contoh telemetry topic dan command topic.', JSON_OBJECT('min_words', 120), NOW(), NOW()
WHERE @essay_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_questions WHERE assessment_id = @essay_id AND question_order = 1);

INSERT INTO course_assessment_questions (assessment_id, question_order, question_type, question_text, answer_text, hint_text, layout_json, created_at, updated_at)
SELECT @essay_id, 2, 'essay', 'Rancang arsitektur mini project smart environment monitor dari perangkat hingga dashboard.', 'Jawaban ideal mencakup device layer, protocol layer, backend ingestion, storage, dashboard, dan alert.', 'Tuliskan komponen, alur data, dan titik kegagalan potensial.', JSON_OBJECT('min_words', 150), NOW(), NOW()
WHERE @essay_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_questions WHERE assessment_id = @essay_id AND question_order = 2);

SET @q_quiz_1 := (SELECT id FROM course_assessment_questions WHERE assessment_id = @quiz_id AND question_order = 1 LIMIT 1);
SET @q_quiz_2 := (SELECT id FROM course_assessment_questions WHERE assessment_id = @quiz_id AND question_order = 2 LIMIT 1);
SET @q_quiz_3 := (SELECT id FROM course_assessment_questions WHERE assessment_id = @quiz_id AND question_order = 3 LIMIT 1);
SET @q_exam_1 := (SELECT id FROM course_assessment_questions WHERE assessment_id = @exam_id AND question_order = 1 LIMIT 1);
SET @q_exam_2 := (SELECT id FROM course_assessment_questions WHERE assessment_id = @exam_id AND question_order = 2 LIMIT 1);
SET @q_exam_3 := (SELECT id FROM course_assessment_questions WHERE assessment_id = @exam_id AND question_order = 3 LIMIT 1);

INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_quiz_1, 1, 'HTTP/1.1', 0, NOW(), NOW() WHERE @q_quiz_1 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_quiz_1 AND option_order = 1);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_quiz_1, 2, 'MQTT', 1, NOW(), NOW() WHERE @q_quiz_1 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_quiz_1 AND option_order = 2);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_quiz_1, 3, 'FTP', 0, NOW(), NOW() WHERE @q_quiz_1 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_quiz_1 AND option_order = 3);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_quiz_1, 4, 'SOAP XML', 0, NOW(), NOW() WHERE @q_quiz_1 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_quiz_1 AND option_order = 4);

INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_quiz_2, 1, 'Restart board tanpa jeda setiap gagal', 0, NOW(), NOW() WHERE @q_quiz_2 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_quiz_2 AND option_order = 1);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_quiz_2, 2, 'Exponential backoff dengan batas retry', 1, NOW(), NOW() WHERE @q_quiz_2 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_quiz_2 AND option_order = 2);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_quiz_2, 3, 'Disable WiFi jika gagal sekali', 0, NOW(), NOW() WHERE @q_quiz_2 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_quiz_2 AND option_order = 3);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_quiz_2, 4, 'Kirim ulang tanpa cek status koneksi', 0, NOW(), NOW() WHERE @q_quiz_2 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_quiz_2 AND option_order = 4);

INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_quiz_3, 1, 'YAML', 0, NOW(), NOW() WHERE @q_quiz_3 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_quiz_3 AND option_order = 1);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_quiz_3, 2, 'CSV', 0, NOW(), NOW() WHERE @q_quiz_3 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_quiz_3 AND option_order = 2);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_quiz_3, 3, 'JSON', 1, NOW(), NOW() WHERE @q_quiz_3 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_quiz_3 AND option_order = 3);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_quiz_3, 4, 'Biner custom tanpa schema', 0, NOW(), NOW() WHERE @q_quiz_3 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_quiz_3 AND option_order = 4);

INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_exam_1, 1, 'HTTP/2 + TLS', 0, NOW(), NOW() WHERE @q_exam_1 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_exam_1 AND option_order = 1);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_exam_1, 2, 'LoRaWAN', 1, NOW(), NOW() WHERE @q_exam_1 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_exam_1 AND option_order = 2);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_exam_1, 3, 'WebSocket', 0, NOW(), NOW() WHERE @q_exam_1 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_exam_1 AND option_order = 3);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_exam_1, 4, 'Modbus TCP', 0, NOW(), NOW() WHERE @q_exam_1 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_exam_1 AND option_order = 4);

INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_exam_2, 1, 'Retry MQTT', 1, NOW(), NOW() WHERE @q_exam_2 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_exam_2 AND option_order = 1);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_exam_2, 2, 'Watchdog timer', 1, NOW(), NOW() WHERE @q_exam_2 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_exam_2 AND option_order = 2);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_exam_2, 3, 'Validasi payload', 1, NOW(), NOW() WHERE @q_exam_2 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_exam_2 AND option_order = 3);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_exam_2, 4, 'Hardcode credential tanpa rotasi', 0, NOW(), NOW() WHERE @q_exam_2 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_exam_2 AND option_order = 4);

INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_exam_3, 1, 'OTA update dengan validasi image', 1, NOW(), NOW() WHERE @q_exam_3 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_exam_3 AND option_order = 1);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_exam_3, 2, 'Upload firmware manual via serial untuk semua device', 0, NOW(), NOW() WHERE @q_exam_3 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_exam_3 AND option_order = 2);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_exam_3, 3, 'Menyimpan binary tanpa checksum', 0, NOW(), NOW() WHERE @q_exam_3 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_exam_3 AND option_order = 3);
INSERT INTO course_assessment_options (question_id, option_order, option_text, is_correct, created_at, updated_at)
SELECT @q_exam_3, 4, 'Hanya reset perangkat saat bug muncul', 0, NOW(), NOW() WHERE @q_exam_3 IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM course_assessment_options WHERE question_id = @q_exam_3 AND option_order = 4);

INSERT INTO schema_migrations (migration)
VALUES ('019_lms_fully_dynamic_content.sql')
ON DUPLICATE KEY UPDATE
  migration = VALUES(migration);

-- 011_blog_posts_seed_from_static.sql
-- Seed blog posts from previous static pages into CMS tables.

CREATE TABLE IF NOT EXISTS schema_migrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  migration VARCHAR(120) NOT NULL UNIQUE,
  executed_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$

DROP PROCEDURE IF EXISTS sp_011_blog_seed $$
CREATE PROCEDURE sp_011_blog_seed()
BEGIN
  DECLARE v_posts INT DEFAULT 0;
  DECLARE v_translations INT DEFAULT 0;
  DECLARE v_categories INT DEFAULT 0;
  DECLARE v_languages INT DEFAULT 0;
  DECLARE v_lang_id BIGINT UNSIGNED DEFAULT 0;

  SELECT COUNT(*) INTO v_posts
  FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts';

  SELECT COUNT(*) INTO v_translations
  FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'post_translations';

  SELECT COUNT(*) INTO v_categories
  FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'post_categories';

  SELECT COUNT(*) INTO v_languages
  FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'languages';

  IF v_posts = 1 AND v_translations = 1 AND v_categories = 1 AND v_languages = 1 THEN
    SELECT id INTO v_lang_id FROM languages WHERE code = 'id' LIMIT 1;
    IF v_lang_id IS NULL OR v_lang_id = 0 THEN
      SELECT id INTO v_lang_id FROM languages ORDER BY id ASC LIMIT 1;
    END IF;

    IF v_lang_id IS NOT NULL AND v_lang_id > 0 THEN
      INSERT INTO post_categories (slug, name, description)
      VALUES
        ('ai', 'AI', 'Artificial Intelligence'),
        ('iot', 'IoT', 'Internet of Things'),
        ('software', 'Software', 'Software Engineering'),
        ('hardware', 'Hardware', 'Hardware Engineering')
      ON DUPLICATE KEY UPDATE
        name = VALUES(name),
        description = VALUES(description);

      INSERT INTO posts (category_id, featured_image, status, published_at)
      SELECT pc.id,
             'https://lh3.googleusercontent.com/aida-public/AB6AXuCrXK6VDZg63pKO5HFT56bF0UpXddOze-Ef_cUXF2nBQ_BuIm39PtiLREa8Wj_QoyNE-mYOzIMl8Uwhyu1SuoApuMf28gvNg-_VieKV9GVJE2AJo029XKhJRbEtTlNjNsOtZ7KWOwHWYFyPoUCkfIPP6c3WqEWyjq0E2xgDAbUsBGxKoEy3KGldE_IGeOQq_M8oLN52p2Lgkx11_CUGRadZWf5FRJmPGCpB5xWEObBLGLYrI81UgJngvDjaeF_N0mqd3mgF2fTsfQ',
             'published',
             '2023-10-24 10:00:00'
      FROM post_categories pc
      WHERE pc.slug = 'ai'
      LIMIT 1;

      INSERT INTO post_translations (post_id, language_id, slug, title, excerpt, content, seo_title, seo_description)
      SELECT p.id, v_lang_id, 'implementasi-ai-monitoring-greenhouse',
             'Implementasi AI dalam Sistem Monitoring Greenhouse',
             'Bagaimana teknologi kecerdasan buatan merevolusi cara petani memantau dan mengoptimalkan lingkungan tumbuh secara real-time.',
             '<p>Teknologi Greenhouse modern membutuhkan monitoring yang presisi dan adaptif. Dengan AI, sistem tidak hanya membaca data tetapi juga memberi rekomendasi tindakan otomatis.</p><h2>Mengapa AI Penting?</h2><p>AI mampu menganalisis pola suhu, kelembaban, cahaya, dan histori anomali untuk mencegah kegagalan panen lebih dini.</p><h2>Hasil Implementasi</h2><p>Integrasi AI + IoT meningkatkan efisiensi operasional dan membantu tim lapangan mengambil keputusan lebih cepat.</p>',
             'Implementasi AI dalam Sistem Monitoring Greenhouse',
             'Pelajari implementasi AI pada greenhouse untuk monitoring yang lebih efisien.'
      FROM posts p
      JOIN post_categories pc ON pc.id = p.category_id
      WHERE pc.slug = 'ai'
        AND p.published_at = '2023-10-24 10:00:00'
        AND NOT EXISTS (
          SELECT 1 FROM post_translations pt
          WHERE pt.post_id = p.id AND pt.language_id = v_lang_id AND pt.slug = 'implementasi-ai-monitoring-greenhouse'
        )
      LIMIT 1;

      INSERT INTO posts (category_id, featured_image, status, published_at)
      SELECT pc.id, 'https://lh3.googleusercontent.com/aida-public/AB6AXuDZ69rq5f_67UGOfdC-Ox9nJBtFiF8sLqTb7rjoDrB1d9gSeYPwlyYY0JN1SoQJxIavK6poe-6YoRIeL5bHT9aVLFOQ1ET0c6Jsp30st9MxQSICwQC6Cijv9Ov6jGkPfFmUC605e0KYPkaaAFGqxOAlJ3CdYiiOhGKigs3-hODAAcnAE_ureQA_fMhOxtKGSrQUqt8q0fbSrJeCu2C3Jqinekf5djTCYv-sKaIFfPqV6sKaQvWzRqbl4rFMtD9jiH4YcMqbH8jfQg', 'published', '2023-10-12 10:00:00'
      FROM post_categories pc WHERE pc.slug = 'iot' LIMIT 1;
      INSERT INTO post_translations (post_id, language_id, slug, title, excerpt, content, seo_title, seo_description)
      SELECT p.id, v_lang_id, 'integrasi-sensor-iot-irigasi',
             'Integrasi Sensor IoT untuk Efisiensi Irigasi Otomatis',
             'Pemanfaatan sensor kelembaban tanah dan otomasi katup untuk menghemat penggunaan air hingga 40%.',
             '<p>Artikel ini membahas strategi IoT untuk irigasi otomatis berbasis data sensor dan aktuator.</p>',
             'Integrasi Sensor IoT untuk Efisiensi Irigasi Otomatis',
             'Strategi integrasi sensor IoT untuk sistem irigasi cerdas.'
      FROM posts p JOIN post_categories pc ON pc.id = p.category_id
      WHERE pc.slug = 'iot' AND p.published_at = '2023-10-12 10:00:00'
        AND NOT EXISTS (SELECT 1 FROM post_translations pt WHERE pt.post_id = p.id AND pt.language_id = v_lang_id AND pt.slug = 'integrasi-sensor-iot-irigasi')
      LIMIT 1;

      INSERT INTO posts (category_id, featured_image, status, published_at)
      SELECT pc.id, 'https://lh3.googleusercontent.com/aida-public/AB6AXuBo8jnP5zm9f_2h6dQIcCDQ0RVLZG7mw2xcqdkQCUuU7io9tuu0vGXwsMB-X9nt_FqNYULP5C_wj9maVDd2p8s9B8xcc63FqjG6syw3BtddhJCEfXWLgWLyJXf6LHf9iRqyPVd03uEuRkWZ--5z6rPnnY9E8cU63_wJ7UVslydEBR2pty5AqRLIczIVBy8e8uPTBjGlkJbKg231Bbdw4FjFLJ3p-8RnVu9rO8cn4ZGUgdJkl_BnHudigT9ex9a7N7klJ1z4njKN_g', 'published', '2023-10-08 10:00:00'
      FROM post_categories pc WHERE pc.slug = 'software' LIMIT 1;
      INSERT INTO post_translations (post_id, language_id, slug, title, excerpt, content, seo_title, seo_description)
      SELECT p.id, v_lang_id, 'optimasi-dashboard-monitoring-realtime',
             'Optimasi Dashboard Monitoring Real-time Berbasis Web',
             'Membangun sistem visualisasi data yang ringan dan responsif untuk monitoring ribuan node sensor.',
             '<p>Panduan optimasi UI/UX dan performa dashboard monitoring berbasis web untuk data real-time.</p>',
             'Optimasi Dashboard Monitoring Real-time Berbasis Web',
             'Tips optimasi dashboard monitoring real-time skala besar.'
      FROM posts p JOIN post_categories pc ON pc.id = p.category_id
      WHERE pc.slug = 'software' AND p.published_at = '2023-10-08 10:00:00'
        AND NOT EXISTS (SELECT 1 FROM post_translations pt WHERE pt.post_id = p.id AND pt.language_id = v_lang_id AND pt.slug = 'optimasi-dashboard-monitoring-realtime')
      LIMIT 1;

      INSERT INTO posts (category_id, featured_image, status, published_at)
      SELECT pc.id, 'https://lh3.googleusercontent.com/aida-public/AB6AXuDOtUoDVd-Jie3O1R6M2xRYu7ZL7mB5fK5tzjn-RamiAIWY8Ye58a3ZC0QY1AtK8YvWd3FThVovfk6a0T9AnT4_MTvtFA3IXgOKjPCDpx_lEeGETcJ1Y1mu0AP_C8ebc0nytT8w5xOnZeZZ2weoNGqrU_8o4lBMY3oW0UT8ffC5y-cqrOFb8KYGhdTq3z8w6LvvSp50g6YtFhl7c1Udo7gzSI4KJ2rbNd7n65JAW1RnbCPEaQy7DQ5o334clxR-1IXNBRBUaKB7Gg', 'published', '2023-10-05 10:00:00'
      FROM post_categories pc WHERE pc.slug = 'hardware' LIMIT 1;
      INSERT INTO post_translations (post_id, language_id, slug, title, excerpt, content, seo_title, seo_description)
      SELECT p.id, v_lang_id, 'tantangan-desain-pcb-edge-computing',
             'Tantangan Desain PCB untuk Perangkat Edge Computing',
             'Tips dan trik dalam merancang board elektronik yang tahan banting di lingkungan industri ekstrem.',
             '<p>Praktik terbaik desain PCB untuk thermal management, EMI, dan reliabilitas edge computing.</p>',
             'Tantangan Desain PCB untuk Perangkat Edge Computing',
             'Tips desain PCB untuk perangkat edge computing industri.'
      FROM posts p JOIN post_categories pc ON pc.id = p.category_id
      WHERE pc.slug = 'hardware' AND p.published_at = '2023-10-05 10:00:00'
        AND NOT EXISTS (SELECT 1 FROM post_translations pt WHERE pt.post_id = p.id AND pt.language_id = v_lang_id AND pt.slug = 'tantangan-desain-pcb-edge-computing')
      LIMIT 1;

      INSERT INTO posts (category_id, featured_image, status, published_at)
      SELECT pc.id, 'https://lh3.googleusercontent.com/aida-public/AB6AXuCrX1v7atYH-vMGAY4Zp7qMI7PAURWPFyefyL5CZip9MpprRbGUdoXme18W2sQ16mq09-26C2339-7zr5V4-kxAoDJSikFVlWy2kOz8psuXX-OpiBsVsGiQInQT-T8wUlouMdantiU78zEcJKuR-5cCKsW0Omp7hPkBYUpG4z_atfD_ET03Tb0ApF8bwQVCvNTNv4g71-0NJHk1jK0SfQTXVySJvRo0SDpM7Wwdyyq0ijouJIEsjAnfMhSDeN55XtyukINU8Aosvw', 'published', '2023-09-28 10:00:00'
      FROM post_categories pc WHERE pc.slug = 'ai' LIMIT 1;
      INSERT INTO post_translations (post_id, language_id, slug, title, excerpt, content, seo_title, seo_description)
      SELECT p.id, v_lang_id, 'prediksi-hama-machine-learning',
             'Prediksi Hama Menggunakan Machine Learning',
             'Menganalisis pola cuaca dan data historis untuk memprediksi serangan hama lebih dini.',
             '<p>Model prediktif memanfaatkan data cuaca, kelembaban, dan histori serangan untuk memberi peringatan dini.</p>',
             'Prediksi Hama Menggunakan Machine Learning',
             'Prediksi hama berbasis machine learning untuk pertanian presisi.'
      FROM posts p JOIN post_categories pc ON pc.id = p.category_id
      WHERE pc.slug = 'ai' AND p.published_at = '2023-09-28 10:00:00'
        AND NOT EXISTS (SELECT 1 FROM post_translations pt WHERE pt.post_id = p.id AND pt.language_id = v_lang_id AND pt.slug = 'prediksi-hama-machine-learning')
      LIMIT 1;

      INSERT INTO posts (category_id, featured_image, status, published_at)
      SELECT pc.id, 'https://lh3.googleusercontent.com/aida-public/AB6AXuBcfdGs3SdvUKdCNl9XHWNP99_w05fuWh7rUK_KvqgTtj16nL5XJWw_Jg3lJWLOlBumw12ky5qrraB9uVc0vkCjFhIrPSRZhoC7PZ0KK709w733A6iBtPErcJKE2ViIiGkf3ecSnIT4HrKTl6uiAxwP0MTeLjodDelLU3dE6iO9hmAP9DFiXShOa1H8tFYTfBOHv53w79xoHp28FanVl-5x7JCj1bS_dOYejTOS8HLfzMFDhHl7xgz2iR5koeduPyJ5lQUYPLJEvA', 'published', '2023-09-20 10:00:00'
      FROM post_categories pc WHERE pc.slug = 'hardware' LIMIT 1;
      INSERT INTO post_translations (post_id, language_id, slug, title, excerpt, content, seo_title, seo_description)
      SELECT p.id, v_lang_id, 'peran-mikrokontroler-aiot',
             'Peran Mikrokontroler Generasi Terbaru dalam AIoT',
             'Eksplorasi chipset terbaru yang mendukung akselerasi neural network secara native.',
             '<p>Chipset generasi baru memungkinkan inferensi AI langsung di perangkat dengan konsumsi daya rendah.</p>',
             'Peran Mikrokontroler Generasi Terbaru dalam AIoT',
             'Peran mikrokontroler terbaru dalam solusi AIoT modern.'
      FROM posts p JOIN post_categories pc ON pc.id = p.category_id
      WHERE pc.slug = 'hardware' AND p.published_at = '2023-09-20 10:00:00'
        AND NOT EXISTS (SELECT 1 FROM post_translations pt WHERE pt.post_id = p.id AND pt.language_id = v_lang_id AND pt.slug = 'peran-mikrokontroler-aiot')
      LIMIT 1;

      INSERT INTO posts (category_id, featured_image, status, published_at)
      SELECT pc.id, 'https://lh3.googleusercontent.com/aida-public/AB6AXuB1g0WA2Ol4T8ApAjxXSfakCJ8FcMKma0vPHaywBRjtb4ZBIjc62GtbeOg8FxjjvFeOAsrqWEiWX4ICvbhs67rNpr0l3imx9JgAsW1gppFiA4sL6_1_7CpbSX3g_vWJP59XaDCiEBniy0m8GFp7U6y9Qv3KyCBNJ_FcBaA9JyPRcSqOcTUVCCZFatwSfGjpfaAIxTX0uudokCDFVHsl3wdUoBctG5JwSi9Qy1tAtSKzQ-KIpvp4mqqy2Q0OrdvHlr_VinNZR6GM1A', 'published', '2023-09-15 10:00:00'
      FROM post_categories pc WHERE pc.slug = 'software' LIMIT 1;
      INSERT INTO post_translations (post_id, language_id, slug, title, excerpt, content, seo_title, seo_description)
      SELECT p.id, v_lang_id, 'sistem-manajemen-energi-smart-factory',
             'Sistem Manajemen Energi untuk Smart Factory',
             'Implementasi algoritma cerdas untuk menyeimbangkan beban listrik dan energi terbarukan di pabrik.',
             '<p>Arsitektur sistem manajemen energi untuk smart factory fokus pada balancing beban dan optimasi biaya.</p>',
             'Sistem Manajemen Energi untuk Smart Factory',
             'Implementasi sistem manajemen energi cerdas untuk smart factory.'
      FROM posts p JOIN post_categories pc ON pc.id = p.category_id
      WHERE pc.slug = 'software' AND p.published_at = '2023-09-15 10:00:00'
        AND NOT EXISTS (SELECT 1 FROM post_translations pt WHERE pt.post_id = p.id AND pt.language_id = v_lang_id AND pt.slug = 'sistem-manajemen-energi-smart-factory')
      LIMIT 1;
    END IF;
  END IF;
END $$

CALL sp_011_blog_seed() $$
DROP PROCEDURE IF EXISTS sp_011_blog_seed $$

DELIMITER ;

INSERT INTO schema_migrations (migration)
VALUES ('011_blog_posts_seed_from_static.sql')
ON DUPLICATE KEY UPDATE migration = VALUES(migration);

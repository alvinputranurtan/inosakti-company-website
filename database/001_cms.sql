CREATE TABLE IF NOT EXISTS languages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(10) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS content_entries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `key` VARCHAR(120) NOT NULL UNIQUE,
  content_type ENUM('page','section','block') NOT NULL DEFAULT 'section',
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS content_translations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entry_id BIGINT UNSIGNED NOT NULL,
  language_id BIGINT UNSIGNED NOT NULL,
  slug VARCHAR(191) NULL,
  title VARCHAR(255) NOT NULL,
  excerpt TEXT NULL,
  body MEDIUMTEXT NULL,
  seo_title VARCHAR(255) NULL,
  seo_description VARCHAR(255) NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_content_translations_entry
    FOREIGN KEY (entry_id) REFERENCES content_entries(id)
    ON DELETE CASCADE,
  CONSTRAINT fk_content_translations_language
    FOREIGN KEY (language_id) REFERENCES languages(id)
    ON DELETE CASCADE,
  UNIQUE KEY uq_entry_language (entry_id, language_id),
  UNIQUE KEY uq_language_slug (language_id, slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO languages (code, name, is_default, is_active)
VALUES
  ('id', 'Bahasa Indonesia', 1, 1),
  ('en', 'English', 0, 1)
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  is_active = VALUES(is_active);

INSERT INTO content_entries (`key`, content_type, status)
VALUES
  ('home.hero', 'section', 'published'),
  ('home.about', 'section', 'published'),
  ('blog.meta', 'block', 'published')
ON DUPLICATE KEY UPDATE
  content_type = VALUES(content_type),
  status = VALUES(status);

INSERT INTO content_translations
  (entry_id, language_id, slug, title, excerpt, body, seo_title, seo_description)
SELECT
  ce.id,
  l.id,
  CASE
    WHEN ce.`key` = 'home.hero' THEN 'beranda'
    WHEN ce.`key` = 'home.about' THEN 'tentang-kami'
    WHEN ce.`key` = 'blog.meta' THEN 'blog'
  END,
  CASE
    WHEN ce.`key` = 'home.hero' THEN 'InoSakti - Innovate Smartly'
    WHEN ce.`key` = 'home.about' THEN 'Tentang InoSakti'
    WHEN ce.`key` = 'blog.meta' THEN 'Blog & Artikel InoSakti'
  END,
  CASE
    WHEN ce.`key` = 'home.hero' THEN 'Applied Engineering & Technology Solutions'
    WHEN ce.`key` = 'home.about' THEN 'Profil singkat perusahaan'
    WHEN ce.`key` = 'blog.meta' THEN 'Insight AI, IoT, software, hardware'
  END,
  CASE
    WHEN ce.`key` = 'home.hero' THEN 'Applied Engineering & Technology Solutions delivering integrated smart systems, AI, IoT, and R&D.'
    WHEN ce.`key` = 'home.about' THEN 'InoSakti menghadirkan layanan engineering, pengembangan sistem, riset, dan edukasi teknologi.'
    WHEN ce.`key` = 'blog.meta' THEN 'Kumpulan artikel dan insight teknologi terbaru dari tim InoSakti.'
  END,
  CASE
    WHEN ce.`key` = 'home.hero' THEN 'InoSakti | Innovate Smartly'
    WHEN ce.`key` = 'home.about' THEN 'Tentang InoSakti'
    WHEN ce.`key` = 'blog.meta' THEN 'InoSakti Blog'
  END,
  CASE
    WHEN ce.`key` = 'home.hero' THEN 'InoSakti menyediakan solusi engineering dan teknologi terapan.'
    WHEN ce.`key` = 'home.about' THEN 'Kenali visi, misi, dan layanan InoSakti.'
    WHEN ce.`key` = 'blog.meta' THEN 'Artikel seputar AI, IoT, software, dan hardware engineering.'
  END
FROM content_entries ce
JOIN languages l ON l.code = 'id'
WHERE ce.`key` IN ('home.hero', 'home.about', 'blog.meta')
ON DUPLICATE KEY UPDATE
  slug = VALUES(slug),
  title = VALUES(title),
  excerpt = VALUES(excerpt),
  body = VALUES(body),
  seo_title = VALUES(seo_title),
  seo_description = VALUES(seo_description);

INSERT INTO content_translations
  (entry_id, language_id, slug, title, excerpt, body, seo_title, seo_description)
SELECT
  ce.id,
  l.id,
  CASE
    WHEN ce.`key` = 'home.hero' THEN 'home'
    WHEN ce.`key` = 'home.about' THEN 'about-us'
    WHEN ce.`key` = 'blog.meta' THEN 'blog'
  END,
  CASE
    WHEN ce.`key` = 'home.hero' THEN 'InoSakti - Innovate Smartly'
    WHEN ce.`key` = 'home.about' THEN 'About InoSakti'
    WHEN ce.`key` = 'blog.meta' THEN 'InoSakti Blog & Articles'
  END,
  CASE
    WHEN ce.`key` = 'home.hero' THEN 'Applied Engineering & Technology Solutions'
    WHEN ce.`key` = 'home.about' THEN 'Company overview'
    WHEN ce.`key` = 'blog.meta' THEN 'AI, IoT, software, hardware insights'
  END,
  CASE
    WHEN ce.`key` = 'home.hero' THEN 'Applied Engineering & Technology Solutions delivering integrated smart systems, AI, IoT, and R&D.'
    WHEN ce.`key` = 'home.about' THEN 'InoSakti provides engineering services, system development, research, and technology education.'
    WHEN ce.`key` = 'blog.meta' THEN 'A collection of technology insights and articles from InoSakti team.'
  END,
  CASE
    WHEN ce.`key` = 'home.hero' THEN 'InoSakti | Innovate Smartly'
    WHEN ce.`key` = 'home.about' THEN 'About InoSakti'
    WHEN ce.`key` = 'blog.meta' THEN 'InoSakti Blog'
  END,
  CASE
    WHEN ce.`key` = 'home.hero' THEN 'InoSakti provides applied engineering and technology solutions.'
    WHEN ce.`key` = 'home.about' THEN 'Learn about InoSakti vision, mission, and services.'
    WHEN ce.`key` = 'blog.meta' THEN 'Articles about AI, IoT, software, and hardware engineering.'
  END
FROM content_entries ce
JOIN languages l ON l.code = 'en'
WHERE ce.`key` IN ('home.hero', 'home.about', 'blog.meta')
ON DUPLICATE KEY UPDATE
  slug = VALUES(slug),
  title = VALUES(title),
  excerpt = VALUES(excerpt),
  body = VALUES(body),
  seo_title = VALUES(seo_title),
  seo_description = VALUES(seo_description);

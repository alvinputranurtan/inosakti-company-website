-- 013_blog_sync_image_links.sql
-- Normalize blog featured image links to the static reference URLs.

CREATE TABLE IF NOT EXISTS schema_migrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  migration VARCHAR(120) NOT NULL UNIQUE,
  executed_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE posts p
JOIN post_translations pt ON pt.post_id = p.id
SET p.featured_image = 'https://lh3.googleusercontent.com/aida-public/AB6AXuCrXK6VDZg63pKO5HFT56bF0UpXddOze-Ef_cUXF2nBQ_BuIm39PtiLREa8Wj_QoyNE-mYOzIMl8Uwhyu1SuoApuMf28gvNg-_VieKV9GVJE2AJo029XKhJRbEtTlNjNsOtZ7KWOwHWYFyPoUCkfIPP6c3WqEWyjq0E2xgDAbUsBGxKoEy3KGldE_IGeOQq_M8oLN52p2Lgkx11_CUGRadZWf5FRJmPGCpB5xWEObBLGLYrI81UgJngvDjaeF_N0mqd3mgF2fTsfQ'
WHERE pt.slug = 'implementasi-ai-monitoring-greenhouse';

UPDATE posts p
JOIN post_translations pt ON pt.post_id = p.id
SET p.featured_image = 'https://lh3.googleusercontent.com/aida-public/AB6AXuDZ69rq5f_67UGOfdC-Ox9nJBtFiF8sLqTb7rjoDrB1d9gSeYPwlyYY0JN1SoQJxIavK6poe-6YoRIeL5bHT9aVLFOQ1ET0c6Jsp30st9MxQSICwQC6Cijv9Ov6jGkPfFmUC605e0KYPkaaAFGqxOAlJ3CdYiiOhGKigs3-hODAAcnAE_ureQA_fMhOxtKGSrQUqt8q0fbSrJeCu2C3Jqinekf5djTCYv-sKaIFfPqV6sKaQvWzRqbl4rFMtD9jiH4YcMqbH8jfQg'
WHERE pt.slug = 'integrasi-sensor-iot-irigasi';

UPDATE posts p
JOIN post_translations pt ON pt.post_id = p.id
SET p.featured_image = 'https://lh3.googleusercontent.com/aida-public/AB6AXuBo8jnP5zm9f_2h6dQIcCDQ0RVLZG7mw2xcqdkQCUuU7io9tuu0vGXwsMB-X9nt_FqNYULP5C_wj9maVDd2p8s9B8xcc63FqjG6syw3BtddhJCEfXWLgWLyJXf6LHf9iRqyPVd03uEuRkWZ--5z6rPnnY9E8cU63_wJ7UVslydEBR2pty5AqRLIczIVBy8e8uPTBjGlkJbKg231Bbdw4FjFLJ3p-8RnVu9rO8cn4ZGUgdJkl_BnHudigT9ex9a7N7klJ1z4njKN_g'
WHERE pt.slug = 'optimasi-dashboard-monitoring-realtime';

UPDATE posts p
JOIN post_translations pt ON pt.post_id = p.id
SET p.featured_image = 'https://lh3.googleusercontent.com/aida-public/AB6AXuDOtUoDVd-Jie3O1R6M2xRYu7ZL7mB5fK5tzjn-RamiAIWY8Ye58a3ZC0QY1AtK8YvWd3FThVovfk6a0T9AnT4_MTvtFA3IXgOKjPCDpx_lEeGETcJ1Y1mu0AP_C8ebc0nytT8w5xOnZeZZ2weoNGqrU_8o4lBMY3oW0UT8ffC5y-cqrOFb8KYGhdTq3z8w6LvvSp50g6YtFhl7c1Udo7gzSI4KJ2rbNd7n65JAW1RnbCPEaQy7DQ5o334clxR-1IXNBRBUaKB7Gg'
WHERE pt.slug = 'tantangan-desain-pcb-edge-computing';

UPDATE posts p
JOIN post_translations pt ON pt.post_id = p.id
SET p.featured_image = 'https://lh3.googleusercontent.com/aida-public/AB6AXuCrX1v7atYH-vMGAY4Zp7qMI7PAURWPFyefyL5CZip9MpprRbGUdoXme18W2sQ16mq09-26C2339-7zr5V4-kxAoDJSikFVlWy2kOz8psuXX-OpiBsVsGiQInQT-T8wUlouMdantiU78zEcJKuR-5cCKsW0Omp7hPkBYUpG4z_atfD_ET03Tb0ApF8bwQVCvNTNv4g71-0NJHk1jK0SfQTXVySJvRo0SDpM7Wwdyyq0ijouJIEsjAnfMhSDeN55XtyukINU8Aosvw'
WHERE pt.slug = 'prediksi-hama-machine-learning';

UPDATE posts p
JOIN post_translations pt ON pt.post_id = p.id
SET p.featured_image = 'https://lh3.googleusercontent.com/aida-public/AB6AXuBcfdGs3SdvUKdCNl9XHWNP99_w05fuWh7rUK_KvqgTtj16nL5XJWw_Jg3lJWLOlBumw12ky5qrraB9uVc0vkCjFhIrPSRZhoC7PZ0KK709w733A6iBtPErcJKE2ViIiGkf3ecSnIT4HrKTl6uiAxwP0MTeLjodDelLU3dE6iO9hmAP9DFiXShOa1H8tFYTfBOHv53w79xoHp28FanVl-5x7JCj1bS_dOYejTOS8HLfzMFDhHl7xgz2iR5koeduPyJ5lQUYPLJEvA'
WHERE pt.slug = 'peran-mikrokontroler-aiot';

UPDATE posts p
JOIN post_translations pt ON pt.post_id = p.id
SET p.featured_image = 'https://lh3.googleusercontent.com/aida-public/AB6AXuB1g0WA2Ol4T8ApAjxXSfakCJ8FcMKma0vPHaywBRjtb4ZBIjc62GtbeOg8FxjjvFeOAsrqWEiWX4ICvbhs67rNpr0l3imx9JgAsW1gppFiA4sL6_1_7CpbSX3g_vWJP59XaDCiEBniy0m8GFp7U6y9Qv3KyCBNJ_FcBaA9JyPRcSqOcTUVCCZFatwSfGjpfaAIxTX0uudokCDFVHsl3wdUoBctG5JwSi9Qy1tAtSKzQ-KIpvp4mqqy2Q0OrdvHlr_VinNZR6GM1A'
WHERE pt.slug = 'sistem-manajemen-energi-smart-factory';

INSERT INTO schema_migrations (migration)
VALUES ('013_blog_sync_image_links.sql')
ON DUPLICATE KEY UPDATE migration = VALUES(migration);

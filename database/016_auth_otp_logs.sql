-- 016_auth_otp_logs.sql
-- Add detailed OTP flow logs for troubleshooting delivery and verification.

CREATE TABLE IF NOT EXISTS schema_migrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  migration VARCHAR(120) NOT NULL UNIQUE,
  executed_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_otp_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id BIGINT UNSIGNED NULL,
  email VARCHAR(191) NOT NULL,
  purpose VARCHAR(50) NOT NULL,
  event VARCHAR(50) NOT NULL,
  status VARCHAR(50) NOT NULL,
  message VARCHAR(255) NOT NULL,
  ip_address VARCHAR(64) NULL,
  user_agent VARCHAR(255) NULL,
  meta_json JSON NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_auth_otp_logs_request (request_id),
  INDEX idx_auth_otp_logs_email_purpose (email, purpose),
  INDEX idx_auth_otp_logs_event_status (event, status),
  INDEX idx_auth_otp_logs_created (created_at),
  CONSTRAINT fk_auth_otp_logs_request
    FOREIGN KEY (request_id) REFERENCES auth_otp_codes(id)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations (migration)
VALUES ('016_auth_otp_logs.sql')
ON DUPLICATE KEY UPDATE
  migration = VALUES(migration);

-- Static QRIS: each order has a unique 3-digit suffix and customer proof.
CREATE TABLE IF NOT EXISTS qris_payment_proofs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_id BIGINT UNSIGNED NOT NULL UNIQUE,
  unique_code SMALLINT UNSIGNED NOT NULL,
  nominal_due DECIMAL(12,2) NOT NULL,
  access_token CHAR(64) NOT NULL UNIQUE,
  sender_bank VARCHAR(120) NULL,
  sender_name VARCHAR(150) NULL,
  proof_path VARCHAR(255) NULL,
  review_status ENUM('awaiting_upload','submitted','approved','rejected') NOT NULL DEFAULT 'awaiting_upload',
  review_note VARCHAR(500) NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_qris_proofs_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE,
  CONSTRAINT fk_qris_proofs_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_qris_proofs_code_status (unique_code, review_status),
  INDEX idx_qris_proofs_review_status (review_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations (migration)
VALUES ('026_qris_static_payment_proofs.sql')
ON DUPLICATE KEY UPDATE migration = VALUES(migration);

-- Durable guest carts and a strict 30-minute QRIS payment window.
CREATE TABLE IF NOT EXISTS guest_carts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  cart_token CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_guest_carts_token (cart_token),
  KEY idx_guest_carts_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS guest_cart_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  cart_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  qty TINYINT UNSIGNED NOT NULL DEFAULT 1,
  is_selected TINYINT(1) NOT NULL DEFAULT 1,
  note VARCHAR(500) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_guest_cart_product (cart_id, product_id),
  KEY idx_guest_cart_items_product (product_id),
  CONSTRAINT fk_guest_cart_items_cart FOREIGN KEY (cart_id) REFERENCES guest_carts(id) ON DELETE CASCADE,
  CONSTRAINT fk_guest_cart_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS payment_expires_at DATETIME NULL AFTER stock_reserved_at,
  ADD INDEX IF NOT EXISTS idx_orders_payment_expiry (status, payment_expires_at);

ALTER TABLE qris_payment_proofs
  MODIFY review_status ENUM('awaiting_upload','submitted','approved','rejected','cancelled','expired') NOT NULL DEFAULT 'awaiting_upload';

UPDATE orders o
JOIN payments p ON p.order_id=o.id AND p.payment_method='qris' AND p.payment_status='pending'
JOIN qris_payment_proofs q ON q.payment_id=p.id AND q.review_status='awaiting_upload'
SET o.payment_expires_at=DATE_ADD(o.placed_at, INTERVAL 30 MINUTE)
WHERE o.status='pending' AND o.payment_expires_at IS NULL;

INSERT INTO schema_migrations (migration) VALUES ('030_persistent_cart_payment_expiry.sql')
ON DUPLICATE KEY UPDATE migration=VALUES(migration);

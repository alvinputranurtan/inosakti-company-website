-- Guest cart checkout idempotency and guarded stock restoration.
ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS checkout_token CHAR(64) NULL AFTER order_number,
  ADD UNIQUE INDEX IF NOT EXISTS uq_orders_checkout_token (checkout_token),
  ADD COLUMN IF NOT EXISTS stock_released_at DATETIME NULL AFTER placed_at;

ALTER TABLE customer_addresses
  ADD COLUMN IF NOT EXISTS order_id BIGINT UNSIGNED NULL AFTER customer_id,
  ADD UNIQUE INDEX IF NOT EXISTS uq_customer_addresses_order (order_id);

INSERT INTO schema_migrations (migration) VALUES ('028_guest_cart_checkout.sql')
ON DUPLICATE KEY UPDATE migration=VALUES(migration);

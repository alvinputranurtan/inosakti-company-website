-- Only orders that explicitly reserved stock may restore it on cancellation.
ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS stock_reserved_at DATETIME NULL AFTER placed_at;

-- Checkout-token orders were created by the transactional cart checkout flow.
UPDATE orders
SET stock_reserved_at = placed_at
WHERE checkout_token IS NOT NULL
  AND stock_reserved_at IS NULL
  AND stock_released_at IS NULL;

INSERT INTO schema_migrations (migration) VALUES ('029_order_stock_reservation_guard.sql')
ON DUPLICATE KEY UPDATE migration=VALUES(migration);

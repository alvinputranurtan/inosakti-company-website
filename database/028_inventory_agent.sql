CREATE TABLE inventory_agent_actions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  idempotency_key CHAR(36) NOT NULL UNIQUE,
  status ENUM('pending','applied','failed','rejected') NOT NULL DEFAULT 'pending',
  operation VARCHAR(32) NOT NULL,
  telegram_owner_id VARCHAR(32) NOT NULL,
  original_message TEXT NULL,
  request_payload JSON NOT NULL,
  proposed_payload JSON NOT NULL,
  result_payload JSON NULL,
  approved_at DATETIME NULL,
  applied_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_inventory_agent_actions_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE inventory_stock_mutations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  action_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  mutation_type ENUM('set','add','create') NOT NULL,
  quantity INT NOT NULL,
  stock_before INT NULL,
  stock_after INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (action_id) REFERENCES inventory_agent_actions(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE inventory_enrichment_sources (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  action_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NULL,
  source_type ENUM('price','image','description') NOT NULL,
  source_url TEXT NOT NULL,
  facts JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (action_id) REFERENCES inventory_agent_actions(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations (migration)
VALUES ('028_inventory_agent.sql')
ON DUPLICATE KEY UPDATE migration = VALUES(migration);

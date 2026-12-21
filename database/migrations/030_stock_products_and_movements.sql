CREATE TABLE IF NOT EXISTS stock_catalog_references (
    reference VARCHAR(50) NOT NULL PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_products (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    vendeur_id INT NOT NULL,
    reference VARCHAR(50) NOT NULL,
    name VARCHAR(120) NOT NULL,
    category VARCHAR(120) NOT NULL,
    description VARCHAR(255) NOT NULL DEFAULT '',
    photo VARCHAR(255) NOT NULL DEFAULT 'Stock.png',
    has_variants TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_stock_product_reference (reference),
    KEY idx_stock_product_owner (vendeur_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The existing replenishment rows carry the units in a pickup. The original stock row
-- stays available to the parcel workflow for the units which are already at the hub.
ALTER TABLE stock
    ADD COLUMN IF NOT EXISTS product_id INT DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS quantites_vendeur INT NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS quantites_demandees INT DEFAULT NULL,
    ADD INDEX IF NOT EXISTS idx_stock_catalog_owner (vendeur_id, product_id, parent_stock_id);

CREATE TABLE IF NOT EXISTS stock_movements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    stock_id INT NOT NULL,
    vendeur_id INT NOT NULL,
    action VARCHAR(30) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    from_bucket VARCHAR(16) DEFAULT NULL,
    to_bucket VARCHAR(16) DEFAULT NULL,
    pickup_ref VARCHAR(255) DEFAULT NULL,
    actor_role VARCHAR(12) NOT NULL,
    actor_id INT DEFAULT NULL,
    occurred_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    KEY idx_stock_movement_owner (vendeur_id, stock_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER //
CREATE OR REPLACE TRIGGER stock_audit_hub_consumption AFTER UPDATE ON stock FOR EACH ROW
BEGIN
    IF OLD.quantites_disponibles > NEW.quantites_disponibles THEN
        INSERT INTO stock_movements (stock_id, vendeur_id, action, quantity, from_bucket, to_bucket, actor_role, actor_id)
        VALUES (NEW.id, NEW.vendeur_id, 'used', OLD.quantites_disponibles - NEW.quantites_disponibles, 'hub', 'parcel',
            IF(@vendor_view_admin_id IS NULL, COALESCE(@parcel_role, 'system'), 'admin'),
            COALESCE(@vendor_view_admin_id, @parcel_actor_id));
    END IF;
END//
DELIMITER ;

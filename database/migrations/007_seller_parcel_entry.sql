-- Preserve persisted parcel pricing and link each stock line to its inventory.
ALTER TABLE expeditions
    ADD COLUMN IF NOT EXISTS seller_request_key CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD COLUMN IF NOT EXISTS tarif_confirme_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS delai_min_confirme SMALLINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS delai_max_confirme SMALLINT UNSIGNED NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_expeditions_seller_request (vendeur_id, seller_request_key);

CREATE TABLE IF NOT EXISTS expedition_stock_items (
    expedition_id INT NOT NULL,
    stock_item_id INT NOT NULL,
    stock_reference VARCHAR(255) NOT NULL,
    title VARCHAR(255) NOT NULL,
    photo VARCHAR(255) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    PRIMARY KEY (expedition_id, stock_item_id),
    CONSTRAINT fk_expedition_stock_parcel FOREIGN KEY (expedition_id) REFERENCES expeditions(id) ON DELETE RESTRICT,
    CONSTRAINT fk_expedition_stock_item FOREIGN KEY (stock_item_id) REFERENCES stock(id) ON DELETE RESTRICT,
    CONSTRAINT chk_expedition_stock_quantity CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE stock ADD INDEX IF NOT EXISTS idx_stock_pickup (ramassage_id, vendeur_id, id);

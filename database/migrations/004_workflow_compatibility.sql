-- Seller payout IDs are separate from the courier documents used by legacy handlers.
ALTER TABLE payment MODIFY colis_list MEDIUMTEXT NULL;
ALTER TABLE expeditions
    ADD COLUMN IF NOT EXISTS seller_payment_id INT NULL,
    ADD INDEX IF NOT EXISTS idx_expeditions_seller_payment (seller_payment_id, vendeur_id, id),
    ADD CONSTRAINT fk_expeditions_seller_payment
        FOREIGN KEY IF NOT EXISTS (seller_payment_id) REFERENCES payment (id);

-- Courier password recovery already writes these fields.
ALTER TABLE livreurs
    ADD COLUMN IF NOT EXISTS reset_code VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS reset_requested_at DATETIME NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_livreur_reset_code (reset_code);

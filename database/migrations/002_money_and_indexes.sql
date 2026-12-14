-- Decimal MAD amounts for settlement, plus lookup and list indexes tied to deployed queries.
ALTER TABLE colis
    MODIFY prix DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    MODIFY tarif DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    MODIFY frais_refuse DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ADD UNIQUE INDEX IF NOT EXISTS uq_colis_reference (colis_id);

ALTER TABLE payment
    MODIFY prix_total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    MODIFY frait_total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    MODIFY revenu_total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    ADD UNIQUE INDEX IF NOT EXISTS uq_payment_reference (reference),
    ADD INDEX IF NOT EXISTS idx_payment_seller_date (vendeur_id, date_creation, id);

ALTER TABLE expeditions
    MODIFY frais_retour DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ADD INDEX IF NOT EXISTS idx_expeditions_seller_list (vendeur_id, payment_demanded, last_operation_date, id),
    ADD INDEX IF NOT EXISTS idx_expeditions_seller_status (vendeur_id, statut, payment_demanded, last_operation_date, id),
    ADD INDEX IF NOT EXISTS idx_expeditions_seller_created (vendeur_id, creation_date, statut),
    ADD INDEX IF NOT EXISTS idx_expeditions_seller_payout (vendeur_id, statut_paiement, statut, payment_demanded, id),
    ADD INDEX IF NOT EXISTS idx_expeditions_courier_status (livreur_id, statut, last_operation_date, id),
    ADD INDEX IF NOT EXISTS idx_expeditions_distribution (bon_distribution_id, statut, id),
    ADD INDEX IF NOT EXISTS idx_expeditions_return (bon_retour_livreur_id, statut, id),
    ADD INDEX IF NOT EXISTS idx_expeditions_pickup (bon_ramassage_ref, vendeur_id, id),
    ADD INDEX IF NOT EXISTS idx_expeditions_import (multi_colis_id, vendeur_id, id);

ALTER TABLE multi_colis
    ADD UNIQUE INDEX IF NOT EXISTS uq_multi_colis_reference (uniq_id),
    ADD INDEX IF NOT EXISTS idx_multi_colis_seller (vendeur_id, id);

ALTER TABLE ramassage
    ADD UNIQUE INDEX IF NOT EXISTS uq_ramassage_reference (ramassage_id),
    ADD INDEX IF NOT EXISTS idx_ramassage_seller_status (vendeur_id, statu, id);

ALTER TABLE stock
    ADD UNIQUE INDEX IF NOT EXISTS uq_stock_reference (stock_id),
    ADD INDEX IF NOT EXISTS idx_stock_seller_status (vendeur_id, statu, id);

ALTER TABLE villes
    ADD INDEX IF NOT EXISTS idx_villes_active_name (statu, name),
    ADD INDEX IF NOT EXISTS idx_villes_zone (zones_id, id),
    ADD INDEX IF NOT EXISTS idx_villes_name (name);

ALTER TABLE tickets ADD INDEX IF NOT EXISTS idx_tickets_seller_date (vendeur_id, created_at, id);
ALTER TABLE bon_distribution ADD INDEX IF NOT EXISTS idx_distribution_courier_status (livreur_id, statu, id);
ALTER TABLE factures ADD UNIQUE INDEX IF NOT EXISTS uq_factures_reference (referance);
ALTER TABLE users ADD UNIQUE INDEX IF NOT EXISTS uq_users_email (email);

-- This legacy sequence is required for invoices. Its unused global rate fields are unconfigured.
ALTER TABLE general
    MODIFY prix_casa INT NULL DEFAULT NULL,
    MODIFY prix_region INT NULL DEFAULT NULL,
    MODIFY prix_out_ville INT NULL DEFAULT NULL,
    MODIFY prix_ramassage INT NULL DEFAULT NULL,
    MODIFY livreur_prix_casa INT NULL DEFAULT NULL,
    MODIFY livreur_prix_region INT NULL DEFAULT NULL;

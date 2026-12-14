-- Index the existing 24-hour delivered-to-invoiced transition.
ALTER TABLE expeditions
    ADD INDEX IF NOT EXISTS idx_expeditions_invoice_due (statut, statut_paiement, date_livraison);

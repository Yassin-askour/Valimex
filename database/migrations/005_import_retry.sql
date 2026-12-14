-- One submission key per seller and Excel lot. Older clients can omit it.
ALTER TABLE multi_colis
    ADD COLUMN IF NOT EXISTS import_request_key CHAR(64) NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_multi_colis_import_request (vendeur_id, import_request_key);

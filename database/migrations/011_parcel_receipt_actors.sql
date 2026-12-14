-- Courier accounts and admin accounts use different tables and can share numeric IDs.
ALTER TABLE bons_reception MODIFY created_by INT NULL,
    ADD COLUMN IF NOT EXISTS created_by_courier INT NULL,
    ADD COLUMN IF NOT EXISTS registered_by_courier INT NULL;

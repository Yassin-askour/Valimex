-- NULL inherits the original catalog state. Explicit states allow each delivery rate to be managed separately.
ALTER TABLE villes
    ADD COLUMN IF NOT EXISTS tariff_same_state ENUM('configured','missing','review') NULL,
    ADD COLUMN IF NOT EXISTS tariff_other_state ENUM('configured','missing','review') NULL;

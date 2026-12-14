-- An active delivery destination can await an operational zone assignment.
ALTER TABLE villes
    MODIFY zones_id INT NULL,
    ADD COLUMN tariff_source_key VARCHAR(190) COLLATE utf8mb4_bin NULL,
    ADD UNIQUE KEY uq_city_tariff_source (tariff_source_key);

CREATE TABLE ville_aliases (
    ville_id INT NOT NULL,
    alias VARCHAR(100) COLLATE utf8mb4_bin NOT NULL,
    PRIMARY KEY (ville_id, alias),
    CONSTRAINT fk_ville_aliases_city FOREIGN KEY (ville_id) REFERENCES villes (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

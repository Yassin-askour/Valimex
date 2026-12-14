ALTER TABLE zones
    ADD COLUMN delivery_source_id INT NULL,
    ADD UNIQUE KEY uq_zone_delivery_source (delivery_source_id);

ALTER TABLE villes
    ADD COLUMN delivery_source_key VARCHAR(190) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL,
    ADD UNIQUE KEY uq_city_delivery_source (delivery_source_key),
    ADD COLUMN tariff_state ENUM('configured','missing','review') NOT NULL DEFAULT 'configured';

CREATE TABLE delivery_zone_cities (
    zone_id INT NOT NULL,
    ville_id INT NOT NULL,
    PRIMARY KEY (zone_id, ville_id),
    KEY idx_delivery_city_zone (ville_id, zone_id),
    CONSTRAINT fk_delivery_city_zone FOREIGN KEY (zone_id) REFERENCES zones (id),
    CONSTRAINT fk_delivery_zone_city FOREIGN KEY (ville_id) REFERENCES villes (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A city has one current zone. A city can host multiple hubs.
ALTER TABLE villes ADD CONSTRAINT fk_villes_current_zone
    FOREIGN KEY (zones_id) REFERENCES zones (id) ON UPDATE RESTRICT ON DELETE RESTRICT;

ALTER TABLE hubs
    ADD INDEX idx_hubs_city_name (ville_id, nom),
    ADD INDEX idx_hubs_zone_city (zone_id, ville_id),
    ADD CONSTRAINT fk_hubs_city_zone
        FOREIGN KEY (zone_id, ville_id) REFERENCES villes (zones_id, id) ON UPDATE RESTRICT ON DELETE RESTRICT;

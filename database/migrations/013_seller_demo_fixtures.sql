-- Registry for local portfolio fixtures. Only fixture events can cascade on registry cleanup.
CREATE TABLE IF NOT EXISTS seller_demo_parcels (
    tracking_code VARCHAR(50) NOT NULL,
    vendeur_id INT NOT NULL,
    PRIMARY KEY (tracking_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE parcel_events
    ADD COLUMN IF NOT EXISTS demo_tracking_code VARCHAR(50) NULL,
    ADD CONSTRAINT fk_parcel_event_demo_tracking
        FOREIGN KEY (demo_tracking_code) REFERENCES seller_demo_parcels(tracking_code) ON DELETE CASCADE;

DELIMITER //
CREATE TRIGGER IF NOT EXISTS parcel_event_fixture_origin BEFORE INSERT ON parcel_events FOR EACH ROW
BEGIN
    SET NEW.demo_tracking_code = NULL;
    IF NEW.parcel_source = 'expeditions' AND NEW.tracking_code = @valimex_fixture_tracking THEN
        SET NEW.demo_tracking_code = NEW.tracking_code;
    END IF;
END//
DELIMITER ;

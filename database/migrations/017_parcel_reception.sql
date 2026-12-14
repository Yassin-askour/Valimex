-- Preserve existing receipts and members. Older lines have no undo snapshot.
ALTER TABLE bons_reception
    ADD COLUMN IF NOT EXISTS reception_zone_id INT NULL,
    ADD COLUMN IF NOT EXISTS reception_city_id INT NULL,
    ADD COLUMN IF NOT EXISTS creation_request CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD COLUMN IF NOT EXISTS deleted_at DATETIME(6) NULL,
    ADD COLUMN IF NOT EXISTS deleted_by INT NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_receipt_creation_request (creation_request),
    ADD INDEX IF NOT EXISTS idx_receipt_queue (deleted_at, statut, id);

ALTER TABLE bon_reception_colis
    ADD COLUMN IF NOT EXISTS open_colis_id INT NULL,
    ADD COLUMN IF NOT EXISTS previous_status VARCHAR(64) NULL,
    ADD COLUMN IF NOT EXISTS previous_status_code VARCHAR(32) NULL,
    ADD COLUMN IF NOT EXISTS previous_location JSON NULL,
    ADD COLUMN IF NOT EXISTS received_status VARCHAR(64) NULL,
    ADD COLUMN IF NOT EXISTS received_revision BIGINT UNSIGNED NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_receipt_open_parcel (open_colis_id);

ALTER TABLE expeditions
    ADD COLUMN IF NOT EXISTS receipt_revision BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS idx_expeditions_receipt_id (bon_reception_id),
    ADD INDEX IF NOT EXISTS idx_expeditions_receipt_ref (bon_reception_ref);

CREATE TABLE IF NOT EXISTS reception_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    receipt_id INT NOT NULL,
    receipt_ref VARCHAR(100) NOT NULL,
    parcel_id INT NULL,
    tracking_code VARCHAR(255) NULL,
    action VARCHAR(20) NOT NULL,
    outcome VARCHAR(24) NULL,
    actor_role VARCHAR(12) NOT NULL,
    actor_id INT NOT NULL,
    actor_name VARCHAR(255) NOT NULL,
    happened_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    previous_status VARCHAR(64) NULL,
    new_status VARCHAR(64) NULL,
    reason VARCHAR(255) NOT NULL DEFAULT '',
    request_key CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
    KEY idx_reception_timeline (receipt_id, id),
    UNIQUE KEY uq_reception_request (receipt_id, request_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER //
CREATE TRIGGER IF NOT EXISTS reception_events_no_update BEFORE UPDATE ON reception_events FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Reception history is append-only';
END//
CREATE TRIGGER IF NOT EXISTS reception_events_no_delete BEFORE DELETE ON reception_events FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Reception history is append-only';
END//

-- A receipt undo is scoped to the locked, still-open membership and its saved status.
-- It never adds reverse pickup/creation transitions to the general status catalog.
CREATE OR REPLACE TRIGGER expeditions_parcel_before_update BEFORE UPDATE ON expeditions FOR EACH ROW
BEGIN
    DECLARE receipt_undo BOOLEAN DEFAULT FALSE;
    SET NEW.receipt_revision = OLD.receipt_revision + IF(
        NOT (OLD.statut <=> NEW.statut) OR NOT (OLD.bon_reception_id <=> NEW.bon_reception_id)
        OR NOT (OLD.bon_reception_ref <=> NEW.bon_reception_ref) OR NOT (OLD.hub_id <=> NEW.hub_id)
        OR NOT (OLD.hub_name <=> NEW.hub_name) OR NOT (OLD.date_reception <=> NEW.date_reception), 1, 0
    );
    IF NOT (OLD.statut <=> NEW.statut) THEN
        SET NEW.status_code = COALESCE((SELECT status_code FROM parcel_status_aliases WHERE legacy_status = CAST(NEW.statut AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci), 'legacy');
        IF COALESCE(@parcel_http, 0) = 1 AND COALESCE(@parcel_role, '') NOT IN ('seller', 'admin', 'courier') THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel actor required';
        END IF;
        IF @parcel_role = 'seller' AND NOT (NEW.vendeur_id <=> @parcel_actor_id) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel does not belong to this seller';
        END IF;
        IF @parcel_receipt_undo_id IS NOT NULL AND @parcel_role IN ('admin', 'courier') THEN
            SET receipt_undo = EXISTS (
                SELECT 1 FROM bon_reception_colis m JOIN bons_reception b ON b.id = m.bon_reception_id
                WHERE m.id = @parcel_receipt_undo_id AND m.open_colis_id = OLD.id AND m.colis_id = OLD.id
                  AND OLD.bon_reception_id = b.id AND OLD.bon_reception_ref = b.reference
                  AND NOT (NEW.bon_reception_id <=> b.id)
                  AND b.statut = 'Nouveau' AND b.deleted_at IS NULL
                  AND OLD.status_code = 'at_hub' AND OLD.statut = m.received_status
                  AND NEW.statut = m.previous_status AND NEW.status_code = m.previous_status_code
                  AND m.received_revision = OLD.receipt_revision
                  AND (@parcel_role = 'admin' OR EXISTS (
                    SELECT 1 FROM livreurs l WHERE l.id = @parcel_actor_id AND l.hub_id = b.hub_id
                  ))
            );
        END IF;
        IF NOT receipt_undo AND @parcel_role IN ('seller', 'admin', 'courier') AND NOT EXISTS (
            SELECT 1 FROM parcel_transitions t
            WHERE t.actor_role = @parcel_role AND t.from_code = OLD.status_code AND t.to_code = NEW.status_code
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid parcel transition';
        END IF;
        IF NOT receipt_undo AND @parcel_role = 'courier' AND NOT (OLD.livreur_id <=> @parcel_actor_id)
           AND NOT EXISTS (SELECT 1 FROM ramassage r WHERE r.ramassage_id = COALESCE(NULLIF(NEW.bon_ramassage_ref, ''), OLD.bon_ramassage_ref) AND r.livreur_id = @parcel_actor_id)
           AND NOT EXISTS (SELECT 1 FROM livreurs l WHERE l.id = @parcel_actor_id AND l.hub_id IS NOT NULL
               AND (l.hub_id = NEW.hub_id OR l.hub_id = (SELECT b.hub_id FROM bons_reception b WHERE b.reference = NEW.bon_reception_ref))
               AND (NEW.status_code = 'at_hub' OR (NEW.livreur_id <=> @parcel_actor_id))) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel unavailable for this courier';
        END IF;
    ELSE
        SET NEW.status_code = OLD.status_code;
    END IF;
END//
DELIMITER ;

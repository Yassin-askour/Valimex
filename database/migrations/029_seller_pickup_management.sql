ALTER TABLE ramassage ADD COLUMN IF NOT EXISTS seller_deleted_at DATETIME(6) DEFAULT NULL;
ALTER TABLE parcel_events
    ADD COLUMN IF NOT EXISTS previous_legacy_status VARCHAR(64) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS pickup_attached TINYINT DEFAULT NULL,
    ADD INDEX IF NOT EXISTS idx_parcel_event_pickup (pickup_ref, happened_at, id);

CREATE TABLE IF NOT EXISTS seller_pickup_stock_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    stock_id INT NOT NULL,
    previous_status VARCHAR(255) NOT NULL,
    stock_status VARCHAR(255) NOT NULL,
    previous_ref VARCHAR(255) DEFAULT NULL,
    pickup_ref VARCHAR(255) DEFAULT NULL,
    INDEX idx_pickup_stock_event (stock_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER //
CREATE OR REPLACE TRIGGER seller_pickup_stock_after_update AFTER UPDATE ON stock FOR EACH ROW
BEGIN
    IF NOT (OLD.statu <=> NEW.statu) OR NOT (OLD.ramassage_id <=> NEW.ramassage_id) THEN
        INSERT INTO seller_pickup_stock_events (stock_id, previous_status, stock_status, previous_ref, pickup_ref)
        VALUES (NEW.id, OLD.statu, NEW.statu, OLD.ramassage_id, NEW.ramassage_id);
    END IF;
END//

-- Older entries need both the original attachment and an earlier event with the exact raw status.
-- A later status or document transition makes the original attachment ineligible for reversal.
CREATE OR REPLACE FUNCTION seller_pickup_prior_status(
    p_source VARCHAR(12), p_parcel INT, p_ref VARCHAR(255), p_created DATETIME
) RETURNS VARCHAR(64) READS SQL DATA
BEGIN
    DECLARE event_id BIGINT UNSIGNED DEFAULT NULL;
    DECLARE event_attached TINYINT DEFAULT NULL;
    DECLARE event_valid TINYINT DEFAULT 0;
    DECLARE prior_code VARCHAR(32) DEFAULT NULL;
    DECLARE prior_status VARCHAR(64) DEFAULT NULL;
    SELECT id, pickup_attached, previous_legacy_status, from_code,
        kind = 'status' AND from_code IS NOT NULL AND status_code = 'pickup_requested'
            AND BINARY legacy_status = BINARY 'En Attente Ramassage'
            AND pickup_ref <=> p_ref AND happened_at >= p_created
    INTO event_id, event_attached, prior_status, prior_code, event_valid
    FROM parcel_events
    WHERE parcel_source = p_source AND parcel_id = p_parcel AND kind <> 'recipient_details'
    ORDER BY id DESC LIMIT 1;
    IF event_id IS NULL OR NOT COALESCE(event_valid, 0) OR event_attached = 0 THEN
        RETURN NULL;
    END IF;
    IF event_attached IS NULL THEN
        IF EXISTS (SELECT 1 FROM parcel_events
            WHERE parcel_source = p_source AND parcel_id = p_parcel AND id < event_id AND pickup_ref = p_ref) THEN
            RETURN NULL;
        END IF;
        SET prior_status = (SELECT legacy_status FROM parcel_events
            WHERE parcel_source = p_source AND parcel_id = p_parcel AND id < event_id
              AND status_code = prior_code
              AND id = (SELECT MAX(prior.id) FROM parcel_events prior
                        WHERE prior.parcel_source = p_source AND prior.parcel_id = p_parcel AND prior.id < event_id));
    END IF;
    IF prior_status IS NULL OR prior_status = '' OR BINARY prior_status = BINARY 'En Attente Ramassage'
       OR COALESCE((SELECT status_code FROM parcel_status_aliases WHERE legacy_status = prior_status), 'legacy') <> prior_code THEN
        RETURN NULL;
    END IF;
    RETURN prior_status;
END//

-- Keep the existing transition checks. Only the authenticated seller's proven undo in a
-- pending request may restore the saved status while detaching the parcel.
CREATE OR REPLACE TRIGGER expeditions_parcel_before_update BEFORE UPDATE ON expeditions FOR EACH ROW
BEGIN
    DECLARE receipt_undo BOOLEAN DEFAULT FALSE;
    DECLARE pickup_undo BOOLEAN DEFAULT FALSE;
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
        IF @parcel_role = 'seller' AND @seller_pickup_undo_id IS NOT NULL THEN
            SET pickup_undo = EXISTS (
                SELECT 1 FROM ramassage r
                WHERE r.id = @seller_pickup_undo_id AND r.vendeur_id = @parcel_actor_id
                  AND r.type = 'Colis' AND r.statu = 'En Attente Ramassage' AND r.seller_deleted_at IS NULL
                  AND OLD.vendeur_id = r.vendeur_id AND OLD.status_code = 'pickup_requested'
                  AND OLD.statut = 'En Attente Ramassage'
                  AND OLD.bon_ramassage_ref = r.ramassage_id AND (OLD.bon_ramassage_id IS NULL OR OLD.bon_ramassage_id = r.id)
                  AND NEW.bon_ramassage_ref IS NULL AND NEW.bon_ramassage_id IS NULL
                  AND BINARY NEW.statut = BINARY seller_pickup_prior_status('expeditions', OLD.id, r.ramassage_id, r.creation_date)
            );
        END IF;
        IF NOT receipt_undo AND NOT pickup_undo AND @parcel_role IN ('seller', 'admin', 'courier') AND NOT EXISTS (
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

CREATE OR REPLACE TRIGGER colis_parcel_before_update BEFORE UPDATE ON colis FOR EACH ROW
BEGIN
    DECLARE pickup_undo BOOLEAN DEFAULT FALSE;
    IF NOT (OLD.statu <=> NEW.statu) THEN
        SET NEW.status_code = COALESCE((SELECT status_code FROM parcel_status_aliases WHERE legacy_status = CAST(NEW.statu AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci), 'legacy');
    IF COALESCE(@parcel_http, 0) = 1 AND COALESCE(@parcel_role, '') NOT IN ('seller', 'admin', 'courier') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel actor required';
    END IF;
    IF @parcel_role = 'seller' AND NOT (NEW.vendeur_id <=> @parcel_actor_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel does not belong to this seller';
    END IF;
        IF @parcel_role = 'seller' AND @seller_pickup_undo_id IS NOT NULL THEN
            SET pickup_undo = EXISTS (
                SELECT 1 FROM ramassage r
                WHERE r.id = @seller_pickup_undo_id AND r.vendeur_id = @parcel_actor_id
                  AND r.type = 'Colis' AND r.statu = 'En Attente Ramassage' AND r.seller_deleted_at IS NULL
                  AND OLD.vendeur_id = r.vendeur_id AND OLD.status_code = 'pickup_requested'
                  AND OLD.statu = 'En Attente Ramassage'
                  AND OLD.ramassage_id = r.ramassage_id AND NEW.ramassage_id IS NULL
                  AND BINARY NEW.statu = BINARY seller_pickup_prior_status('colis', OLD.id, r.ramassage_id, r.creation_date)
            );
        END IF;
        IF NOT pickup_undo AND @parcel_role IN ('seller', 'admin', 'courier') AND NOT EXISTS (
            SELECT 1 FROM parcel_transitions t
            WHERE t.actor_role = @parcel_role AND t.from_code = OLD.status_code AND t.to_code = NEW.status_code
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid parcel transition';
        END IF;
    IF @parcel_role = 'courier' AND NOT (OLD.livreur_id <=> @parcel_actor_id)
       AND NOT EXISTS (SELECT 1 FROM ramassage r WHERE r.ramassage_id = COALESCE(NULLIF(NEW.ramassage_id, ''), OLD.ramassage_id) AND r.livreur_id = @parcel_actor_id)
       AND NOT EXISTS (SELECT 1 FROM livreurs l WHERE l.id = @parcel_actor_id AND l.hub_id IS NOT NULL
           AND (l.hub_id = NEW.hub_id OR l.hub_id = (SELECT b.hub_id FROM bons_reception b WHERE b.reference = NEW.bon_reception))
           AND (NEW.status_code = 'at_hub' OR (NEW.livreur_id <=> @parcel_actor_id))) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel unavailable for this courier';
    END IF;
    ELSE
        SET NEW.status_code = OLD.status_code;
    END IF;
END//

CREATE OR REPLACE TRIGGER expeditions_parcel_after_update AFTER UPDATE ON expeditions FOR EACH ROW
BEGIN
    DECLARE operation_kind VARCHAR(32);
    DECLARE operation_hub INT;
    IF NEW.tracking_code IS NOT NULL AND (
        NOT (OLD.statut <=> NEW.statut)
        OR NOT (OLD.bon_ramassage_ref <=> NEW.bon_ramassage_ref) OR NOT (OLD.bon_reception_ref <=> NEW.bon_reception_ref) OR NOT (OLD.bon_distribution_ref <=> NEW.bon_distribution_ref)
        OR NOT (OLD.bon_retour_ref <=> NEW.bon_retour_ref) OR NOT (OLD.bon_retour_livreur_ref <=> NEW.bon_retour_livreur_ref)
        OR (NEW.status_code = 'postponed' AND NOT (OLD.date_livraison <=> NEW.date_livraison))
        OR (NEW.status_code = 'out_for_delivery' AND NOT (OLD.livreur_id <=> NEW.livreur_id))
    ) THEN
        SET operation_kind = CASE
            WHEN NOT (OLD.statut <=> NEW.statut) THEN 'status'
            WHEN NOT (OLD.bon_reception_ref <=> NEW.bon_reception_ref) AND NEW.bon_reception_ref IS NOT NULL THEN 'receipt_scan'
            WHEN NOT (OLD.bon_distribution_ref <=> NEW.bon_distribution_ref) AND NEW.bon_distribution_ref IS NOT NULL THEN 'dispatch_assignment'
            WHEN (NOT (OLD.bon_retour_ref <=> NEW.bon_retour_ref) OR NOT (OLD.bon_retour_livreur_ref <=> NEW.bon_retour_livreur_ref)) AND COALESCE(NEW.bon_retour_ref, NEW.bon_retour_livreur_ref) IS NOT NULL THEN 'return_manifest'
            WHEN NEW.status_code = 'postponed' AND NOT (OLD.date_livraison <=> NEW.date_livraison) THEN 'rescheduled'
            WHEN NEW.status_code = 'out_for_delivery' AND NOT (OLD.livreur_id <=> NEW.livreur_id) THEN 'courier_assignment'
            ELSE 'document_change' END;
        SET operation_hub = IF(operation_kind = 'receipt_scan',
            COALESCE((SELECT hub_id FROM bons_reception WHERE reference = NEW.bon_reception_ref), NEW.hub_id), NEW.hub_id);
        INSERT INTO parcel_events (parcel_source, parcel_id, tracking_code, kind, from_code, status_code, legacy_status,
            actor_role, actor_id, hub_id, hub_name, city, courier_id, pickup_ref, receipt_ref, dispatch_ref,
            return_ref, note, customer_visible, previous_legacy_status, pickup_attached)
        VALUES ('expeditions', NEW.id, NEW.tracking_code, operation_kind, OLD.status_code, NEW.status_code,
            NEW.statut, COALESCE(@parcel_role, 'system'), @parcel_actor_id, operation_hub,
            IF(operation_kind = 'receipt_scan', (SELECT nom FROM hubs WHERE id = operation_hub), NEW.hub_name),
            LEFT(COALESCE((SELECT ville FROM hubs WHERE id = operation_hub), NEW.client_ville),150), NULLIF(NEW.livreur_id,0),
            COALESCE(NULLIF(NEW.bon_ramassage_ref, ''), OLD.bon_ramassage_ref), COALESCE(NULLIF(NEW.bon_reception_ref, ''), OLD.bon_reception_ref), COALESCE(NULLIF(NEW.bon_distribution_ref, ''), OLD.bon_distribution_ref), COALESCE(COALESCE(NULLIF(NEW.bon_retour_ref, ''), OLD.bon_retour_ref), COALESCE(NULLIF(NEW.bon_retour_livreur_ref, ''), OLD.bon_retour_livreur_ref)), @parcel_note,
            IF(operation_kind IN ('document_change','return_manifest') OR NEW.status_code IN ('draft','import_edit','legacy'),0,1),
            OLD.statut, NEW.bon_ramassage_ref IS NOT NULL AND NOT (OLD.bon_ramassage_ref <=> NEW.bon_ramassage_ref));
    END IF;
END//

CREATE OR REPLACE TRIGGER colis_parcel_after_update AFTER UPDATE ON colis FOR EACH ROW
BEGIN
    DECLARE operation_kind VARCHAR(32);
    DECLARE operation_hub INT;
    IF NEW.colis_id IS NOT NULL AND (
        NOT (OLD.statu <=> NEW.statu)
        OR NOT (OLD.ramassage_id <=> NEW.ramassage_id) OR NOT (OLD.bon_reception <=> NEW.bon_reception) OR NOT (OLD.bon_livraison <=> NEW.bon_livraison)
        OR NOT TRUE OR NOT TRUE
        OR (NEW.status_code = 'postponed' AND NOT (OLD.date_livraison <=> NEW.date_livraison))
        OR (NEW.status_code = 'out_for_delivery' AND NOT (OLD.livreur_id <=> NEW.livreur_id))
    ) THEN
        SET operation_kind = CASE
            WHEN NOT (OLD.statu <=> NEW.statu) THEN 'status'
            WHEN NOT (OLD.bon_reception <=> NEW.bon_reception) AND NEW.bon_reception IS NOT NULL THEN 'receipt_scan'
            WHEN NOT (OLD.bon_livraison <=> NEW.bon_livraison) AND NEW.bon_livraison IS NOT NULL THEN 'dispatch_assignment'
            WHEN (NOT TRUE OR NOT TRUE) AND COALESCE(NULL, NULL) IS NOT NULL THEN 'return_manifest'
            WHEN NEW.status_code = 'postponed' AND NOT (OLD.date_livraison <=> NEW.date_livraison) THEN 'rescheduled'
            WHEN NEW.status_code = 'out_for_delivery' AND NOT (OLD.livreur_id <=> NEW.livreur_id) THEN 'courier_assignment'
            ELSE 'document_change' END;
        SET operation_hub = IF(operation_kind = 'receipt_scan',
            COALESCE((SELECT hub_id FROM bons_reception WHERE reference = NEW.bon_reception), NEW.hub_id), NEW.hub_id);
        INSERT INTO parcel_events (parcel_source, parcel_id, tracking_code, kind, from_code, status_code, legacy_status,
            actor_role, actor_id, hub_id, hub_name, city, courier_id, pickup_ref, receipt_ref, dispatch_ref,
            return_ref, note, customer_visible, previous_legacy_status, pickup_attached)
        VALUES ('colis', NEW.id, NEW.colis_id, operation_kind, OLD.status_code, NEW.status_code,
            NEW.statu, COALESCE(@parcel_role, 'system'), @parcel_actor_id, operation_hub,
            IF(operation_kind = 'receipt_scan', (SELECT nom FROM hubs WHERE id = operation_hub), NEW.hub),
            LEFT(COALESCE((SELECT ville FROM hubs WHERE id = operation_hub), NEW.client_ville),150), NULLIF(NEW.livreur_id,0),
            COALESCE(NULLIF(NEW.ramassage_id, ''), OLD.ramassage_id), COALESCE(NULLIF(NEW.bon_reception, ''), OLD.bon_reception), COALESCE(NULLIF(NEW.bon_livraison, ''), OLD.bon_livraison), COALESCE(NULL, NULL), @parcel_note,
            IF(operation_kind IN ('document_change','return_manifest') OR NEW.status_code IN ('draft','import_edit','legacy'),0,1),
            OLD.statu, NEW.ramassage_id IS NOT NULL AND NOT (OLD.ramassage_id <=> NEW.ramassage_id));
    END IF;
END//
DELIMITER ;

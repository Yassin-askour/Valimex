-- A state write and its audit event succeed or fail together, regardless of the caller.
DELIMITER //
CREATE TRIGGER IF NOT EXISTS expeditions_parcel_before_insert BEFORE INSERT ON expeditions FOR EACH ROW
BEGIN
    SET NEW.status_code = COALESCE((SELECT status_code FROM parcel_status_aliases WHERE legacy_status = CAST(NEW.statut AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci), 'legacy');
    IF COALESCE(@parcel_http, 0) = 1 AND COALESCE(@parcel_role, '') NOT IN ('seller', 'admin', 'courier') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel actor required';
    END IF;
    IF @parcel_role = 'seller' AND NOT (NEW.vendeur_id <=> @parcel_actor_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel does not belong to this seller';
    END IF;
    IF @parcel_role = 'seller' AND NEW.status_code NOT IN ('draft', 'import_edit', 'created', 'at_hub') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid initial parcel status';
    END IF;
END//

CREATE TRIGGER IF NOT EXISTS expeditions_parcel_before_update BEFORE UPDATE ON expeditions FOR EACH ROW
BEGIN
    IF NOT (OLD.statut <=> NEW.statut) THEN
        SET NEW.status_code = COALESCE((SELECT status_code FROM parcel_status_aliases WHERE legacy_status = CAST(NEW.statut AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci), 'legacy');
    IF COALESCE(@parcel_http, 0) = 1 AND COALESCE(@parcel_role, '') NOT IN ('seller', 'admin', 'courier') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel actor required';
    END IF;
    IF @parcel_role = 'seller' AND NOT (NEW.vendeur_id <=> @parcel_actor_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel does not belong to this seller';
    END IF;
        IF @parcel_role IN ('seller', 'admin', 'courier') AND NOT EXISTS (
            SELECT 1 FROM parcel_transitions t
            WHERE t.actor_role = @parcel_role AND t.from_code = OLD.status_code AND t.to_code = NEW.status_code
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid parcel transition';
        END IF;
    IF @parcel_role = 'courier' AND NOT (OLD.livreur_id <=> @parcel_actor_id)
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

CREATE TRIGGER IF NOT EXISTS expeditions_parcel_after_insert AFTER INSERT ON expeditions FOR EACH ROW
BEGIN
    IF NEW.tracking_code IS NOT NULL THEN
        INSERT INTO parcel_events (parcel_source, parcel_id, tracking_code, kind, status_code, legacy_status,
            actor_role, actor_id, hub_id, hub_name, city, courier_id, pickup_ref, receipt_ref, dispatch_ref,
            return_ref, customer_visible)
        VALUES ('expeditions', NEW.id, NEW.tracking_code,
            IF(NEW.status_code = 'at_hub' AND @parcel_role = 'seller', 'stock_created', 'created'),
            NEW.status_code, NEW.statut, COALESCE(@parcel_role, 'system'), @parcel_actor_id,
            NEW.hub_id, NEW.hub_name, LEFT(NEW.client_ville,150), NULLIF(NEW.livreur_id,0),
            NEW.bon_ramassage_ref, NEW.bon_reception_ref, NEW.bon_distribution_ref, COALESCE(NEW.bon_retour_ref, NEW.bon_retour_livreur_ref),
            IF(NEW.status_code IN ('draft','import_edit','legacy'),0,1));
    END IF;
END//

CREATE TRIGGER IF NOT EXISTS expeditions_parcel_after_update AFTER UPDATE ON expeditions FOR EACH ROW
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
            return_ref, note, customer_visible)
        VALUES ('expeditions', NEW.id, NEW.tracking_code, operation_kind, OLD.status_code, NEW.status_code,
            NEW.statut, COALESCE(@parcel_role, 'system'), @parcel_actor_id, operation_hub,
            IF(operation_kind = 'receipt_scan', (SELECT nom FROM hubs WHERE id = operation_hub), NEW.hub_name),
            LEFT(COALESCE((SELECT ville FROM hubs WHERE id = operation_hub), NEW.client_ville),150), NULLIF(NEW.livreur_id,0),
            COALESCE(NULLIF(NEW.bon_ramassage_ref, ''), OLD.bon_ramassage_ref), COALESCE(NULLIF(NEW.bon_reception_ref, ''), OLD.bon_reception_ref), COALESCE(NULLIF(NEW.bon_distribution_ref, ''), OLD.bon_distribution_ref), COALESCE(COALESCE(NULLIF(NEW.bon_retour_ref, ''), OLD.bon_retour_ref), COALESCE(NULLIF(NEW.bon_retour_livreur_ref, ''), OLD.bon_retour_livreur_ref)), @parcel_note,
            IF(operation_kind IN ('document_change','return_manifest') OR NEW.status_code IN ('draft','import_edit','legacy'),0,1));
    END IF;
END//

CREATE TRIGGER IF NOT EXISTS colis_parcel_before_insert BEFORE INSERT ON colis FOR EACH ROW
BEGIN
    SET NEW.status_code = COALESCE((SELECT status_code FROM parcel_status_aliases WHERE legacy_status = CAST(NEW.statu AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci), 'legacy');
    IF COALESCE(@parcel_http, 0) = 1 AND COALESCE(@parcel_role, '') NOT IN ('seller', 'admin', 'courier') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel actor required';
    END IF;
    IF @parcel_role = 'seller' AND NOT (NEW.vendeur_id <=> @parcel_actor_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel does not belong to this seller';
    END IF;
    IF @parcel_role = 'seller' AND NEW.status_code NOT IN ('draft', 'import_edit', 'created', 'at_hub') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid initial parcel status';
    END IF;
END//

CREATE TRIGGER IF NOT EXISTS colis_parcel_before_update BEFORE UPDATE ON colis FOR EACH ROW
BEGIN
    IF NOT (OLD.statu <=> NEW.statu) THEN
        SET NEW.status_code = COALESCE((SELECT status_code FROM parcel_status_aliases WHERE legacy_status = CAST(NEW.statu AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci), 'legacy');
    IF COALESCE(@parcel_http, 0) = 1 AND COALESCE(@parcel_role, '') NOT IN ('seller', 'admin', 'courier') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel actor required';
    END IF;
    IF @parcel_role = 'seller' AND NOT (NEW.vendeur_id <=> @parcel_actor_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel does not belong to this seller';
    END IF;
        IF @parcel_role IN ('seller', 'admin', 'courier') AND NOT EXISTS (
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

CREATE TRIGGER IF NOT EXISTS colis_parcel_after_insert AFTER INSERT ON colis FOR EACH ROW
BEGIN
    IF NEW.colis_id IS NOT NULL THEN
        INSERT INTO parcel_events (parcel_source, parcel_id, tracking_code, kind, status_code, legacy_status,
            actor_role, actor_id, hub_id, hub_name, city, courier_id, pickup_ref, receipt_ref, dispatch_ref,
            return_ref, customer_visible)
        VALUES ('colis', NEW.id, NEW.colis_id,
            IF(NEW.status_code = 'at_hub' AND @parcel_role = 'seller', 'stock_created', 'created'),
            NEW.status_code, NEW.statu, COALESCE(@parcel_role, 'system'), @parcel_actor_id,
            NEW.hub_id, NEW.hub, LEFT(NEW.client_ville,150), NULLIF(NEW.livreur_id,0),
            NEW.ramassage_id, NEW.bon_reception, NEW.bon_livraison, COALESCE(NULL, NULL),
            IF(NEW.status_code IN ('draft','import_edit','legacy'),0,1));
    END IF;
END//

CREATE TRIGGER IF NOT EXISTS colis_parcel_after_update AFTER UPDATE ON colis FOR EACH ROW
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
            return_ref, note, customer_visible)
        VALUES ('colis', NEW.id, NEW.colis_id, operation_kind, OLD.status_code, NEW.status_code,
            NEW.statu, COALESCE(@parcel_role, 'system'), @parcel_actor_id, operation_hub,
            IF(operation_kind = 'receipt_scan', (SELECT nom FROM hubs WHERE id = operation_hub), NEW.hub),
            LEFT(COALESCE((SELECT ville FROM hubs WHERE id = operation_hub), NEW.client_ville),150), NULLIF(NEW.livreur_id,0),
            COALESCE(NULLIF(NEW.ramassage_id, ''), OLD.ramassage_id), COALESCE(NULLIF(NEW.bon_reception, ''), OLD.bon_reception), COALESCE(NULLIF(NEW.bon_livraison, ''), OLD.bon_livraison), COALESCE(NULL, NULL), @parcel_note,
            IF(operation_kind IN ('document_change','return_manifest') OR NEW.status_code IN ('draft','import_edit','legacy'),0,1));
    END IF;
END//

CREATE TRIGGER IF NOT EXISTS parcel_events_no_update BEFORE UPDATE ON parcel_events FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel tracking is append-only';
END//

CREATE TRIGGER IF NOT EXISTS parcel_events_no_delete BEFORE DELETE ON parcel_events FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel tracking is append-only';
END//
DELIMITER ;

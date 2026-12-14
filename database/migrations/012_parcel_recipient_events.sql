-- Log actual recipient detail edits without inventing a contact attempt or moving the parcel.
DELIMITER //
CREATE TRIGGER IF NOT EXISTS expeditions_parcel_contact_edit AFTER UPDATE ON expeditions
FOR EACH ROW FOLLOWS expeditions_parcel_after_update
BEGIN
    IF NEW.tracking_code IS NOT NULL AND OLD.statut <=> NEW.statut AND (
        NOT (OLD.client_name <=> NEW.client_name) OR NOT (OLD.client_phone <=> NEW.client_phone)
        OR NOT (OLD.client_ville <=> NEW.client_ville) OR NOT (OLD.client_quartier <=> NEW.client_quartier)
        OR NOT (OLD.client_adresse <=> NEW.client_adresse)
    ) THEN
        IF COALESCE(@parcel_http, 0) = 1 AND (
            COALESCE(@parcel_role, '') NOT IN ('seller', 'admin', 'courier')
            OR (@parcel_role = 'seller' AND NOT (OLD.vendeur_id <=> @parcel_actor_id))
            OR (@parcel_role = 'courier' AND NOT (OLD.livreur_id <=> @parcel_actor_id))
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel actor cannot edit recipient';
        END IF;
        INSERT INTO parcel_events (parcel_source, parcel_id, tracking_code, kind, from_code, status_code,
            legacy_status, actor_role, actor_id, hub_id, hub_name, city, courier_id, pickup_ref,
            receipt_ref, dispatch_ref, return_ref, customer_visible)
        VALUES ('expeditions', NEW.id, NEW.tracking_code, 'recipient_details', OLD.status_code, NEW.status_code, NEW.statut,
            COALESCE(@parcel_role, 'system'), @parcel_actor_id, NEW.hub_id, NEW.hub_name, LEFT(NEW.client_ville,150),
            NULLIF(NEW.livreur_id,0), NEW.bon_ramassage_ref, NEW.bon_reception_ref, NEW.bon_distribution_ref, NEW.bon_retour_ref, 1);
    END IF;
END//

CREATE TRIGGER IF NOT EXISTS colis_parcel_contact_edit AFTER UPDATE ON colis
FOR EACH ROW FOLLOWS colis_parcel_after_update
BEGIN
    IF NEW.colis_id IS NOT NULL AND OLD.statu <=> NEW.statu AND (
        NOT (OLD.client_name <=> NEW.client_name) OR NOT (OLD.client_phone <=> NEW.client_phone)
        OR NOT (OLD.client_ville <=> NEW.client_ville) OR NOT (OLD.client_quartier <=> NEW.client_quartier)
        OR NOT (OLD.client_adresse <=> NEW.client_adresse)
    ) THEN
        IF COALESCE(@parcel_http, 0) = 1 AND (
            COALESCE(@parcel_role, '') NOT IN ('seller', 'admin', 'courier')
            OR (@parcel_role = 'seller' AND NOT (OLD.vendeur_id <=> @parcel_actor_id))
            OR (@parcel_role = 'courier' AND NOT (OLD.livreur_id <=> @parcel_actor_id))
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel actor cannot edit recipient';
        END IF;
        INSERT INTO parcel_events (parcel_source, parcel_id, tracking_code, kind, from_code, status_code,
            legacy_status, actor_role, actor_id, hub_id, hub_name, city, courier_id, pickup_ref,
            receipt_ref, dispatch_ref, return_ref, customer_visible)
        VALUES ('colis', NEW.id, NEW.colis_id, 'recipient_details', OLD.status_code, NEW.status_code, NEW.statu,
            COALESCE(@parcel_role, 'system'), @parcel_actor_id, NEW.hub_id, NEW.hub, LEFT(NEW.client_ville,150),
            NULLIF(NEW.livreur_id,0), NEW.ramassage_id, NEW.bon_reception, NEW.bon_livraison, NULL, 1);
    END IF;
END//
DELIMITER ;

ALTER TABLE vendor_account_views
    ADD COLUMN IF NOT EXISTS operating TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS return_channel CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL;

ALTER TABLE messages ADD COLUMN IF NOT EXISTS impersonated_by_admin_id INT NULL;

DELIMITER //
CREATE TRIGGER IF NOT EXISTS parcel_event_impersonation_actor BEFORE INSERT ON parcel_events FOR EACH ROW
BEGIN
    IF @vendor_view_admin_id IS NOT NULL AND NEW.actor_role = 'seller' THEN
        SET NEW.actor_role = 'admin', NEW.actor_id = @vendor_view_admin_id;
    END IF;
END//

CREATE TRIGGER IF NOT EXISTS historique_impersonation_actor BEFORE INSERT ON historique FOR EACH ROW
BEGIN
    IF @vendor_view_admin_id IS NOT NULL THEN
        SET NEW.action_par = CONCAT('Administration #', @vendor_view_admin_id, ' (pour le vendeur #', @parcel_actor_id, ')');
    END IF;
END//

CREATE TRIGGER IF NOT EXISTS message_impersonation_actor BEFORE INSERT ON messages FOR EACH ROW
BEGIN
    IF @vendor_view_admin_id IS NOT NULL AND NEW.sender_type = 'vendeur' THEN
        SET NEW.impersonated_by_admin_id = @vendor_view_admin_id;
    END IF;
END//
DELIMITER ;

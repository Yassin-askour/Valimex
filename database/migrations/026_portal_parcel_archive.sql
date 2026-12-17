ALTER TABLE seller_parcel_archives
    ADD COLUMN IF NOT EXISTS parcel_source ENUM('expeditions','colis') NOT NULL DEFAULT 'expeditions',
    MODIFY tracking_code VARCHAR(255) NOT NULL,
    DROP INDEX IF EXISTS uq_seller_active_archive,
    ADD UNIQUE INDEX IF NOT EXISTS uq_parcel_active_archive (parcel_source, seller_id, active_expedition_id),
    ADD INDEX IF NOT EXISTS ix_archive_dates (parcel_source, expedition_id, restored_at, id);

CREATE TABLE IF NOT EXISTS parcel_permanent_deletions (
    parcel_source ENUM('expeditions','colis') NOT NULL,
    parcel_id INT NOT NULL,
    tracking_code VARCHAR(255) NOT NULL,
    admin_id INT NOT NULL,
    deleted_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (parcel_source, parcel_id),
    KEY ix_parcel_deletion_date (deleted_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE OR REPLACE SQL SECURITY INVOKER VIEW active_expeditions AS
    SELECT * FROM expeditions WHERE is_archive = 0 WITH CASCADED CHECK OPTION;
CREATE OR REPLACE SQL SECURITY INVOKER VIEW active_legacy_parcels AS
    SELECT * FROM colis WHERE archive = 0 WITH CASCADED CHECK OPTION;

START TRANSACTION;
-- Preserve the original actor and timestamp when promoting existing seller archives.
UPDATE expeditions e JOIN seller_parcel_archives a ON a.parcel_source = 'expeditions'
    AND a.seller_id = e.vendeur_id AND a.active_expedition_id = e.id
    SET e.is_archive = 1, e.last_operation_date = e.last_operation_date WHERE e.is_archive = 0;
INSERT INTO parcel_events (parcel_source, parcel_id, tracking_code, happened_at, kind, from_code, status_code,
    legacy_status, actor_role, actor_id, customer_visible)
SELECT 'expeditions', e.id, e.tracking_code, a.archived_at, 'archived', e.status_code, e.status_code,
    e.statut, a.archived_by_role, a.archived_by_id, 0
FROM expeditions e JOIN seller_parcel_archives a ON a.parcel_source = 'expeditions'
    AND a.seller_id = e.vendeur_id AND a.active_expedition_id = e.id
WHERE e.is_archive <> 0 AND NOT EXISTS (SELECT 1 FROM parcel_events p WHERE p.parcel_source = 'expeditions'
    AND p.parcel_id = e.id AND p.kind = 'archived' AND p.happened_at = a.archived_at);
COMMIT;

DELIMITER //
CREATE OR REPLACE TRIGGER parcel_events_no_delete BEFORE DELETE ON parcel_events FOR EACH ROW
BEGIN
    IF COALESCE(@parcel_role, '') <> 'admin' OR NOT EXISTS (
        SELECT 1 FROM parcel_permanent_deletions d WHERE d.parcel_source = OLD.parcel_source
        AND d.parcel_id = OLD.parcel_id AND d.tracking_code = OLD.tracking_code AND d.admin_id = @parcel_actor_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Parcel tracking is append-only';
    END IF;
END//

CREATE OR REPLACE TRIGGER expeditions_archived_delete BEFORE DELETE ON expeditions FOR EACH ROW
BEGIN
    IF OLD.is_archive <> 0 AND (COALESCE(@parcel_role, '') <> 'admin' OR NOT EXISTS (
        SELECT 1 FROM parcel_permanent_deletions d WHERE d.parcel_source = 'expeditions'
        AND d.parcel_id = OLD.id AND d.tracking_code = OLD.tracking_code AND d.admin_id = @parcel_actor_id
    )) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Archived parcel requires an audited permanent deletion';
    END IF;
END//

CREATE OR REPLACE TRIGGER legacy_parcels_archived_delete BEFORE DELETE ON colis FOR EACH ROW
BEGIN
    IF OLD.archive <> 0 AND (COALESCE(@parcel_role, '') <> 'admin' OR NOT EXISTS (
        SELECT 1 FROM parcel_permanent_deletions d WHERE d.parcel_source = 'colis'
        AND d.parcel_id = OLD.id AND d.tracking_code = OLD.colis_id AND d.admin_id = @parcel_actor_id
    )) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Archived parcel requires an audited permanent deletion';
    END IF;
END//
DELIMITER ;

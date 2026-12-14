-- The three existing account tables remain the source of account identity.
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS managed_access TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS setup_pending TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS access_version INT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE vendeurs
    ADD COLUMN IF NOT EXISTS managed_access TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS setup_pending TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS access_version INT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE livreurs
    ADD COLUMN IF NOT EXISTS managed_access TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS setup_pending TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS access_version INT UNSIGNED NOT NULL DEFAULT 0;

ALTER TABLE auth_password_resets MODIFY account_role ENUM('seller','courier','admin') NOT NULL;

CREATE TABLE IF NOT EXISTS account_permission_grants (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NULL,
    seller_id INT NULL,
    courier_id INT NULL,
    permission_code VARCHAR(64) NOT NULL,
    granted_by INT NOT NULL,
    granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ck_permission_owner CHECK ((admin_id IS NOT NULL) + (seller_id IS NOT NULL) + (courier_id IS NOT NULL) = 1),
    UNIQUE KEY uq_admin_permission (admin_id, permission_code),
    UNIQUE KEY uq_seller_permission (seller_id, permission_code),
    UNIQUE KEY uq_courier_permission (courier_id, permission_code),
    CONSTRAINT fk_permission_admin FOREIGN KEY (admin_id) REFERENCES users(id),
    CONSTRAINT fk_permission_seller FOREIGN KEY (seller_id) REFERENCES vendeurs(id),
    CONSTRAINT fk_permission_courier FOREIGN KEY (courier_id) REFERENCES livreurs(id),
    CONSTRAINT fk_permission_granter FOREIGN KEY (granted_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS account_admin_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    actor_id INT NOT NULL,
    admin_id INT NULL,
    seller_id INT NULL,
    courier_id INT NULL,
    action VARCHAR(32) NOT NULL,
    changes JSON NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ck_account_event_owner CHECK ((admin_id IS NOT NULL) + (seller_id IS NOT NULL) + (courier_id IS NOT NULL) = 1),
    KEY idx_account_event_admin (admin_id, id),
    KEY idx_account_event_seller (seller_id, id),
    KEY idx_account_event_courier (courier_id, id),
    CONSTRAINT fk_account_event_actor FOREIGN KEY (actor_id) REFERENCES users(id),
    CONSTRAINT fk_account_event_admin FOREIGN KEY (admin_id) REFERENCES users(id),
    CONSTRAINT fk_account_event_seller FOREIGN KEY (seller_id) REFERENCES vendeurs(id),
    CONSTRAINT fk_account_event_courier FOREIGN KEY (courier_id) REFERENCES livreurs(id)
) ENGINE=InnoDB;

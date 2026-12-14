CREATE TABLE IF NOT EXISTS vendor_account_views (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    seller_id INT NOT NULL,
    handoff_hash BINARY(32) NULL,
    admin_session_hash BINARY(32) NOT NULL,
    admin_version INT UNSIGNED NOT NULL,
    seller_version INT UNSIGNED NOT NULL,
    admin_stamp CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    handoff_until INT UNSIGNED NOT NULL,
    expires_at INT UNSIGNED NOT NULL,
    opened_at INT UNSIGNED NULL,
    ended_at INT UNSIGNED NULL,
    UNIQUE KEY uq_vendor_view_handoff (handoff_hash),
    KEY idx_vendor_view_admin_session (admin_id, admin_session_hash, ended_at),
    KEY idx_vendor_view_seller (seller_id, id),
    CONSTRAINT fk_view_admin FOREIGN KEY (admin_id) REFERENCES users(id),
    CONSTRAINT fk_view_seller FOREIGN KEY (seller_id) REFERENCES vendeurs(id)
) ENGINE=InnoDB;

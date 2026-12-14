-- New authentication metadata only. Existing business and account rows are left in place.
CREATE TABLE IF NOT EXISTS auth_password_resets (
    account_role ENUM('seller','courier') NOT NULL,
    account_id INT NOT NULL,
    token_digest BINARY(32) NOT NULL,
    expires_at DATETIME NOT NULL,
    PRIMARY KEY (account_role, account_id),
    UNIQUE KEY uq_auth_reset_digest (token_digest),
    KEY idx_auth_reset_expiry (expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS auth_rate_windows (
    bucket BINARY(32) NOT NULL,
    window_start BIGINT UNSIGNED NOT NULL,
    attempts SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (bucket, window_start),
    KEY idx_auth_window_expiry (window_start)
) ENGINE=InnoDB;

ALTER TABLE livreurs ADD INDEX IF NOT EXISTS idx_courier_phone (telephone),
    ADD INDEX IF NOT EXISTS idx_courier_cin (cin);
ALTER TABLE users ADD INDEX IF NOT EXISTS idx_staff_login (type, username);
ALTER TABLE vendeurs ADD INDEX IF NOT EXISTS idx_seller_verification (verification_code);


-- Each row records one archive interval for a seller. Retain the log independently of draft cleanup.
CREATE TABLE IF NOT EXISTS seller_parcel_archives (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    seller_id INT NOT NULL,
    expedition_id INT NOT NULL,
    tracking_code VARCHAR(50) NOT NULL,
    archived_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    archived_by_role ENUM('seller', 'admin') NOT NULL,
    archived_by_id INT NOT NULL,
    restored_at DATETIME(6) NULL,
    restored_by_role ENUM('seller', 'admin') NULL,
    restored_by_id INT NULL,
    active_expedition_id INT AS (CASE WHEN restored_at IS NULL THEN expedition_id END) VIRTUAL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_seller_active_archive (seller_id, active_expedition_id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

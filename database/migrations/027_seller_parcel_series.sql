-- The only persistent state is the current series number and its parcel IDs.
-- No copies of recipient information, amounts, tariffs or tracking history.
CREATE TABLE IF NOT EXISTS seller_parcel_series (
    seller_id INT NOT NULL PRIMARY KEY,
    generation BIGINT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT fk_series_seller FOREIGN KEY (seller_id) REFERENCES vendeurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS seller_parcel_series_items (
    expedition_id INT NOT NULL PRIMARY KEY,
    seller_id INT NOT NULL,
    INDEX idx_series_latest (seller_id, expedition_id),
    CONSTRAINT fk_series_item_owner FOREIGN KEY (seller_id) REFERENCES seller_parcel_series(seller_id) ON DELETE CASCADE,
    CONSTRAINT fk_series_item_parcel FOREIGN KEY (expedition_id) REFERENCES expeditions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

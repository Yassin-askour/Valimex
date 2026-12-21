CREATE TABLE IF NOT EXISTS stock_categories (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(48) NOT NULL,
    label_fr VARCHAR(120) NOT NULL,
    label_ar VARCHAR(120) NOT NULL,
    UNIQUE KEY uq_stock_category_code (code),
    UNIQUE KEY uq_stock_category_fr (label_fr),
    UNIQUE KEY uq_stock_category_ar (label_ar)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO stock_categories (code, label_fr, label_ar) VALUES
    ('clothing', 'Vêtements', 'الملابس'),
    ('footwear', 'Chaussures', 'الأحذية'),
    ('accessories', 'Accessoires', 'الإكسسوارات'),
    ('home', 'Maison et décoration', 'المنزل والديكور'),
    ('beauty', 'Beauté et soins', 'الجمال والعناية'),
    ('wellness', 'Santé et bien-être', 'الصحة والعافية'),
    ('sports', 'Sport et loisirs', 'الرياضة والترفيه'),
    ('children', 'Bébé et enfants', 'الرضع والأطفال'),
    ('automotive', 'Automobile et moto', 'السيارات والدراجات النارية'),
    ('appliances', 'Électroménager', 'الأجهزة المنزلية'),
    ('electronics', 'Électronique', 'الإلكترونيات'),
    ('computing', 'Informatique', 'المعلوميات'),
    ('phones', 'Téléphonie', 'الهواتف'),
    ('jewellery', 'Bijoux et montres', 'المجوهرات والساعات'),
    ('books', 'Livres et papeterie', 'الكتب والقرطاسية'),
    ('other', 'Autre', 'أخرى');

ALTER TABLE stock_products
    ADD COLUMN IF NOT EXISTS category_id INT DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS next_variant_number INT UNSIGNED NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS catalogue_version INT UNSIGNED NOT NULL DEFAULT 0,
    ADD CONSTRAINT fk_stock_product_category FOREIGN KEY IF NOT EXISTS (category_id) REFERENCES stock_categories(id);

-- Preserve unmatched legacy wording. Only an exact category or an explicit alias receives an ID.
UPDATE stock_products p JOIN stock_categories c ON (
    TRIM(p.category) IN (c.label_fr, c.label_ar, CONCAT(c.label_fr, ' | ', c.label_ar))
    OR c.code = CASE
        WHEN TRIM(p.category) IN ('Vêtement', 'ملابس') THEN 'clothing'
        WHEN TRIM(p.category) IN ('Chaussure', 'أحذية') THEN 'footwear'
        WHEN TRIM(p.category) IN ('Accessoire', 'اكسسوارات', 'الإكسسوارات') THEN 'accessories'
        WHEN TRIM(p.category) IN ('Maison / Décoration', 'Maison/Décoration', 'Maison & Décoration') THEN 'home'
        WHEN TRIM(p.category) IN ('Beauté / Soins', 'Beauté/Soins', 'Beauté & Soins') THEN 'beauty'
        WHEN TRIM(p.category) IN ('Santé / Bien-être', 'Santé/Bien-être', 'Santé & Bien-être') THEN 'wellness'
        WHEN TRIM(p.category) IN ('Sport / Loisirs', 'Sport/Loisirs', 'Sport & Loisirs') THEN 'sports'
        WHEN TRIM(p.category) IN ('Bébé / Enfants', 'Bébé/Enfants', 'Bébé & Enfants') THEN 'children'
        WHEN TRIM(p.category) IN ('Automobile / Moto', 'Automobile/Moto', 'Automobile & Moto') THEN 'automotive'
        WHEN TRIM(p.category) IN ('Electroniques', 'الكترونيات', 'إلكترونيات') THEN 'electronics'
        WHEN TRIM(p.category) IN ('Téléphone', 'Téléphones', 'هواتف') THEN 'phones'
        WHEN TRIM(p.category) IN ('Bijoux / Montres', 'Bijoux/Montres', 'Bijoux & Montres') THEN 'jewellery'
        WHEN TRIM(p.category) IN ('Livres / Papeterie', 'Livres/Papeterie', 'Livres & Papeterie') THEN 'books'
        WHEN TRIM(p.category) IN ('Autres', 'اخرى') THEN 'other'
    END
)
SET p.category_id = c.id
WHERE p.category_id IS NULL;

ALTER TABLE stock_movements
    MODIFY COLUMN stock_id INT DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS product_id INT DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS quantity_before INT UNSIGNED DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS quantity_after INT UNSIGNED DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS quantity_bucket VARCHAR(16) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS status_before VARCHAR(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS status_after VARCHAR(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS details TEXT DEFAULT NULL,
    ADD INDEX IF NOT EXISTS idx_stock_movement_product (vendeur_id, product_id, id);

DELIMITER //
CREATE OR REPLACE TRIGGER stock_audit_hub_consumption AFTER UPDATE ON stock FOR EACH ROW
BEGIN
    IF OLD.quantites_disponibles > NEW.quantites_disponibles THEN
        INSERT INTO stock_movements (stock_id, vendeur_id, action, quantity, from_bucket, to_bucket, actor_role, actor_id,
            quantity_before, quantity_after, quantity_bucket, status_before, status_after)
        VALUES (NEW.id, NEW.vendeur_id, 'used', OLD.quantites_disponibles - NEW.quantites_disponibles, 'hub', 'parcel',
            IF(@vendor_view_admin_id IS NULL, COALESCE(@parcel_role, 'system'), 'admin'),
            COALESCE(@vendor_view_admin_id, @parcel_actor_id), OLD.quantites_disponibles, NEW.quantites_disponibles,
            'hub', OLD.statu, NEW.statu);
    END IF;
END//
DELIMITER ;

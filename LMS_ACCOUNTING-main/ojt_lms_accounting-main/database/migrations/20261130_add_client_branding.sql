ALTER TABLE clients
    ADD COLUMN brand_logo_path VARCHAR(255) DEFAULT NULL AFTER company_tin,
    ADD COLUMN brand_logo_shape VARCHAR(20) NOT NULL DEFAULT 'rounded' AFTER brand_logo_path,
    ADD COLUMN brand_logo_size SMALLINT UNSIGNED NOT NULL DEFAULT 40 AFTER brand_logo_shape;
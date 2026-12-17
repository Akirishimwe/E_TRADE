-- Additive upgrade for existing E-TRADE databases.
-- Run once after selecting the existing etrade database. No existing rows or tables are removed.

CREATE TABLE categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    description TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_categories_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_categories_user_name (user_id, name)
) ENGINE=InnoDB;

ALTER TABLE products
    ADD COLUMN category_id BIGINT UNSIGNED NULL AFTER user_id,
    ADD INDEX idx_products_category_id (category_id),
    ADD CONSTRAINT fk_products_category
        FOREIGN KEY (category_id) REFERENCES categories(id)
        ON UPDATE CASCADE ON DELETE RESTRICT;

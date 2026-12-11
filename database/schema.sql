CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    must_change_password TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(160) NOT NULL,
    slug VARCHAR(190) NOT NULL UNIQUE,
    brand VARCHAR(100) NOT NULL DEFAULT '',
    category VARCHAR(100) NOT NULL DEFAULT '',
    price DECIMAL(12, 2) NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'MRU',
    description TEXT NOT NULL,
    specifications JSON NOT NULL,
    image_url VARCHAR(2048) NOT NULL DEFAULT '',
    gallery_images JSON NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX products_category_idx (category),
    INDEX products_stock_idx (stock)
);

SET @gallery_images_column_exists = (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'products'
      AND COLUMN_NAME = 'gallery_images'
);
SET @gallery_images_migration = IF(
    @gallery_images_column_exists = 0,
    'ALTER TABLE products ADD COLUMN gallery_images JSON NULL AFTER image_url',
    'SELECT 1'
);
PREPARE add_gallery_images_column FROM @gallery_images_migration;
EXECUTE add_gallery_images_column;
DEALLOCATE PREPARE add_gallery_images_column;

INSERT INTO products (name, slug, brand, category, price, currency, description, specifications, image_url, stock)
VALUES
    ('ThinkPad E14', 'thinkpad-e14-sample', 'Lenovo', 'أعمال', 29900.00, 'MRU',
     'حاسوب عملي للاستخدام اليومي في العمل. السعر والمواصفات تجريبية، حدّثها قبل عرض المنتج.',
     JSON_OBJECT('المعالج', 'Intel Core i5', 'الذاكرة', '16 جيجابايت', 'التخزين', '512 جيجابايت SSD', 'الشاشة', '14 بوصة'),
     'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?auto=format&fit=crop&w=900&q=80', 4),
    ('Inspiron 15', 'inspiron-15-sample', 'Dell', 'استخدام يومي', 24900.00, 'MRU',
     'حاسوب متعدد الاستخدامات للدراسة والعمل والمهام اليومية. السعر والمواصفات تجريبية، حدّثها قبل عرض المنتج.',
     JSON_OBJECT('المعالج', 'Intel Core i5', 'الذاكرة', '8 جيجابايت', 'التخزين', '512 جيجابايت SSD', 'الشاشة', '15.6 بوصة'),
     'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=900&q=80', 6),
    ('ROG Zephyrus G14', 'rog-zephyrus-g14-sample', 'ASUS', 'ألعاب', 55900.00, 'MRU',
     'حاسوب محمول عالي الأداء للألعاب والأعمال الإبداعية. السعر والمواصفات تجريبية، حدّثها قبل عرض المنتج.',
     JSON_OBJECT('المعالج', 'AMD Ryzen 7', 'الذاكرة', '16 جيجابايت', 'التخزين', '1 تيرابايت SSD', 'بطاقة الرسومات', 'GeForce RTX'),
     'https://images.unsplash.com/photo-1603302576837-37561b2e2302?auto=format&fit=crop&w=900&q=80', 2),
    ('MacBook Air 13', 'macbook-air-13-sample', 'Apple', 'خفيف', 43900.00, 'MRU',
     'حاسوب خفيف للعمل والدراسة والتنقل. السعر والمواصفات تجريبية، حدّثها قبل عرض المنتج.',
     JSON_OBJECT('المعالج', 'Apple silicon', 'الذاكرة', '16 جيجابايت', 'التخزين', '512 جيجابايت SSD', 'الشاشة', '13 بوصة'),
     'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=900&q=80', 3)
ON DUPLICATE KEY UPDATE slug = VALUES(slug);

UPDATE products
SET
    price = CASE slug
        WHEN 'thinkpad-e14-sample' THEN 29900.00
        WHEN 'inspiron-15-sample' THEN 24900.00
        WHEN 'rog-zephyrus-g14-sample' THEN 55900.00
        WHEN 'macbook-air-13-sample' THEN 43900.00
    END,
    currency = 'MRU',
    category = CASE slug
        WHEN 'thinkpad-e14-sample' THEN 'أعمال'
        WHEN 'inspiron-15-sample' THEN 'استخدام يومي'
        WHEN 'rog-zephyrus-g14-sample' THEN 'ألعاب'
        WHEN 'macbook-air-13-sample' THEN 'خفيف'
    END,
    description = CASE slug
        WHEN 'thinkpad-e14-sample' THEN 'حاسوب عملي للاستخدام اليومي في العمل. السعر والمواصفات تجريبية، حدّثها قبل عرض المنتج.'
        WHEN 'inspiron-15-sample' THEN 'حاسوب متعدد الاستخدامات للدراسة والعمل والمهام اليومية. السعر والمواصفات تجريبية، حدّثها قبل عرض المنتج.'
        WHEN 'rog-zephyrus-g14-sample' THEN 'حاسوب محمول عالي الأداء للألعاب والأعمال الإبداعية. السعر والمواصفات تجريبية، حدّثها قبل عرض المنتج.'
        WHEN 'macbook-air-13-sample' THEN 'حاسوب خفيف للعمل والدراسة والتنقل. السعر والمواصفات تجريبية، حدّثها قبل عرض المنتج.'
    END
WHERE currency = 'USD'
  AND (
      (slug = 'thinkpad-e14-sample' AND price = 749.00 AND description = 'A dependable everyday business laptop. Replace this sample listing with your actual product details.')
      OR (slug = 'inspiron-15-sample' AND price = 629.00 AND description = 'A versatile laptop for study, work, and everyday browsing. Replace this sample listing with your actual product details.')
      OR (slug = 'rog-zephyrus-g14-sample' AND price = 1399.00 AND description = 'A compact performance laptop for gaming and creative work. Replace this sample listing with your actual product details.')
      OR (slug = 'macbook-air-13-sample' AND price = 1099.00 AND description = 'A lightweight laptop for work, school, and travel. Replace this sample listing with your actual product details.')
  );

UPDATE products SET currency = 'MRU' WHERE currency <> 'MRU';

UPDATE products
SET description = CASE slug
    WHEN 'thinkpad-e14-sample' THEN 'حاسوب عملي للاستخدام اليومي في العمل. السعر والمواصفات تجريبية، حدّثها قبل عرض المنتج.'
    WHEN 'inspiron-15-sample' THEN 'حاسوب متعدد الاستخدامات للدراسة والعمل والمهام اليومية. السعر والمواصفات تجريبية، حدّثها قبل عرض المنتج.'
    WHEN 'rog-zephyrus-g14-sample' THEN 'حاسوب محمول عالي الأداء للألعاب والأعمال الإبداعية. السعر والمواصفات تجريبية، حدّثها قبل عرض المنتج.'
    WHEN 'macbook-air-13-sample' THEN 'حاسوب خفيف للعمل والدراسة والتنقل. السعر والمواصفات تجريبية، حدّثها قبل عرض المنتج.'
END
WHERE slug IN ('thinkpad-e14-sample', 'inspiron-15-sample', 'rog-zephyrus-g14-sample', 'macbook-air-13-sample')
  AND description LIKE 'Ø%';

UPDATE products
SET category = CASE slug
    WHEN 'thinkpad-e14-sample' THEN 'أعمال'
    WHEN 'inspiron-15-sample' THEN 'استخدام يومي'
    WHEN 'rog-zephyrus-g14-sample' THEN 'ألعاب'
    WHEN 'macbook-air-13-sample' THEN 'خفيف'
END
WHERE slug IN ('thinkpad-e14-sample', 'inspiron-15-sample', 'rog-zephyrus-g14-sample', 'macbook-air-13-sample')
  AND category LIKE 'Ø%';

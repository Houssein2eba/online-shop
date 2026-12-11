CREATE TABLE IF NOT EXISTS products (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(160) NOT NULL,
    slug VARCHAR(190) NOT NULL UNIQUE,
    brand VARCHAR(100) NOT NULL DEFAULT '',
    category VARCHAR(100) NOT NULL DEFAULT '',
    price DECIMAL(12, 2) NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'USD',
    description TEXT NOT NULL,
    specifications JSON NOT NULL,
    image_url VARCHAR(2048) NOT NULL DEFAULT '',
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX products_category_idx (category),
    INDEX products_stock_idx (stock)
);

INSERT INTO products (name, slug, brand, category, price, currency, description, specifications, image_url, stock)
VALUES
    ('ThinkPad E14', 'thinkpad-e14-sample', 'Lenovo', 'Business', 749.00, 'USD',
     'A dependable everyday business laptop. Replace this sample listing with your actual product details.',
     JSON_OBJECT('Processor', 'Intel Core i5', 'Memory', '16 GB', 'Storage', '512 GB SSD', 'Display', '14 inch'),
     'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?auto=format&fit=crop&w=900&q=80', 4),
    ('Inspiron 15', 'inspiron-15-sample', 'Dell', 'Everyday', 629.00, 'USD',
     'A versatile laptop for study, work, and everyday browsing. Replace this sample listing with your actual product details.',
     JSON_OBJECT('Processor', 'Intel Core i5', 'Memory', '8 GB', 'Storage', '512 GB SSD', 'Display', '15.6 inch'),
     'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=900&q=80', 6),
    ('ROG Zephyrus G14', 'rog-zephyrus-g14-sample', 'ASUS', 'Gaming', 1399.00, 'USD',
     'A compact performance laptop for gaming and creative work. Replace this sample listing with your actual product details.',
     JSON_OBJECT('Processor', 'AMD Ryzen 7', 'Memory', '16 GB', 'Storage', '1 TB SSD', 'Graphics', 'GeForce RTX'),
     'https://images.unsplash.com/photo-1603302576837-37561b2e2302?auto=format&fit=crop&w=900&q=80', 2),
    ('MacBook Air 13', 'macbook-air-13-sample', 'Apple', 'Ultrabook', 1099.00, 'USD',
     'A lightweight laptop for work, school, and travel. Replace this sample listing with your actual product details.',
     JSON_OBJECT('Processor', 'Apple silicon', 'Memory', '16 GB', 'Storage', '512 GB SSD', 'Display', '13 inch'),
     'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=900&q=80', 3)
ON DUPLICATE KEY UPDATE slug = VALUES(slug);

-- ============================================================
-- PRISM Seed Data
-- Run this AFTER schema.sql to populate sample products
-- NOTE: Only run once. Running again will create duplicates.
-- ============================================================
USE prism_db;

INSERT INTO product (brand, model, price, image_url, specs, colour, capacity) VALUES
(
    'Apple',
    'iPhone 15 Pro',
    1599.00,
    'images/iphone16.png',
    '{"display":"6.1-inch Super Retina XDR","chip":"A17 Pro","camera":"48MP Main, 12MP Ultra Wide, 12MP 3x Telephoto","battery":"3274 mAh","os":"iOS 17"}',
    '["Black Titanium","White Titanium","Blue Titanium","Natural Titanium"]',
    '["128GB","256GB","512GB","1TB"]'
),
(
    'Apple',
    'iPhone 15',
    1149.00,
    'images/iphone16.png',
    '{"display":"6.1-inch Super Retina XDR","chip":"A16 Bionic","camera":"48MP Main, 12MP Ultra Wide","battery":"3227 mAh","os":"iOS 17"}',
    '["Black","Blue","Green","Yellow","Pink"]',
    '["128GB","256GB","512GB"]'
),
(
    'Samsung',
    'Galaxy S24 Ultra',
    1748.00,
    'images/galaxys25ultra.png',
    '{"display":"6.8-inch Dynamic AMOLED 2X","chip":"Snapdragon 8 Gen 3","camera":"200MP Main, 12MP Ultra Wide, 10MP 3x, 50MP 5x","battery":"5000 mAh","os":"Android 14"}',
    '["Titanium Black","Titanium Gray","Titanium Violet","Titanium Yellow"]',
    '["256GB","512GB","1TB"]'
),
(
    'Samsung',
    'Galaxy S24',
    1148.00,
    'images/galaxy_s25_black.png',
    '{"display":"6.2-inch Dynamic AMOLED 2X","chip":"Snapdragon 8 Gen 3","camera":"50MP Main, 12MP Ultra Wide, 10MP 3x Telephoto","battery":"4000 mAh","os":"Android 14"}',
    '["Onyx Black","Marble Gray","Cobalt Violet","Amber Yellow"]',
    '["128GB","256GB"]'
),
(
    'Google',
    'Pixel 8 Pro',
    1299.00,
    'images/xiaomi15tpro.png',
    '{"display":"6.7-inch LTPO OLED","chip":"Google Tensor G3","camera":"50MP Main, 48MP Ultra Wide, 48MP 5x Telephoto","battery":"5050 mAh","os":"Android 14"}',
    '["Obsidian","Porcelain","Bay","Hazel"]',
    '["128GB","256GB","1TB"]'
),
(
    'Google',
    'Pixel 8',
    999.00,
    'images/xiaomi15tpro.png',
    '{"display":"6.2-inch OLED","chip":"Google Tensor G3","camera":"50MP Main, 12MP Ultra Wide","battery":"4575 mAh","os":"Android 14"}',
    '["Obsidian","Hazel","Rose"]',
    '["128GB","256GB"]'
),
(
    'OnePlus',
    '12',
    1099.00,
    'images/galaxy_zfold_6.png',
    '{"display":"6.82-inch LTPO AMOLED","chip":"Snapdragon 8 Gen 3","camera":"50MP Main, 48MP Ultra Wide, 64MP 3x Telephoto","battery":"5400 mAh","os":"Android 14"}',
    '["Silky Black","Flowy Emerald"]',
    '["256GB","512GB"]'
),
(
    'Xiaomi',
    '14 Ultra',
    1699.00,
    'images/xiaomi15tpro.png',
    '{"display":"6.73-inch LTPO AMOLED","chip":"Snapdragon 8 Gen 3","camera":"50MP Main, 50MP Ultra Wide, 50MP 3.2x, 50MP 5x Periscope","battery":"5000 mAh","os":"Android 14"}',
    '["Black","White"]',
    '["256GB","512GB"]'
);


-- ============================================================
-- Default admin user (password: Test1234)
-- Run once only. Will error if email already exists.
-- ============================================================
INSERT INTO users (first_name, last_name, email, password, role)
VALUES (
    'Admin',
    'User',
    'admin@example.com',
    '$2y$10$ELtrcx3gqksd/vjLMA0ItuG/Tv0O/fINmh/QQcRusishAH5ASA1S6',
    'admin'
);

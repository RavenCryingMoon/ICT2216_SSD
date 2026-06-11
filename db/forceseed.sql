-- ============================================================
-- PRISM Seed Data
-- Run this AFTER schema.sql to populate sample products
-- NOTE: Only run once. Running again will create duplicates.
-- ============================================================
USE prism_db;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE user_2fa_backup_codes;
TRUNCATE TABLE user_2fa;
TRUNCATE TABLE survey_responses;
TRUNCATE TABLE reviews;
TRUNCATE TABLE forum_replies;
TRUNCATE TABLE forum_posts;
TRUNCATE TABLE order_details;
TRUNCATE TABLE orders;
TRUNCATE TABLE payments;
TRUNCATE TABLE cart_items;
TRUNCATE TABLE cart;
TRUNCATE TABLE product;
TRUNCATE TABLE addresses;
TRUNCATE TABLE users;
SET FOREIGN_KEY_CHECKS = 1;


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
-- Mock Users (password for all: Test1234)
-- ============================================================
INSERT IGNORE INTO users (first_name, last_name, email, password, role) VALUES 
('Admin', 'User', 'admin@example.com', '$2y$10$ELtrcx3gqksd/vjLMA0ItuG/Tv0O/fINmh/QQcRusishAH5ASA1S6', 'admin'),
('Jane', 'Doe', 'jane@example.com', '$2y$10$ELtrcx3gqksd/vjLMA0ItuG/Tv0O/fINmh/QQcRusishAH5ASA1S6', 'user'),
('John', 'Smith', 'john@example.com', '$2y$10$ELtrcx3gqksd/vjLMA0ItuG/Tv0O/fINmh/QQcRusishAH5ASA1S6', 'user'),
('Sarah', 'Tech', 'sarah@example.com', '$2y$10$ELtrcx3gqksd/vjLMA0ItuG/Tv0O/fINmh/QQcRusishAH5ASA1S6', 'user');

-- ============================================================
-- Mock Forum Posts & Replies
-- ============================================================
INSERT INTO forum_posts (user_id, category, title, body, created_at) VALUES
((SELECT user_id FROM users WHERE email='jane@example.com'), 'Camera Labs', 'Galaxy S24 Ultra vs iPhone 16 Pro Camera Test', 'I took both phones on a hiking trip. The 5x periscope on the Samsung is unmatched for wildlife, but the iPhone video is still so much smoother. What do you all think?', DATE_SUB(NOW(), INTERVAL 2 DAY)),
((SELECT user_id FROM users WHERE email='john@example.com'), 'Battery and Performance', 'Battery drain after latest Android update', 'Anyone else noticing weird battery drain on the Pixel 8 Pro since the last patch? Mine drops 15% overnight now.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
((SELECT user_id FROM users WHERE email='sarah@example.com'), 'Everyday Essentials', 'Best durable case for construction workers?', 'Need something that can survive a 10ft drop onto concrete. OtterBox or UAG?', DATE_SUB(NOW(), INTERVAL 10 DAY));

INSERT INTO forum_replies (post_id, user_id, body, created_at) VALUES
((SELECT post_id FROM forum_posts WHERE title LIKE 'Galaxy S24%'), (SELECT user_id FROM users WHERE email='john@example.com'), 'I agree! The zoom is crazy good. But I stick to iPhone for my vlog.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
((SELECT post_id FROM forum_posts WHERE title LIKE 'Battery drain%'), (SELECT user_id FROM users WHERE email='jane@example.com'), 'Try clearing the cache for Google Play Services. Fixed it for me.', DATE_SUB(NOW(), INTERVAL 4 DAY));

-- ============================================================
-- Mock Reviews
-- ============================================================
INSERT INTO reviews (user_id, product_id, rating, title, body, created_at) VALUES
((SELECT user_id FROM users WHERE email='jane@example.com'), (SELECT product_id FROM product WHERE model='Galaxy S24 Ultra' LIMIT 1), 5, 'Absolute beast of a phone', 'The battery life is amazing and the camera zoom lets me take moon shots. Highly recommend!', DATE_SUB(NOW(), INTERVAL 3 DAY)),
((SELECT user_id FROM users WHERE email='john@example.com'), (SELECT product_id FROM product WHERE model='iPhone 15 Pro' LIMIT 1), 4, 'Great ecosystem', 'Upgraded from an older iPhone. The titanium feels super light. Just wish it charged faster.', DATE_SUB(NOW(), INTERVAL 7 DAY));

-- ============================================================
-- Mock Survey Responses
-- ============================================================
INSERT INTO survey_responses (user_id, usage_type, budget, priority, os_preference, headline, suggestions) VALUES
((SELECT user_id FROM users WHERE email='jane@example.com'), 'Power User', '$1000+', 'Camera', 'Android', 'You need a flagship Android', '{"device": "Galaxy S24 Ultra", "reason": "Best camera"}'),
((SELECT user_id FROM users WHERE email='john@example.com'), 'Casual', '$500-$800', 'Battery', 'iOS', 'Stick to the basics', '{"device": "iPhone 15", "reason": "Reliable"}');


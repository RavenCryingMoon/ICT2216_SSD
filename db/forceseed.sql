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
INSERT INTO forum_posts (public_id, user_id, category, title, body, created_at) VALUES
(MD5(UUID()), (SELECT user_id FROM users WHERE email='jane@example.com'), 'Camera Labs', 'Galaxy S24 Ultra vs iPhone 16 Pro Camera Test', 'I took both phones on a hiking trip. The 5x periscope on the Samsung is unmatched for wildlife, but the iPhone video is still so much smoother. What do you all think?', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(MD5(UUID()), (SELECT user_id FROM users WHERE email='john@example.com'), 'Battery and Performance', 'Battery drain after latest Android update', 'Anyone else noticing weird battery drain on the Pixel 8 Pro since the last patch? Mine drops 15% overnight now.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(MD5(UUID()), (SELECT user_id FROM users WHERE email='sarah@example.com'), 'Everyday Essentials', 'Best durable case for construction workers?', 'Need something that can survive a 10ft drop onto concrete. OtterBox or UAG?', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(MD5(UUID()), (SELECT user_id FROM users WHERE email='sarah@example.com'), 'Creators and Productivity', 'Best phone for YouTube content creators in 2024?', 'I make travel vlogs and I''m torn between the iPhone 15 Pro and the Galaxy S24 Ultra. The iPhone has ProRes video but Samsung has more zoom range. Any fellow creators have a strong opinion?', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(MD5(UUID()), (SELECT user_id FROM users WHERE email='jane@example.com'), 'General', 'iPhone vs Android — which ecosystem is truly worth it?', 'I''ve been on Android for 6 years and thinking of switching to iPhone mainly for the iMessage integration with my family. Is the ecosystem lock-in worth it or is it overrated?', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(MD5(UUID()), (SELECT user_id FROM users WHERE email='john@example.com'), 'Camera Labs', 'Night mode shootout: Pixel 8 Pro vs iPhone 15 Pro', 'Took both phones to a dimly lit night market last weekend. The Pixel''s computational photography blew me away — the colours looked almost daylight. iPhone was more natural but noticeably darker. Which do you prefer?', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(MD5(UUID()), (SELECT user_id FROM users WHERE email='admin@example.com'), 'Battery and Performance', 'Does fast charging degrade battery faster over time?', 'I''ve been using 65W charging on my OnePlus 12 daily for 8 months and I''m starting to worry about long-term health. Anyone have data or experience with this? Thinking of switching to 30W overnight charging.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(MD5(UUID()), (SELECT user_id FROM users WHERE email='admin@example.com'), 'Creators and Productivity', 'Using your phone for podcast recording — tips and tricks', 'I''ve been recording a weekly podcast entirely on my Pixel 8 Pro using a clip-on lav mic. The audio quality with the right app (I use Dolby On) is surprisingly broadcast-ready. Anyone else doing mobile-only production?', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(MD5(UUID()), (SELECT user_id FROM users WHERE email='sarah@example.com'), 'Everyday Essentials', 'Screen protector recommendations — glass vs film?', 'Just cracked my third glass screen protector in a year. Thinking of switching to a matte film protector for better grip. Do you guys swear by tempered glass or is film actually better for everyday use?', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(MD5(UUID()), (SELECT user_id FROM users WHERE email='jane@example.com'), 'General', 'Is 256GB enough storage in 2024?', 'With 4K video, RAW photos and all my apps, I''m constantly managing storage on my 256GB iPhone. Regretting not going 512GB. Do you think 256 is still sufficient or has it become the new 64?', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO forum_replies (post_id, user_id, body, created_at) VALUES
((SELECT post_id FROM forum_posts WHERE title LIKE 'Galaxy S24 Ultra vs%'), (SELECT user_id FROM users WHERE email='john@example.com'), 'I agree! The zoom is crazy good. But I stick to iPhone for my vlog.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
((SELECT post_id FROM forum_posts WHERE title LIKE 'Galaxy S24 Ultra vs%'), (SELECT user_id FROM users WHERE email='sarah@example.com'), 'The stabilisation on the S24 Ultra is actually really solid now after the latest update. Did you try Action Mode?', DATE_SUB(NOW(), INTERVAL 18 HOUR)),
((SELECT post_id FROM forum_posts WHERE title LIKE 'Battery drain after%'), (SELECT user_id FROM users WHERE email='jane@example.com'), 'Try clearing the cache for Google Play Services. Fixed it for me.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
((SELECT post_id FROM forum_posts WHERE title LIKE 'Battery drain after%'), (SELECT user_id FROM users WHERE email='admin@example.com'), 'Google pushed a fix in the subsequent patch. Make sure you''re on the latest build — it sorted out the overnight drain completely.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
((SELECT post_id FROM forum_posts WHERE title LIKE 'Best durable case%'), (SELECT user_id FROM users WHERE email='jane@example.com'), 'UAG Monarch all the way — survived a fall off a scissor lift at my site. Nothing else comes close.', DATE_SUB(NOW(), INTERVAL 9 DAY)),
((SELECT post_id FROM forum_posts WHERE title LIKE 'Best durable case%'), (SELECT user_id FROM users WHERE email='john@example.com'), 'Also check out the Pelican Protector series. MIL-SPEC rated and surprisingly slim for the protection level.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
((SELECT post_id FROM forum_posts WHERE title LIKE 'Best phone for YouTube%'), (SELECT user_id FROM users WHERE email='jane@example.com'), 'If log footage and colour grading is your thing, the iPhone ProRes pipeline into DaVinci is unbeatable. But if you want everything SOOC, Samsung is more fun.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
((SELECT post_id FROM forum_posts WHERE title LIKE 'Best phone for YouTube%'), (SELECT user_id FROM users WHERE email='admin@example.com'), 'I''d add the Pixel 8 Pro to that conversation — the Video Boost feature on the Pro model does on-device HDR that looks cinematic with zero effort.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
((SELECT post_id FROM forum_posts WHERE title LIKE 'iPhone vs Android%'), (SELECT user_id FROM users WHERE email='john@example.com'), 'The ecosystem is real but it''s also a trap. Once you''re in, leaving is painful. Make sure you actually use Apple services before committing.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
((SELECT post_id FROM forum_posts WHERE title LIKE 'iPhone vs Android%'), (SELECT user_id FROM users WHERE email='sarah@example.com'), 'Switched from Samsung to iPhone 2 years ago purely for FaceTime with family. Haven''t looked back. The quality-of-life stuff like Handoff and AirDrop is genuinely useful day to day.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
((SELECT post_id FROM forum_posts WHERE title LIKE 'Night mode shootout%'), (SELECT user_id FROM users WHERE email='sarah@example.com'), 'The Pixel absolutely dominates low-light stills. But if you shoot moving subjects at night the iPhone handles motion blur far better.', DATE_SUB(NOW(), INTERVAL 13 DAY)),
((SELECT post_id FROM forum_posts WHERE title LIKE 'Does fast charging degrade%'), (SELECT user_id FROM users WHERE email='jane@example.com'), 'There''s research suggesting charging above 80% and high heat do more damage than charge speed. Try setting a charge limit to 80% in settings — OnePlus has this built in.', DATE_SUB(NOW(), INTERVAL 7 DAY)),
((SELECT post_id FROM forum_posts WHERE title LIKE 'Using your phone for podcast%'), (SELECT user_id FROM users WHERE email='sarah@example.com'), 'I use my iPhone with a Rode Wireless GO II and it''s phenomenal. The built-in mics are surprisingly decent for interviews though.', DATE_SUB(NOW(), INTERVAL 19 DAY)),
((SELECT post_id FROM forum_posts WHERE title LIKE 'Screen protector%'), (SELECT user_id FROM users WHERE email='john@example.com'), 'Switched to ZAGG InvisibleShield film last year and honestly it feels better than glass — better grip and no shatter risk.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
((SELECT post_id FROM forum_posts WHERE title LIKE 'Is 256GB enough%'), (SELECT user_id FROM users WHERE email='admin@example.com'), '256 is fine if you offload to iCloud or Google Photos regularly. If you shoot RAW+ProRes locally, start at 512.', DATE_SUB(NOW(), INTERVAL 12 HOUR));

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


-- Ruu Arts Non-Destructive Content Seeder (phpMyAdmin Ready — Optional Initial Showcase Data)
--
-- Behavior:
-- - NEVER includes administrator credentials (use admin/setup.php with SETUP_TOKEN).
-- - NEVER overwrites existing studio settings, blog articles, store products, or portfolio works.
-- - Safe to skip if you prefer adding all catalog items manually via the Admin Panel.

SET NAMES utf8mb4;

-- 1. Seed Default Studio Settings (preserves existing modified keys)
INSERT IGNORE INTO `studio_settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
('site_title', 'Ruu Arts — Fine Art Photography & Visual Arts', 'general'),
('artist_name', 'Janaka Chathuranga', 'general'),
('contact_email', 'janakachathuranga1122@gmail.com', 'general'),
('contact_phone', '+94 71 399 1194', 'general'),
('studio_location', 'Colombo, Sri Lanka', 'general'),
('social_youtube', 'https://www.youtube.com/@JanakaChathuranga-i1o7z', 'general'),
('social_instagram', 'https://www.instagram.com/janakachathuranga1122', 'general'),
('social_facebook', 'https://www.facebook.com/profile.php?id=100080649726244', 'general'),
('social_linkedin', 'https://www.linkedin.com/in/janaka-chathuranga-8a8b1323b', 'general'),
('social_behance', 'https://www.behance.net/janakachathur3', 'general'),
('social_adobestock', 'https://stock.adobe.com/lk/contributor/213615641/Janaka', 'general'),
('social_shutterstock', 'https://www.shutterstock.com/g/Ruu%2BArts%2BGraphic', 'general'),
('social_dreamstime', 'https://www.dreamstime.com/janakachathurang_info', 'general'),
('currency_code', 'USD', 'general'),
('currency_symbol', '$', 'general');

-- 2. Seed Core Blog Articles (preserves existing slugs)
INSERT IGNORE INTO `blog_articles` (`chapter`, `category`, `title`, `slug`, `excerpt`, `cover_image`, `external_link`, `status`, `published_date`) VALUES
('CHAPTER 01', 'STUDIO LIGHTING', 'Mastering the Photographic Studio', 'mastering-the-photographic-studio', 'An Essential Guide to Lighting Hardware, Modifiers, and Studio Ergonomics.', 'assets/blog-post-01.jpg', 'https://ruuart.blogspot.com/2026/10/mastering-photographic-studio.html', 'published', '2026-10-03'),
('CHAPTER 02', 'OPTICAL TECHNIQUES', 'Mastering High Dynamic Range (HDR) Photography', 'mastering-high-dynamic-range-hdr', 'A Professional Guide to Physics, Technique, and Post-Processing.', 'assets/blog-post-02.jpg', 'https://ruuart.blogspot.com/2026/10/mastering-high-dynamic-range-hdr.html', 'published', '2026-10-03'),
('CHAPTER 03', 'KINETIC PHYSICS', 'The Science, Art, and Temporal Reality of Stroboscopic Photography', 'science-art-stroboscopic-photography', 'Capturing the Poetry of High-Speed Multi-Flash Photography & Movement Science.', 'assets/blog-post-03.jpg', 'https://ruuart.blogspot.com/2026/10/the-science-art-and-temporal-reality-of.html', 'published', '2026-10-03');

-- 3. Seed Core Store Products (preserves existing slugs)
INSERT IGNORE INTO `store_products` (`title`, `slug`, `category`, `price`, `description`, `primary_image`, `gallery_images`, `available_sizes`) VALUES
('Curated Wall Art Archival Prints', 'wall-arts-archival-prints', 'wall-arts', 140.00, 'Museum-grade limited edition archival photographic prints produced on heavy cotton rag paper.', 'assets/store/WALL ARTS/Context 1, 20_ x 16_ (Horizontal).jpg', '["assets/store/WALL ARTS/Context 1, 20_ x 16_ (Horizontal).jpg","assets/store/WALL ARTS/Context 2, 30_ x 20_ (Horizontal).jpg","assets/store/WALL ARTS/Context, 11_ x 14_, Black.jpg","assets/store/WALL ARTS/Front, 10_ x 8_ (Horizontal), White, 1.25_.jpg","assets/store/WALL ARTS/Front, 11_ x 14_, Black.jpg"]', '["10\u2033 \u00d7 8\u2033","11\u2033 \u00d7 14\u2033","20\u2033 \u00d7 16\u2033","30\u2033 \u00d7 20\u2033"]'),
('Graphic Apparel & Artistic T-Shirts', 'graphic-apparel-collection', 'apparel', 38.00, 'Premium heavy-cotton graphic apparel featuring monochrome fine art and typographic compositions.', 'assets/store/GRAPHIC APPAREL/1a0ecbe0be8.jpg', '["assets/store/GRAPHIC APPAREL/1a0ecbe0be8.jpg","assets/store/GRAPHIC APPAREL/102047.jpg","assets/store/GRAPHIC APPAREL/102049.jpg","assets/store/GRAPHIC APPAREL/1a0ecbe0be8 (3).jpg"]', '["S","M","L","XL","2XL"]'),
('Impact Resistant Tough Cases', 'tech-accessories-tough-cases', 'tech', 28.00, 'Dual-layer protective phone cases printed with high-resolution photographic motifs.', 'assets/store/TECH ACCESSORIES/tough-cases (1).jpg', '["assets/store/TECH ACCESSORIES/tough-cases (1).jpg","assets/store/TECH ACCESSORIES/tough-cases (2).jpg","assets/store/TECH ACCESSORIES/tough-cases (3).jpg"]', '["iPhone 15 / 16 Series","Samsung Galaxy S24 Series","Google Pixel 8 / 9"]'),
('Bold Piano Keys Ceramic Mug (11oz)', 'drinkware-piano-keys-mug', 'drinkware', 22.00, 'High-gloss ceramic mug featuring bold monochrome piano keys and musical contrast design.', 'assets/store/DRINKWARE & MUGS/Context 1, 11oz.jpg', '["assets/store/DRINKWARE & MUGS/Context 1, 11oz.jpg","assets/store/DRINKWARE & MUGS/bold-black-piano-keys-mug-musical-coffee-tea-cup (1).jpg","assets/store/DRINKWARE & MUGS/Context 2, 11oz.jpg"]', '["11oz Standard","15oz Grande"]'),
('Artisanal Scented Soy Candle & Bottles', 'bottle-designs-candle', 'bottles', 32.00, 'Curated soy candle and artisanal amber bottle design evoking warm hearthside ambiance.', 'assets/store/BOTTLE DESIGNS/Context 1, Christmas Warmth.jpg', '["assets/store/BOTTLE DESIGNS/Context 1, Christmas Warmth.jpg","assets/store/BOTTLE DESIGNS/Context 2, Christmas Warmth.jpg","assets/store/BOTTLE DESIGNS/Context 3, Christmas Warmth.jpg"]', '["9oz Amber Glass"]'),
('Architectural Hardcover Journal & Stationery', 'stationery-hardcover-journal', 'stationery', 26.00, 'Matte-finish hardcover notebooks and journals for artists, designers, and creative thinkers.', 'assets/store/STATIONERY & BOOKS/Cover.jpg', '["assets/store/STATIONERY & BOOKS/Cover.jpg","assets/store/STATIONERY & BOOKS/Context.jpg","assets/store/STATIONERY & BOOKS/Back.jpg"]', '["A5 Ruled","A5 Blank Sketch"]');

-- 4. Seed Initial Portfolio Showcase ONLY if `portfolio_items` is currently empty
INSERT INTO `portfolio_items` (`title`, `category`, `image_path`, `is_featured`, `sort_order`)
SELECT * FROM (
    SELECT 'Fine Art Study 01' AS title, 'fineart' AS category, 'assets/portfolio/fineart-01.jpg' AS image_path, 1 AS is_featured, 1 AS sort_order
    UNION ALL SELECT 'Fine Art Study 02', 'fineart', 'assets/portfolio/fineart-02.jpg', 1, 2
    UNION ALL SELECT 'Fine Art Study 03', 'fineart', 'assets/portfolio/fineart-03.jpg', 1, 3
    UNION ALL SELECT 'Basilica Nave Architecture', 'arch', 'assets/portfolio/arch-01.jpg', 1, 4
    UNION ALL SELECT 'Gothic Facade Study', 'arch', 'assets/portfolio/arch-02.jpg', 1, 5
    UNION ALL SELECT 'Sacred Geometric Columns', 'arch', 'assets/portfolio/arch-03.jpg', 1, 6
    UNION ALL SELECT 'Heirloom Firewood Pot', 'food', 'assets/portfolio/food-01.jpg', 0, 7
    UNION ALL SELECT 'Artisanal Clay Convection', 'food', 'assets/portfolio/food-02.jpg', 0, 8
    UNION ALL SELECT 'Spiced Hearth Vapor', 'food', 'assets/portfolio/food-03.jpg', 0, 9
    UNION ALL SELECT 'Character Study I', 'portrait', 'assets/portfolio/portrait-01.jpg', 0, 10
    UNION ALL SELECT 'Cinematic Portrait II', 'portrait', 'assets/portfolio/portrait-02.jpg', 0, 11
    UNION ALL SELECT 'Monochrome Profile III', 'portrait', 'assets/portfolio/portrait-03.jpg', 0, 12
    UNION ALL SELECT 'Wedding Elegance 01', 'wedding', 'assets/portfolio/wedding-01.jpg', 0, 13
    UNION ALL SELECT 'Ceremonial Story 03', 'wedding', 'assets/portfolio/wedding-03.jpg', 0, 14
    UNION ALL SELECT 'High Velocity Action 01', 'sport', 'assets/portfolio/sport-01.jpg', 0, 15
    UNION ALL SELECT 'Dynamic Athletics 02', 'sport', 'assets/portfolio/sport-02.jpg', 0, 16
    UNION ALL SELECT 'Studio Lighting Master 01', 'studio', 'assets/portfolio/studio-01.jpg', 0, 17
    UNION ALL SELECT 'Chiaroscuro Silhouette 02', 'studio', 'assets/portfolio/studio-02.jpg', 0, 18
    UNION ALL SELECT 'Luxury Commercial Capture 01', 'product', 'assets/portfolio/product-01.jpg', 0, 19
    UNION ALL SELECT 'Minimalist Optics 02', 'product', 'assets/portfolio/product-02.jpg', 0, 20
    UNION ALL SELECT 'Digital Stock Archive 01', 'stock', 'assets/portfolio/stock-01.jpg', 0, 21
    UNION ALL SELECT 'Urban Atmosphere 02', 'stock', 'assets/portfolio/stock-02.jpg', 0, 22
) AS initial_portfolio
WHERE NOT EXISTS (SELECT 1 FROM `portfolio_items` LIMIT 1);

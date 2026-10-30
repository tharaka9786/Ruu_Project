<?php
/**
 * Database Initializer & Seeder for Ruu Arts
 */

require_once __DIR__ . '/../config/db.php';

try {
    echo "Connecting to MySQL server...\n";
    $pdo = getDbConnection();
    echo "Connected successfully to " . DB_NAME . "\n";

    // 1. Run Schema
    $sql = file_get_contents(__DIR__ . '/schema.sql');
    // Split into individual statements
    $queries = array_filter(array_map('trim', explode(';', $sql)));
    foreach ($queries as $query) {
        if (!empty($query)) {
            $pdo->exec($query);
        }
    }
    echo "Schema tables initialized successfully.\n";

    // 2. Seed Default Admin User
    $adminCheck = $pdo->prepare("SELECT id FROM admin_users WHERE username = ? OR email = ?");
    $adminCheck->execute(['admin', 'janakachathuranga1122@gmail.com']);
    $existingAdmin = $adminCheck->fetch();

    if (!$existingAdmin) {
        $defaultPassword = 'RuuArts@2026!';
        $hash = password_hash($defaultPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $pdo->prepare("INSERT INTO admin_users (username, email, password_hash, full_name, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['admin', 'janakachathuranga1122@gmail.com', $hash, 'Janaka Chathuranga', 'admin']);
        echo "Created initial admin user: 'admin' (Password: $defaultPassword)\n";
    } else {
        echo "Admin user already exists.\n";
    }

    // 3. Seed Default Studio Settings
    $defaultSettings = [
        'site_title'         => 'Ruu Arts — Fine Art Photography & Visual Arts',
        'artist_name'        => 'Janaka Chathuranga',
        'contact_email'      => 'janakachathuranga1122@gmail.com',
        'contact_phone'      => '+94 71 399 1194',
        'studio_location'    => 'Colombo, Sri Lanka',
        'social_youtube'     => 'https://www.youtube.com/@JanakaChathuranga-i1o7z',
        'social_instagram'   => 'https://www.instagram.com/janakachathuranga1122',
        'social_facebook'    => 'https://www.facebook.com/profile.php?id=100080649726244',
        'social_linkedin'    => 'https://www.linkedin.com/in/janaka-chathuranga-8a8b1323b',
        'social_behance'     => 'https://www.behance.net/janakachathur3',
        'social_adobestock'  => 'https://stock.adobe.com/lk/contributor/213615641/Janaka',
        'social_shutterstock'=> 'https://www.shutterstock.com/g/Ruu%2BArts%2BGraphic',
        'social_dreamstime'  => 'https://www.dreamstime.com/janakachathurang_info',
        'currency_code'      => 'USD',
        'currency_symbol'    => '$'
    ];

    $settingStmt = $pdo->prepare("INSERT INTO studio_settings (setting_key, setting_value, setting_group) VALUES (?, ?, 'general') ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    foreach ($defaultSettings as $k => $v) {
        $settingStmt->execute([$k, $v]);
    }
    echo "Default studio settings seeded.\n";

    // 4. Seed Default Blog Articles
    $blogCount = $pdo->query("SELECT COUNT(*) FROM blog_articles")->fetchColumn();
    if ($blogCount == 0) {
        $articles = [
            [
                'chapter' => 'CHAPTER 01',
                'category' => 'STUDIO LIGHTING',
                'title' => 'Mastering the Photographic Studio',
                'slug' => 'mastering-the-photographic-studio',
                'excerpt' => 'An Essential Guide to Lighting Hardware, Modifiers, and Studio Ergonomics.',
                'cover_image' => 'assets/blog-post-01.jpg',
                'external_link' => 'https://ruuart.blogspot.com/2026/10/mastering-photographic-studio.html',
                'published_date' => '2026-10-03'
            ],
            [
                'chapter' => 'CHAPTER 02',
                'category' => 'OPTICAL TECHNIQUES',
                'title' => 'Mastering High Dynamic Range (HDR) Photography',
                'slug' => 'mastering-high-dynamic-range-hdr',
                'excerpt' => 'A Professional Guide to Physics, Technique, and Post-Processing.',
                'cover_image' => 'assets/blog-post-02.jpg',
                'external_link' => 'https://ruuart.blogspot.com/2026/10/mastering-high-dynamic-range-hdr.html',
                'published_date' => '2026-10-03'
            ],
            [
                'chapter' => 'CHAPTER 03',
                'category' => 'KINETIC PHYSICS',
                'title' => 'The Science, Art, and Temporal Reality of Stroboscopic Photography',
                'slug' => 'science-art-stroboscopic-photography',
                'excerpt' => 'Capturing the Poetry of High-Speed Multi-Flash Photography & Movement Science.',
                'cover_image' => 'assets/blog-post-03.jpg',
                'external_link' => 'https://ruuart.blogspot.com/2026/10/the-science-art-and-temporal-reality-of.html',
                'published_date' => '2026-10-03'
            ]
        ];

        $artStmt = $pdo->prepare("INSERT INTO blog_articles (chapter, category, title, slug, excerpt, cover_image, external_link, published_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($articles as $art) {
            $artStmt->execute([
                $art['chapter'],
                $art['category'],
                $art['title'],
                $art['slug'],
                $art['excerpt'],
                $art['cover_image'],
                $art['external_link'],
                $art['published_date']
            ]);
        }
        echo "Seeded 3 core blog articles.\n";
    }

    // 5. Seed Core Store Products
    $prodCount = $pdo->query("SELECT COUNT(*) FROM store_products")->fetchColumn();
    if ($prodCount == 0) {
        $products = [
            [
                'title' => 'Curated Wall Art Archival Prints',
                'slug' => 'wall-arts-archival-prints',
                'category' => 'wall-arts',
                'price' => 140.00,
                'description' => 'Museum-grade limited edition archival photographic prints produced on heavy cotton rag paper.',
                'primary_image' => 'assets/store/WALL ARTS/Context 1, 20_ x 16_ (Horizontal).jpg',
                'gallery_images' => json_encode([
                    'assets/store/WALL ARTS/Context 1, 20_ x 16_ (Horizontal).jpg',
                    'assets/store/WALL ARTS/Context 2, 30_ x 20_ (Horizontal).jpg',
                    'assets/store/WALL ARTS/Context, 11_ x 14_, Black.jpg',
                    'assets/store/WALL ARTS/Front, 10_ x 8_ (Horizontal), White, 1.25_.jpg',
                    'assets/store/WALL ARTS/Front, 11_ x 14_, Black.jpg'
                ]),
                'available_sizes' => json_encode(['10″ × 8″', '11″ × 14″', '20″ × 16″', '30″ × 20″'])
            ],
            [
                'title' => 'Graphic Apparel & Artistic T-Shirts',
                'slug' => 'graphic-apparel-collection',
                'category' => 'apparel',
                'price' => 38.00,
                'description' => 'Premium heavy-cotton graphic apparel featuring monochrome fine art and typographic compositions.',
                'primary_image' => 'assets/store/GRAPHIC APPAREL/1a0ecbe0be8.jpg',
                'gallery_images' => json_encode([
                    'assets/store/GRAPHIC APPAREL/1a0ecbe0be8.jpg',
                    'assets/store/GRAPHIC APPAREL/102047.jpg',
                    'assets/store/GRAPHIC APPAREL/102049.jpg',
                    'assets/store/GRAPHIC APPAREL/1a0ecbe0be8 (3).jpg'
                ]),
                'available_sizes' => json_encode(['S', 'M', 'L', 'XL', '2XL'])
            ],
            [
                'title' => 'Impact Resistant Tough Cases',
                'slug' => 'tech-accessories-tough-cases',
                'category' => 'tech',
                'price' => 28.00,
                'description' => 'Dual-layer protective phone cases printed with high-resolution photographic motifs.',
                'primary_image' => 'assets/store/TECH ACCESSORIES/tough-cases (1).jpg',
                'gallery_images' => json_encode([
                    'assets/store/TECH ACCESSORIES/tough-cases (1).jpg',
                    'assets/store/TECH ACCESSORIES/tough-cases (2).jpg',
                    'assets/store/TECH ACCESSORIES/tough-cases (3).jpg'
                ]),
                'available_sizes' => json_encode(['iPhone 15 / 16 Series', 'Samsung Galaxy S24 Series', 'Google Pixel 8 / 9'])
            ],
            [
                'title' => 'Bold Piano Keys Ceramic Mug (11oz)',
                'slug' => 'drinkware-piano-keys-mug',
                'category' => 'drinkware',
                'price' => 22.00,
                'description' => 'High-gloss ceramic mug featuring bold monochrome piano keys and musical contrast design.',
                'primary_image' => 'assets/store/DRINKWARE & MUGS/Context 1, 11oz.jpg',
                'gallery_images' => json_encode([
                    'assets/store/DRINKWARE & MUGS/Context 1, 11oz.jpg',
                    'assets/store/DRINKWARE & MUGS/bold-black-piano-keys-mug-musical-coffee-tea-cup (1).jpg',
                    'assets/store/DRINKWARE & MUGS/Context 2, 11oz.jpg'
                ]),
                'available_sizes' => json_encode(['11oz Standard', '15oz Grande'])
            ],
            [
                'title' => 'Artisanal Scented Soy Candle & Bottles',
                'slug' => 'bottle-designs-candle',
                'category' => 'bottles',
                'price' => 32.00,
                'description' => 'Curated soy candle and artisanal amber bottle design evoking warm hearthside ambiance.',
                'primary_image' => 'assets/store/BOTTLE DESIGNS/Context 1, Christmas Warmth.jpg',
                'gallery_images' => json_encode([
                    'assets/store/BOTTLE DESIGNS/Context 1, Christmas Warmth.jpg',
                    'assets/store/BOTTLE DESIGNS/Context 2, Christmas Warmth.jpg',
                    'assets/store/BOTTLE DESIGNS/Context 3, Christmas Warmth.jpg'
                ]),
                'available_sizes' => json_encode(['9oz Amber Glass'])
            ],
            [
                'title' => 'Architectural Hardcover Journal & Stationery',
                'slug' => 'stationery-hardcover-journal',
                'category' => 'stationery',
                'price' => 26.00,
                'description' => 'Matte-finish hardcover notebooks and journals for artists, designers, and creative thinkers.',
                'primary_image' => 'assets/store/STATIONERY & BOOKS/Cover.jpg',
                'gallery_images' => json_encode([
                    'assets/store/STATIONERY & BOOKS/Cover.jpg',
                    'assets/store/STATIONERY & BOOKS/Context.jpg',
                    'assets/store/STATIONERY & BOOKS/Back.jpg'
                ]),
                'available_sizes' => json_encode(['A5 Ruled', 'A5 Blank Sketch'])
            ]
        ];

        $prodStmt = $pdo->prepare("INSERT INTO store_products (title, slug, category, price, description, primary_image, gallery_images, available_sizes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($products as $p) {
            $prodStmt->execute([
                $p['title'],
                $p['slug'],
                $p['category'],
                $p['price'],
                $p['description'],
                $p['primary_image'],
                $p['gallery_images'],
                $p['available_sizes']
            ]);
        }
        echo "Seeded 6 store products across all categories.\n";
    }

    // 6. Seed Portfolio Items from existing assets
    $portCount = $pdo->query("SELECT COUNT(*) FROM portfolio_items")->fetchColumn();
    if ($portCount == 0) {
        $portfolioCategories = [
            'fineart'   => ['Fine Art Study 01' => 'assets/portfolio/fineart-01.jpg', 'Fine Art Study 02' => 'assets/portfolio/fineart-02.jpg', 'Fine Art Study 03' => 'assets/portfolio/fineart-03.jpg'],
            'arch'      => ['Basilica Nave Architecture' => 'assets/portfolio/arch-01.jpg', 'Gothic Facade Study' => 'assets/portfolio/arch-02.jpg', 'Sacred Geometric Columns' => 'assets/portfolio/arch-03.jpg'],
            'food'      => ['Heirloom Firewood Pot' => 'assets/portfolio/food-01.jpg', 'Artisanal Clay Convection' => 'assets/portfolio/food-02.jpg', 'Spiced Hearth Vapor' => 'assets/portfolio/food-03.jpg'],
            'portrait'  => ['Character Study I' => 'assets/portfolio/portrait-01.jpg', 'Cinematic Portrait II' => 'assets/portfolio/portrait-02.jpg', 'Monochrome Profile III' => 'assets/portfolio/portrait-03.jpg'],
            'wedding'   => ['Wedding Elegance 01' => 'assets/portfolio/wedding-01.jpg', 'Ceremonial Story 03' => 'assets/portfolio/wedding-03.jpg'],
            'sport'     => ['High Velocity Action 01' => 'assets/portfolio/sport-01.jpg', 'Dynamic Athletics 02' => 'assets/portfolio/sport-02.jpg'],
            'studio'    => ['Studio Lighting Master 01' => 'assets/portfolio/studio-01.jpg', 'Chiaroscuro Silhouette 02' => 'assets/portfolio/studio-02.jpg'],
            'product'   => ['Luxury Commercial Capture 01' => 'assets/portfolio/product-01.jpg', 'Minimalist Optics 02' => 'assets/portfolio/product-02.jpg'],
            'stock'     => ['Digital Stock Archive 01' => 'assets/portfolio/stock-01.jpg', 'Urban Atmosphere 02' => 'assets/portfolio/stock-02.jpg']
        ];

        $portStmt = $pdo->prepare("INSERT INTO portfolio_items (title, category, image_path, is_featured, sort_order) VALUES (?, ?, ?, ?, ?)");
        $order = 1;
        foreach ($portfolioCategories as $cat => $items) {
            foreach ($items as $title => $img) {
                $portStmt->execute([$title, $cat, $img, ($order <= 6 ? 1 : 0), $order++]);
            }
        }
        echo "Seeded " . ($order - 1) . " portfolio items across categories.\n";
    }

    echo "✅ Database initialization complete!\n";

} catch (Exception $e) {
    echo "❌ Error during initialization: " . $e->getMessage() . "\n";
    exit(1);
}


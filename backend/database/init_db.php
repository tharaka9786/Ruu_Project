<?php
/**
 * CLI-Only Database Initializer & Seeder for Local Development
 * Do NOT expose over HTTP. On shared hosting, import schema.sql + seed.sql via phpMyAdmin
 * and use admin/setup.php for first-time administrator creation.
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Forbidden: This initialization script can only be executed from CLI.');
}

require_once __DIR__ . '/../config/db.php';

try {
    echo "Connecting to MySQL server...\n";
    $pdo = getDbConnection();
    echo "Connected successfully to " . DB_NAME . "\n";

    // 1. Run Schema (does not wipe or reset existing data)
    $schemaSql = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents(__DIR__ . '/schema.sql'));
    $queries = array_filter(array_map('trim', explode(';', $schemaSql)));
    foreach ($queries as $query) {
        if ($query !== '') {
            $pdo->exec($query);
        }
    }
    echo "Schema tables verified/initialized successfully.\n";

    // 2. Run Non-Destructive Content Seed
    $seedSql = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents(__DIR__ . '/seed.sql'));
    $seedQueries = array_filter(array_map('trim', explode(';', $seedSql)));
    foreach ($seedQueries as $query) {
        if ($query !== '') {
            $pdo->exec($query);
        }
    }
    echo "Non-destructive content seeds verified.\n";

    // 3. Seed Portfolio Items only if empty
    $portCount = (int) $pdo->query("SELECT COUNT(*) FROM portfolio_items")->fetchColumn();
    if ($portCount === 0) {
        $portfolioCategories = [
            'fineart'  => ['Fine Art Study 01' => 'assets/portfolio/fineart-01.jpg', 'Fine Art Study 02' => 'assets/portfolio/fineart-02.jpg', 'Fine Art Study 03' => 'assets/portfolio/fineart-03.jpg'],
            'arch'     => ['Basilica Nave Architecture' => 'assets/portfolio/arch-01.jpg', 'Gothic Facade Study' => 'assets/portfolio/arch-02.jpg', 'Sacred Geometric Columns' => 'assets/portfolio/arch-03.jpg'],
            'food'     => ['Heirloom Firewood Pot' => 'assets/portfolio/food-01.jpg', 'Artisanal Clay Convection' => 'assets/portfolio/food-02.jpg', 'Spiced Hearth Vapor' => 'assets/portfolio/food-03.jpg'],
            'portrait' => ['Character Study I' => 'assets/portfolio/portrait-01.jpg', 'Cinematic Portrait II' => 'assets/portfolio/portrait-02.jpg', 'Monochrome Profile III' => 'assets/portfolio/portrait-03.jpg'],
            'wedding'  => ['Wedding Elegance 01' => 'assets/portfolio/wedding-01.jpg', 'Ceremonial Story 03' => 'assets/portfolio/wedding-03.jpg'],
            'sport'    => ['High Velocity Action 01' => 'assets/portfolio/sport-01.jpg', 'Dynamic Athletics 02' => 'assets/portfolio/sport-02.jpg'],
            'studio'   => ['Studio Lighting Master 01' => 'assets/portfolio/studio-01.jpg', 'Chiaroscuro Silhouette 02' => 'assets/portfolio/studio-02.jpg'],
            'product'  => ['Luxury Commercial Capture 01' => 'assets/portfolio/product-01.jpg', 'Minimalist Optics 02' => 'assets/portfolio/product-02.jpg'],
            'stock'    => ['Digital Stock Archive 01' => 'assets/portfolio/stock-01.jpg', 'Urban Atmosphere 02' => 'assets/portfolio/stock-02.jpg']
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

    // 4. Secure First-Time Admin Creation (NO hard-coded password)
    $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
    if ($adminCount === 0) {
        $username = getenv('ADMIN_INIT_USER') ?: 'admin';
        $email    = getenv('ADMIN_INIT_EMAIL') ?: 'janakachathuranga1122@gmail.com';
        $password = getenv('ADMIN_INIT_PASSWORD') ?: '';

        if ($password === '') {
            echo "No admin account found. Enter initial admin password (min 10 chars, input will show in terminal): ";
            $password = trim((string) fgets(STDIN));
        }

        if (strlen($password) < 10) {
            echo "Skipped admin creation: password must be at least 10 characters. You can complete setup via admin/setup.php.\n";
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $stmt = $pdo->prepare("INSERT INTO admin_users (username, email, password_hash, full_name, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$username, $email, $hash, 'Janaka Chathuranga', 'admin']);
            echo "Created initial admin user '$username'.\n";
        }
    } else {
        echo "Admin account(s) already exist ($adminCount). No changes made.\n";
    }

    echo "Database initialization complete!\n";
} catch (Throwable $e) {
    echo "Error during initialization: " . $e->getMessage() . "\n";
    exit(1);
}

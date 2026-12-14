<?php
// Royal Biryani Palace (BiryaniTrack) - Database Configuration & Connection Manager
// Dual Driver: Cloud/Local MySQL PDO (Env-Configurable) with SQLite PDO Fallback
if (function_exists('date_default_timezone_set')) {
    date_default_timezone_set('Asia/Kolkata');
}

function envConfig($key, $default = '') {
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return $val;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }
    return $default;
}

// Parse MYSQL_URL or DATABASE_URL if provided (e.g. mysql://user:pass@host:3306/dbname)
$dbUrl = envConfig('MYSQL_URL', envConfig('DATABASE_URL', ''));
$parsedDb = (!empty($dbUrl) && stripos($dbUrl, 'mysql') === 0) ? parse_url($dbUrl) : null;

define('DB_HOST', $parsedDb['host'] ?? envConfig('DB_HOST', '127.0.0.1'));
define('DB_PORT', (string)($parsedDb['port'] ?? envConfig('DB_PORT', '3306')));
define('DB_NAME', isset($parsedDb['path']) ? ltrim($parsedDb['path'], '/') : envConfig('DB_NAME', 'biryanitrack'));
define('DB_USER', isset($parsedDb['user']) ? urldecode($parsedDb['user']) : envConfig('DB_USER', 'root'));
define('DB_PASS', isset($parsedDb['pass']) ? urldecode($parsedDb['pass']) : envConfig('DB_PASS', ''));
define('DB_SSL',  strtolower(envConfig('DB_SSL', 'false')) === 'true');
define('DB_SSL_CA', envConfig('DB_SSL_CA', ''));

function getDbDriver() {
    global $BIRYANITRACK_DB_DRIVER;
    return $BIRYANITRACK_DB_DRIVER ?? 'sqlite';
}

function getDB() {
    static $pdo = null;
    global $BIRYANITRACK_DB_DRIVER;

    if ($pdo !== null) {
        return $pdo;
    }

    $isVercel = (bool)envConfig('VERCEL', '');
    $dbUrlSet = !empty(envConfig('MYSQL_URL', envConfig('DATABASE_URL', ''))) || !empty(envConfig('DB_HOST', ''));

    // Attempt MySQL connection first (Cloud MySQL via Env or Local XAMPP MySQL)
    try {
        if ($isVercel && !$dbUrlSet) {
            throw new PDOException('No cloud MySQL env configured on Vercel; using SQLite directly.');
        }

        // Fast TCP reachability check so offline local MySQL fails in <=0.5s instead of hanging Windows TCP retries
        if (function_exists('fsockopen')) {
            $sock = @fsockopen(DB_HOST, (int)DB_PORT, $errno, $errstr, 0.5);
            if ($sock === false) {
                throw new PDOException("MySQL port unreachable ({$errstr})");
            }
            @fclose($sock);
        }

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 2,
        ];

        if (DB_SSL || !empty(DB_SSL_CA)) {
            if (!empty(DB_SSL_CA) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = DB_SSL_CA;
            }
            if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            }
        }

        try {
            // Connect directly to target database first (works on managed cloud MySQL without CREATE DATABASE privileges)
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $dbEx) {
            // If database does not exist yet (MySQL code 1049), create it
            if ((string)$dbEx->getCode() === '1049' || strpos($dbEx->getMessage(), '1049') !== false) {
                $baseDsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
                $tempPdo = new PDO($baseDsn, DB_USER, DB_PASS, $options);
                $tempPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
                $tempPdo->exec("USE `" . DB_NAME . "`;");
                $pdo = $tempPdo;
            } else {
                throw $dbEx;
            }
        }

        $BIRYANITRACK_DB_DRIVER = 'mysql';
        initDatabaseIfNeeded($pdo, 'mysql');
        ensureSchemaUpgrades($pdo, 'mysql');
        return $pdo;

    } catch (PDOException $e) {
        // Fallback to SQLite PDO (use /tmp when running in read-only serverless environment like Vercel)
        try {
            $localDir = __DIR__ . '/../database';
            $isVercel = (bool)envConfig('VERCEL', '');
            $useTemp = $isVercel || (!is_dir($localDir) && !@mkdir($localDir, 0777, true)) || !is_writable($localDir);

            $sqlitePath = $useTemp
                ? (sys_get_temp_dir() . '/biryanitrack.sqlite')
                : ($localDir . '/biryanitrack.sqlite');

            $pdo = new PDO("sqlite:" . $sqlitePath);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

            // Detect broken or partial legacy SQLite file (e.g., missing orders table or null IDs)
            $needsFreshRebuild = false;
            try {
                $tbl = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'")->fetch();
                $ordersTbl = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='orders'")->fetch();
                if ($tbl) {
                    $uCount = intval($pdo->query("SELECT COUNT(*) FROM users")->fetchColumn());
                    $nullMenuIds = intval($pdo->query("SELECT COUNT(*) FROM menu_items WHERE id IS NULL")->fetchColumn());
                    if ($uCount === 0 || $nullMenuIds > 0 || !$ordersTbl) {
                        $needsFreshRebuild = true;
                    }
                }
            } catch (Exception $chkEx) {
                $needsFreshRebuild = true;
            }

            if ($needsFreshRebuild) {
                $pdo = null;
                @unlink($sqlitePath);
                $pdo = new PDO("sqlite:" . $sqlitePath);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            }

            $pdo->exec("PRAGMA foreign_keys = ON;");
            $pdo->exec("PRAGMA busy_timeout = 5000;");
            try {
                $pdo->exec("PRAGMA journal_mode = WAL;");
            } catch (Exception $walEx) {
                // Ignore if filesystem does not support WAL (e.g. read-only mount)
            }

            $BIRYANITRACK_DB_DRIVER = 'sqlite';
            initDatabaseIfNeeded($pdo, 'sqlite');
            ensureSchemaUpgrades($pdo, 'sqlite');
            return $pdo;

        } catch (PDOException $sqe) {
            die("<div style='font-family:sans-serif; padding:2rem; background:#fff3f3; border:1px solid #ffcdd2; color:#b71c1c; border-radius:8px;'>
                    <h2>Database Connection Error</h2>
                    <p>Could not connect to MySQL server nor initialize SQLite database fallback.</p>
                    <p><strong>Details:</strong> " . htmlspecialchars($sqe->getMessage()) . "</p>
                 </div>");
        }
    }
}

function initDatabaseIfNeeded($pdo, $driver = 'mysql') {
    try {
        if ($driver === 'mysql') {
            $usersExists  = (bool)$pdo->query("SHOW TABLES LIKE 'users'")->fetch();
            $ordersExists = (bool)$pdo->query("SHOW TABLES LIKE 'orders'")->fetch();
        } else {
            $usersExists  = (bool)$pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'")->fetch();
            $ordersExists = (bool)$pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='orders'")->fetch();
        }

        if (!$usersExists || !$ordersExists) {
            runInstallScript($pdo, $driver);
        }
    } catch (Exception $e) {
        runInstallScript($pdo, $driver);
    }
}

function runInstallScript($pdo, $driver = 'mysql') {
    $schemaFile = __DIR__ . '/../database/schema.sql';
    $seedFile   = __DIR__ . '/../database/seed.sql';

    if (file_exists($schemaFile)) {
        $sql = file_get_contents($schemaFile);
        if ($driver === 'sqlite') {
            $sql = convertMySqlToSqlite($sql);
        }

        $queries = array_filter(array_map('trim', explode(';', $sql)));
        foreach ($queries as $q) {
            if (!empty($q)) {
                try {
                    $pdo->exec($q);
                } catch (Exception $ex) {
                }
            }
        }
    }

    if (file_exists($seedFile)) {
        $seedSql = file_get_contents($seedFile);
        $seedQueries = array_filter(array_map('trim', explode(';', $seedSql)));
        foreach ($seedQueries as $sq) {
            if (empty($sq)) continue;
            if ($driver === 'sqlite') {
                $sq = preg_replace('/ON DUPLICATE KEY UPDATE[\s\S]*/i', '', $sq);
            }
            $sq = trim($sq);
            if (!empty($sq)) {
                try {
                    $pdo->exec($sq);
                } catch (Exception $ex) {
                }
            }
        }
    }
}

function convertMySqlToSqlite($sql) {
    $sql = preg_replace('/\bINT\s+AUTO_INCREMENT\s+PRIMARY\s+KEY\b/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
    $sql = str_replace('AUTO_INCREMENT', '', $sql);
    $sql = str_replace('ENGINE=InnoDB', '', $sql);
    $sql = str_replace('MEDIUMTEXT', 'TEXT', $sql);
    $sql = str_replace('ON DUPLICATE KEY UPDATE', '-- ', $sql);
    $sql = preg_replace('/TINYINT\(\d+\)/i', 'INTEGER', $sql);
    $sql = preg_replace('/DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP/i', 'DATETIME DEFAULT CURRENT_TIMESTAMP', $sql);
    return $sql;
}

function tableHasColumn($pdo, $table, $column, $driver) {
    try {
        if ($driver === 'mysql') {
            $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE :col");
            $stmt->execute([':col' => $column]);
            return (bool)$stmt->fetch();
        } else {
            $stmt = $pdo->query("PRAGMA table_info('{$table}')");
            $cols = $stmt->fetchAll();
            foreach ($cols as $col) {
                if (($col['name'] ?? '') === $column) {
                    return true;
                }
            }
            return false;
        }
    } catch (Exception $e) {
        return false;
    }
}

function tableExists($pdo, $table, $driver) {
    try {
        if ($driver === 'mysql') {
            $stmt = $pdo->prepare("SHOW TABLES LIKE :tbl");
            $stmt->execute([':tbl' => $table]);
            return (bool)$stmt->fetch();
        } else {
            $stmt = $pdo->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name=:tbl");
            $stmt->execute([':tbl' => $table]);
            return (bool)$stmt->fetch();
        }
    } catch (Exception $e) {
        return false;
    }
}

function ensureSchemaUpgrades($pdo, $driver = 'sqlite') {
    static $upgraded = false;
    if ($upgraded) {
        return;
    }
    $upgraded = true;

    $pk = ($driver === 'sqlite') ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';

    // 1. Create new tables if upgrading an existing database
    if (!tableExists($pdo, 'app_sessions', $driver)) {
        $textCol = ($driver === 'sqlite') ? 'TEXT' : 'MEDIUMTEXT';
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS app_sessions (
                id VARCHAR(128) PRIMARY KEY,
                data {$textCol} NOT NULL,
                expires_at INT NOT NULL
            )
        ");
    }

    if (!tableExists($pdo, 'offers', $driver)) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS offers (
                id {$pk},
                code VARCHAR(50) NOT NULL UNIQUE,
                title VARCHAR(120) NOT NULL,
                description TEXT NULL,
                discount_type VARCHAR(20) NOT NULL DEFAULT 'percent',
                discount_value DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                min_order_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                max_discount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                valid_until DATE NULL,
                is_active INTEGER DEFAULT 1,
                is_featured INTEGER DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
    }

    if (!tableExists($pdo, 'reviews', $driver)) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS reviews (
                id {$pk},
                user_id INT NULL,
                customer_name VARCHAR(100) NOT NULL,
                dish_name VARCHAR(120) NULL,
                rating INT NOT NULL DEFAULT 5,
                comment TEXT NOT NULL,
                is_approved INTEGER DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
    }

    if (!tableExists($pdo, 'notification_logs', $driver)) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS notification_logs (
                id {$pk},
                user_id INT NULL,
                order_number VARCHAR(50) NULL,
                channel VARCHAR(20) NOT NULL,
                recipient VARCHAR(150) NOT NULL,
                subject VARCHAR(200) NULL,
                message TEXT NOT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'Sent',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
    }

    // 2. Add missing columns to existing tables
    $alterMap = [
        'menu_items' => [
            'is_bestseller'     => 'INTEGER DEFAULT 0',
            'is_todays_special' => 'INTEGER DEFAULT 0',
            'rating'            => 'DECIMAL(3,1) DEFAULT 4.8'
        ],
        'orders' => [
            'customer_email'   => 'VARCHAR(100) NULL',
            'order_type'       => "VARCHAR(30) NOT NULL DEFAULT 'Delivery'",
            'visit_date'       => 'DATE NULL',
            'visit_time'       => 'VARCHAR(30) NULL',
            'guest_count'      => 'INT NOT NULL DEFAULT 1',
            'table_preference' => 'VARCHAR(60) NULL',
            'assigned_table'   => 'VARCHAR(30) NULL',
            'discount_amount'  => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
            'coupon_code'      => 'VARCHAR(50) NULL',
            'delivery_charge'  => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
            'payment_ref'      => 'VARCHAR(100) NULL'
        ],
        'payments' => [
            'gateway_order_id'  => 'VARCHAR(100) NULL',
            'upi_app'           => 'VARCHAR(50) NULL',
            'upi_vpa'           => 'VARCHAR(100) NULL',
            'gateway_signature' => 'VARCHAR(255) NULL',
            'verified_at'       => 'DATETIME NULL'
        ],
        'notifications' => [
            'user_id'      => 'INT NULL',
            'order_number' => 'VARCHAR(50) NULL',
            'title'        => 'VARCHAR(150) NULL',
            'channel'      => "VARCHAR(20) DEFAULT 'in_app'"
        ]
    ];

    foreach ($alterMap as $table => $columns) {
        foreach ($columns as $col => $def) {
            if (!tableHasColumn($pdo, $table, $col, $driver)) {
                try {
                    $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$col} {$def}");
                } catch (Exception $e) {
                }
            }
        }
    }

    if ($driver === 'mysql') {
        try {
            $pdo->exec("ALTER TABLE menu_items MODIFY COLUMN image_url MEDIUMTEXT NULL");
        } catch (Exception $e) {
        }
    }

    // 3. Ensure valid password hashes for seeded demo users if placeholder hash is still present
    $placeholderHash = '$2y$10$eE0m9C1X1QzG.V7R/6qX/eDkQv0P9xQ5qKq9R5/7YyG5c6Z3F5g2K';
    $demoPasswords = [
        'admin@biryanitrack.com'    => 'admin123',
        'staff@biryanitrack.com'    => 'staff123',
        'customer@biryanitrack.com' => 'customer123'
    ];
    foreach ($demoPasswords as $email => $plain) {
        try {
            $stmt = $pdo->prepare("SELECT id, password FROM users WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $u = $stmt->fetch();
            if ($u && ($u['password'] === $placeholderHash || (!password_verify($plain, $u['password']) && strlen($u['password']) < 20))) {
                $upd = $pdo->prepare("UPDATE users SET password = :pw WHERE id = :id");
                $upd->execute([':pw' => password_hash($plain, PASSWORD_DEFAULT), ':id' => $u['id']]);
            }
        } catch (Exception $e) {
        }
    }

    // 4. Ensure customer row exists
    try {
        $cCount = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
        if (intval($cCount) === 0) {
            $uStmt = $pdo->query("SELECT id, phone, address FROM users WHERE role = 'customer' LIMIT 1");
            if ($cu = $uStmt->fetch()) {
                $ins = $pdo->prepare("INSERT INTO customers (user_id, phone, address, total_purchases) VALUES (:uid, :ph, :addr, 0)");
                $ins->execute([':uid' => $cu['id'], ':ph' => $cu['phone'] ?: '9876543212', ':addr' => $cu['address'] ?: 'Hyderabad']);
            }
        }
    } catch (Exception $e) {
    }

    // 5. Seed offers if empty
    try {
        if (intval($pdo->query("SELECT COUNT(*) FROM offers")->fetchColumn()) === 0) {
            $offers = [
                ['WELCOME50', 'Flat ₹50 Off First Order', 'Get ₹50 instant discount on all biryani orders above ₹299.', 'flat', 50.00, 299.00, 50.00, '2027-12-31', 1, 1],
                ['BIRYANI20', 'Royal Feast 20% Off', 'Enjoy 20% off (up to ₹150) on orders of ₹499 or more.', 'percent', 20.00, 499.00, 150.00, '2027-12-31', 1, 1],
                ['BUCKET150', 'Bucket Party ₹150 Off', 'Save ₹150 on Bucket Biryani & Family Combo orders above ₹999.', 'flat', 150.00, 999.00, 150.00, '2027-12-31', 1, 1]
            ];
            $oStmt = $pdo->prepare("INSERT INTO offers (code, title, description, discount_type, discount_value, min_order_amount, max_discount, valid_until, is_active, is_featured) VALUES (?,?,?,?,?,?,?,?,?,?)");
            foreach ($offers as $of) {
                $oStmt->execute($of);
            }
        }
    } catch (Exception $e) {
    }

    // 6. Seed reviews if empty
    try {
        if (intval($pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn()) === 0) {
            $reviews = [
                [3, 'Anand Sharma', 'Hyderabadi Chicken Dum Biryani', 5, 'The saffron aroma when you open the handi is unforgettable! Long fluffy basmati grains and super tender chicken.', 1],
                [null, 'Priya Reddy', 'Royal Mutton Dum Biryani', 5, 'Delivered piping hot within 30 minutes. Easily the most authentic Hyderabadi mutton biryani in town.', 1],
                [null, 'Karthik Nair', 'Family Chicken Bucket Biryani', 5, 'Ordered the bucket for our weekend family get-together. Huge portions, great salan, and saved ₹150 with BUCKET150!', 1],
                [null, 'Sneha Verma', 'Special Shahi Paneer Biryani', 4, 'Finally a veg biryani with real dum flavor and generous paneer cubes. Love the live GPay checkout and tracking.', 1]
            ];
            $rStmt = $pdo->prepare("INSERT INTO reviews (user_id, customer_name, dish_name, rating, comment, is_approved) VALUES (?,?,?,?,?,?)");
            foreach ($reviews as $rv) {
                $rStmt->execute($rv);
            }
        }
    } catch (Exception $e) {
    }

    // 7. Upgrade legacy categories & ensure all 8 required categories exist in menu_items
    try {
        $pdo->exec("UPDATE menu_items SET category = 'Chicken Biryani', is_bestseller = 1, is_todays_special = 1 WHERE id = 1 AND category = 'Biryani'");
        $pdo->exec("UPDATE menu_items SET category = 'Mutton Biryani', is_bestseller = 1 WHERE id = 2 AND category = 'Biryani'");
        $pdo->exec("UPDATE menu_items SET category = 'Veg Biryani' WHERE id = 3 AND category = 'Biryani'");
        $pdo->exec("UPDATE menu_items SET category = 'Egg Biryani' WHERE id = 4 AND category = 'Biryani'");
        $pdo->exec("UPDATE menu_items SET category = 'Drinks and Desserts' WHERE category IN ('Desserts', 'Beverages')");

        $requiredSeedItems = [
            ['Hyderabadi Chicken Dum Biryani', 'Chicken Biryani', 380.00, 'Authentic slow-cooked marinated chicken layered with fragrant aged basmati rice, saffron, mint, and golden fried onions.', 'https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?auto=format&fit=crop&w=700&q=80', 1, 1, 1, 4.9],
            ['Royal Mutton Dum Biryani', 'Mutton Biryani', 490.00, 'Succulent goat mutton cuts infused with 24 secret aromatic spices, dum-cooked to perfection in a sealed handi pot.', 'https://images.unsplash.com/photo-1633945274405-b6c8069047b0?auto=format&fit=crop&w=700&q=80', 1, 1, 0, 4.9],
            ['Masala Egg Dum Biryani', 'Egg Biryani', 290.00, 'Farm-fresh boiled eggs simmered in rich caramelized onion masala and baked into fragrant saffron dum rice.', 'https://images.unsplash.com/photo-1589301760014-d929f3979dbc?auto=format&fit=crop&w=700&q=80', 1, 0, 0, 4.6],
            ['Zafrani Chicken Boneless Biryani', 'Chicken Biryani', 430.00, 'Juicy boneless chicken tikka pieces layered with Kashmiri saffron rice, desi ghee, and roasted cashews.', 'https://images.unsplash.com/photo-1589302168068-964664d93dc0?auto=format&fit=crop&w=700&q=80', 1, 1, 0, 4.8],
            ['Nalli Gosht Mutton Biryani', 'Mutton Biryani', 560.00, 'Slow-braised lamb shank cooked in bone-marrow jus and dum-sealed with aromatic basmati rice.', 'https://images.unsplash.com/photo-1631515243349-e0cb75fb8d3a?auto=format&fit=crop&w=700&q=80', 1, 0, 1, 4.9],
            ['Malabar Beef Dum Biryani', 'Beef Biryani', 420.00, 'Tender slow-cooked beef chunks marinated in Malabar black pepper, shallots, and ghee, layered with fragrant khaima rice.', 'https://images.unsplash.com/photo-1603894584373-5ac82b2ae398?auto=format&fit=crop&w=700&q=80', 1, 0, 0, 4.7],
            ['Subz Zafrani Veg Dum Biryani', 'Veg Biryani', 280.00, 'Garden-fresh seasonal vegetables, baby potatoes, and mint layered in saffron-kissed dum rice.', 'https://images.unsplash.com/photo-1596797038530-2c107229654b?auto=format&fit=crop&w=700&q=80', 1, 0, 0, 4.6],
            ['Family Chicken Bucket Biryani (Serves 4-5)', 'Bucket Biryani', 1299.00, 'Party-size sealed bucket loaded with Hyderabadi Chicken Dum Biryani, 4 boiled eggs, Chicken 65 starter, Salan & Raita.', 'https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?auto=format&fit=crop&w=700&q=80', 1, 1, 0, 4.9],
            ['Royal Mutton Bucket Biryani (Serves 4-5)', 'Bucket Biryani', 1699.00, 'Grand celebration bucket of Royal Mutton Dum Biryani with 4 boiled eggs, Double Ka Meetha, Salan & Raita.', 'https://images.unsplash.com/photo-1633945274405-b6c8069047b0?auto=format&fit=crop&w=700&q=80', 1, 0, 0, 4.9],
            ['Chicken 65 Crispy Starters', 'Starters', 260.00, 'Crispy spiced boneless chicken tossed with curry leaves, green chillies, and tangy garlic glaze.', 'https://images.unsplash.com/photo-1610057099443-fde8c4d50f91?auto=format&fit=crop&w=700&q=80', 1, 1, 0, 4.8],
            ['Tandoori Paneer Tikka', 'Starters', 240.00, 'Char-grilled cottage cheese skewers marinated in hung curd, Kashmiri chilli, and roasted ajwain.', 'https://images.unsplash.com/photo-1567188040759-fb8a883dc6d8?auto=format&fit=crop&w=700&q=80', 1, 0, 0, 4.7],
            ['Sweet Mango Lassi & Mint Chaas', 'Drinks and Desserts', 90.00, 'Creamy Alphonso mango yogurt lassi topped with crushed pistachios and saffron strands.', 'https://images.unsplash.com/photo-1527661591475-527312dd65f5?auto=format&fit=crop&w=700&q=80', 1, 0, 0, 4.8]
        ];

        $checkItem = $pdo->prepare("SELECT id FROM menu_items WHERE name = :name LIMIT 1");
        $insItem = $pdo->prepare("INSERT INTO menu_items (name, category, price, description, image_url, is_available, is_bestseller, is_todays_special, rating, status) VALUES (?,?,?,?,?,?,?,?,?,'active')");
        foreach ($requiredSeedItems as $item) {
            $checkItem->execute([':name' => $item[0]]);
            if (!$checkItem->fetch()) {
                $insItem->execute($item);
            }
        }

        $pdo->exec("UPDATE orders SET order_status = 'Order Placed' WHERE order_status = 'Received'");
        $pdo->exec("UPDATE orders SET order_status = 'Preparing Food' WHERE order_status IN ('Preparing', 'Ready')");
    } catch (Exception $e) {
    }
}

<?php
// BiryaniTrack - Database Configuration & Connection Manager
// Dual Driver: MySQL PDO (Primary) with SQLite PDO (Automatic Fallback)

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'biryanitrack');
define('DB_USER', 'root');
define('DB_PASS', '');

function getDB() {
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    // Attempt MySQL connection first
    try {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        
        $tempPdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        // Create database if not exists
        $tempPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
        $tempPdo->exec("USE `" . DB_NAME . "`;");
        
        $pdo = $tempPdo;
        initDatabaseIfNeeded($pdo, 'mysql');
        return $pdo;

    } catch (PDOException $e) {
        // Fallback to SQLite PDO if MySQL server is not running or accessible
        try {
            $sqlitePath = __DIR__ . '/../database/biryanitrack.sqlite';
            $sqliteDir = dirname($sqlitePath);
            if (!is_dir($sqliteDir)) {
                mkdir($sqliteDir, 0777, true);
            }

            $pdo = new PDO("sqlite:" . $sqlitePath);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

            // Enable foreign keys in SQLite
            $pdo->exec("PRAGMA foreign_keys = ON;");

            initDatabaseIfNeeded($pdo, 'sqlite');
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
    // Check if tables exist
    try {
        if ($driver === 'mysql') {
            $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
            $exists = $stmt->fetch();
        } else {
            $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'");
            $exists = $stmt->fetch();
        }

        if (!$exists) {
            runInstallScript($pdo, $driver);
        }
    } catch (Exception $e) {
        // Table check failed, attempt auto install
        runInstallScript($pdo, $driver);
    }
}

function runInstallScript($pdo, $driver = 'mysql') {
    $schemaFile = __DIR__ . '/../database/schema.sql';
    $seedFile   = __DIR__ . '/../database/seed.sql';

    if (file_exists($schemaFile)) {
        $sql = file_get_contents($schemaFile);
        if ($driver === 'sqlite') {
            // Adjust MySQL syntax to SQLite compatibility
            $sql = str_replace('AUTO_INCREMENT', '', $sql);
            $sql = str_replace('ENGINE=InnoDB', '', $sql);
            $sql = str_replace('ON DUPLICATE KEY UPDATE', '-- ', $sql);
            $sql = preg_replace('/TINYINT\(\d+\)/i', 'INTEGER', $sql);
            $sql = preg_replace('/DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP/i', 'DATETIME DEFAULT CURRENT_TIMESTAMP', $sql);
        }

        // Split queries by semicolon
        $queries = array_filter(array_map('trim', explode(';', $sql)));
        foreach ($queries as $q) {
            if (!empty($q)) {
                try {
                    $pdo->exec($q);
                } catch (Exception $ex) {
                    // Continue on individual statement error if table exists
                }
            }
        }
    }

    if (file_exists($seedFile)) {
        $seedSql = file_get_contents($seedFile);
        if ($driver === 'sqlite') {
            $seedSql = preg_replace('/ON DUPLICATE KEY UPDATE.*/i', '', $seedSql);
        }
        $seedQueries = array_filter(array_map('trim', explode(';', $seedSql)));
        foreach ($seedQueries as $sq) {
            if (!empty($sq)) {
                try {
                    $pdo->exec($sq);
                } catch (Exception $ex) {
                    // Ignore seed duplication errors
                }
            }
        }
    }
}

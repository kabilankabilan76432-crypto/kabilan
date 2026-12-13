<?php
// Royal Biryani Palace (BiryaniTrack) - Authentication & DB-Backed Session Management

require_once __DIR__ . '/database.php';

class DbSessionHandler implements SessionHandlerInterface {
    private $ttl = 604800; // 7 days

    public function open(string $path, string $name): bool {
        return true;
    }

    public function close(): bool {
        return true;
    }

    public function read(string $id): string|false {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT data FROM app_sessions WHERE id = :id AND expires_at >= :now LIMIT 1");
            $stmt->execute([':id' => $id, ':now' => time()]);
            $row = $stmt->fetch();
            return $row ? (string)$row['data'] : '';
        } catch (Exception $e) {
            return '';
        }
    }

    public function write(string $id, string $data): bool {
        try {
            $db = getDB();
            $exp = time() + $this->ttl;
            if (getDbDriver() === 'mysql') {
                $stmt = $db->prepare("
                    INSERT INTO app_sessions (id, data, expires_at)
                    VALUES (:id, :data, :exp)
                    ON DUPLICATE KEY UPDATE data = VALUES(data), expires_at = VALUES(expires_at)
                ");
            } else {
                $stmt = $db->prepare("
                    INSERT OR REPLACE INTO app_sessions (id, data, expires_at)
                    VALUES (:id, :data, :exp)
                ");
            }
            return $stmt->execute([':id' => $id, ':data' => $data, ':exp' => $exp]);
        } catch (Exception $e) {
            return false;
        }
    }

    public function destroy(string $id): bool {
        try {
            $db = getDB();
            $stmt = $db->prepare("DELETE FROM app_sessions WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (Exception $e) {
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false {
        try {
            $db = getDB();
            $stmt = $db->prepare("DELETE FROM app_sessions WHERE expires_at < :now");
            $stmt->execute([':now' => time()]);
            return $stmt->rowCount();
        } catch (Exception $e) {
            return 0;
        }
    }
}

function initAppSession() {
    if (session_status() === PHP_SESSION_NONE) {
        try {
            getDB();
            $handler = new DbSessionHandler();
            session_set_save_handler($handler, true);
        } catch (Exception $e) {
            // Fall back to default PHP file handler if DB unavailable
        }
        session_name('RBP_SESSION');
        session_set_cookie_params([
            'lifetime' => 604800,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

initAppSession();

/**
 * Check if a user is currently authenticated
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Establish authenticated user session securely
 */
function loginUserSession($user) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_name']  = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_phone'] = $user['phone'] ?? '';
    $_SESSION['user_role']  = $user['role'] ?? 'customer';
}

/**
 * Get current logged in user array
 */
function currentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id'    => $_SESSION['user_id'] ?? null,
        'name'  => $_SESSION['user_name'] ?? 'User',
        'email' => $_SESSION['user_email'] ?? '',
        'phone' => $_SESSION['user_phone'] ?? '',
        'role'  => $_SESSION['user_role'] ?? 'customer'
    ];
}

/**
 * Check if logged in user is Admin
 */
function isAdmin() {
    return isLoggedIn() && (($_SESSION['user_role'] ?? '') === 'admin');
}

/**
 * Check if logged in user is Kitchen Staff or Admin
 */
function isStaff() {
    return isLoggedIn() && in_array($_SESSION['user_role'] ?? '', ['staff', 'admin'], true);
}

/**
 * Require login, redirect to login.php if unauthenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        setFlash('danger', 'Please log in to access this page.');
        header('Location: ' . getAppUrl() . '/login.php');
        exit;
    }
}

/**
 * Require customer/user login specifically before ordering food (cart, checkout, payment)
 */
function requireCustomerLogin($redirectAfter = 'customer/menu.php') {
    if (!isLoggedIn()) {
        if (!empty($redirectAfter) && strpos($redirectAfter, '://') === false && strpos($redirectAfter, '//') !== 0) {
            $_SESSION['redirect_after_login'] = ltrim($redirectAfter, '/');
        }
        setFlash('warning', 'Please log in to your customer account to order food.');
        header('Location: ' . getAppUrl() . '/login.php');
        exit;
    }
}

/**
 * Require Admin role protection (redirects to separate Admin Login)
 */
function requireAdmin() {
    if (!isLoggedIn()) {
        setFlash('warning', 'Please sign in via the Admin Portal to continue.');
        header('Location: ' . getAppUrl() . '/admin/login.php');
        exit;
    }
    if (!isAdmin()) {
        setFlash('danger', 'Unauthorized access! Administrator rights required.');
        header('Location: ' . getAppUrl() . '/index.php');
        exit;
    }
}

/**
 * Require Staff or Admin role protection
 */
function requireStaff() {
    if (!isLoggedIn()) {
        setFlash('warning', 'Please sign in as Staff or Admin.');
        header('Location: ' . getAppUrl() . '/admin/login.php');
        exit;
    }
    if (!isStaff()) {
        setFlash('danger', 'Unauthorized access! Staff privilege required.');
        header('Location: ' . getAppUrl() . '/index.php');
        exit;
    }
}

/**
 * Set flash session message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message
    ];
}

/**
 * Retrieve and clear flash session message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Generate CSRF Token for Forms
 */
function getCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF Token
 */
function verifyCSRFToken($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], (string)$token);
}

/**
 * Log user out securely
 */
function logoutUser() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

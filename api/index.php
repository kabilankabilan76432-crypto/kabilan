<?php
// Royal Biryani Palace (BiryaniTrack) - Vercel Single Serverless Front Controller
// Routes all dynamic PHP pages cleanly through 1 function while preserving SCRIPT_NAME and relative paths.

$rootDir = realpath(__DIR__ . '/..');
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$relPath = ltrim($uriPath, '/');

if ($relPath === '' || $relPath === '/') {
    $relPath = 'index.php';
} elseif (substr($relPath, -1) === '/') {
    $relPath .= 'index.php';
} elseif (is_dir($rootDir . '/' . $relPath)) {
    $relPath = rtrim($relPath, '/') . '/index.php';
}

// Block direct execution of internal config/model/include/database files
$blockedPrefixes = ['config/', 'models/', 'includes/', 'database/', '.git/'];
foreach ($blockedPrefixes as $prefix) {
    if (stripos($relPath, $prefix) === 0) {
        http_response_code(403);
        echo '403 Forbidden';
        exit;
    }
}

// Prevent looping back into api/index.php
if ($relPath === 'api/index.php') {
    $relPath = 'index.php';
}

// Ensure .php extension if clean URL is accessed
$targetCandidate = $rootDir . '/' . $relPath;
if (!file_exists($targetCandidate) && pathinfo($relPath, PATHINFO_EXTENSION) === '' && file_exists($targetCandidate . '.php')) {
    $relPath .= '.php';
    $targetCandidate = $rootDir . '/' . $relPath;
}

$realTarget = realpath($targetCandidate);
if (!$realTarget || strpos($realTarget, $rootDir) !== 0 || !is_file($realTarget)) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><body style="font-family:sans-serif;background:#0D0705;color:#FAF2E6;padding:3rem;text-align:center;"><h1>404 - Page Not Found</h1><p><a href="/index.php" style="color:#FBBF24;">Return to Royal Biryani Palace</a></p></body></html>';
    exit;
}

$ext = strtolower(pathinfo($realTarget, PATHINFO_EXTENSION));
if ($ext !== 'php') {
    // Serve static files cleanly if hit directly
    $mimeMap = [
        'css'  => 'text/css',
        'js'   => 'application/javascript',
        'svg'  => 'image/svg+xml',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
        'json' => 'application/json',
    ];
    if (isset($mimeMap[$ext])) {
        header('Content-Type: ' . $mimeMap[$ext]);
    }
    readfile($realTarget);
    exit;
}

// Preserve original page script path so getAppUrl() and sidebar active states work identically
$_SERVER['SCRIPT_NAME'] = '/' . str_replace('\\', '/', $relPath);
$_SERVER['PHP_SELF']    = $_SERVER['SCRIPT_NAME'];
$_SERVER['SCRIPT_FILENAME'] = $realTarget;

chdir(dirname($realTarget));
require $realTarget;

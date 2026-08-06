<?php
// BiryaniTrack - Helper Functions & Display Utilities

/**
 * Dynamically resolve App Base URL
 */
function getAppUrl() {
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $dir = dirname($scriptName);
    
    // Normalize path separators for Windows
    $dir = str_replace('\\', '/', $dir);
    
    // Trim subfolders like /admin, /staff, /customer, /api
    $dir = preg_replace('#/(admin|staff|customer|api|reports)$#', '', $dir);
    
    return ($dir === '/' || $dir === '.') ? '' : $dir;
}

/**
 * Format price in INR Currency (₹)
 */
function formatCurrency($amount) {
    return '₹' . number_format((float)$amount, 2);
}

/**
 * Format DateTime into human-readable format
 */
function formatDateTime($datetime) {
    if (empty($datetime)) return 'N/A';
    return date('d M Y, h:i A', strtotime($datetime));
}

/**
 * Sanitize text input for security
 */
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Render Status Badge HTML for Order Statuses
 */
function getOrderStatusBadge($status) {
    switch ($status) {
        case 'Received':
            return '<span class="badge bg-secondary"><i class="bi bi-inbox me-1"></i> Order Received</span>';
        case 'Preparing':
            return '<span class="badge bg-warning text-dark"><i class="bi bi-fire me-1"></i> Kitchen Preparing</span>';
        case 'Ready':
            return '<span class="badge bg-info text-dark"><i class="bi bi-bag-check me-1"></i> Ready for Pickup/Delivery</span>';
        case 'Out for Delivery':
            return '<span class="badge bg-primary"><i class="bi bi-truck me-1"></i> Out for Delivery</span>';
        case 'Delivered':
            return '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i> Delivered</span>';
        case 'Cancelled':
            return '<span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i> Cancelled</span>';
        default:
            return '<span class="badge bg-secondary">' . htmlspecialchars($status) . '</span>';
    }
}

/**
 * Render Payment Status Badge HTML
 */
function getPaymentStatusBadge($status) {
    switch ($status) {
        case 'Paid':
        case 'Completed':
            return '<span class="badge bg-success-subtle text-success border border-success"><i class="bi bi-patch-check-fill me-1"></i> Paid</span>';
        case 'Pending':
            return '<span class="badge bg-warning-subtle text-warning border border-warning"><i class="bi bi-clock-history me-1"></i> Pending</span>';
        case 'Failed':
            return '<span class="badge bg-danger-subtle text-danger border border-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> Failed</span>';
        default:
            return '<span class="badge bg-light text-dark">' . htmlspecialchars($status) . '</span>';
    }
}

/**
 * Log System Activity to DB
 */
function logActivity($action, $details = '', $userName = null) {
    try {
        $db = getDB();
        $user = currentUser();
        $name = $userName ?: ($user['name'] ?? 'System');
        $userId = $user['id'] ?? null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $stmt = $db->prepare("INSERT INTO activity_logs (user_id, user_name, action, details, ip_address) VALUES (:uid, :uname, :action, :details, :ip)");
        $stmt->execute([
            ':uid'     => $userId,
            ':uname'   => $name,
            ':action'  => $action,
            ':details' => $details,
            ':ip'      => $ip
        ]);
    } catch (Exception $e) {
        // Silently capture log failures
    }
}

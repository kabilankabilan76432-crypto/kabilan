<?php
// Royal Biryani Palace (BiryaniTrack) - Helper Functions & Display Utilities

define('RESTAURANT_NAME', 'Royal Biryani Palace');
define('RESTAURANT_TAGLINE', 'Authentic Hyderabadi Dum Biryani & Kebabs');
define('RESTAURANT_PHONE', '+91 98765 43210');
define('RESTAURANT_EMAIL', 'orders@royalbiryanipalace.com');
define('RESTAURANT_ADDRESS', 'Plot 18, Road No. 12, Banjara Hills, Hyderabad - 500034');
define('MERCHANT_UPI_ID', 'royalbiryani@okaxis');
define('MERCHANT_UPI_NAME', 'Royal Biryani Palace');
define('FREE_DELIVERY_THRESHOLD', 599.00);
define('STANDARD_DELIVERY_FEE', 40.00);

/**
 * Dynamically resolve App Base URL
 */
function getAppUrl() {
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $dir = dirname($scriptName);
    $dir = str_replace('\\', '/', $dir);
    $dir = preg_replace('#/(admin|staff|customer|api|reports)$#', '', $dir);
    return ($dir === '/' || $dir === '.') ? '' : $dir;
}

/**
 * Canonical 8 Food Menu Categories
 */
function getMenuCategoriesList() {
    return [
        'Chicken Biryani',
        'Mutton Biryani',
        'Beef Biryani',
        'Egg Biryani',
        'Veg Biryani',
        'Bucket Biryani',
        'Starters',
        'Drinks and Desserts',
    ];
}

/**
 * Format price in INR Currency (₹)
 */
function formatCurrency($amount) {
    return '₹' . number_format((float)$amount, 2);
}

/**
 * Calculate Delivery Charge based on subtotal
 */
function calculateDeliveryCharge($subtotal) {
    $sub = (float)$subtotal;
    if ($sub <= 0) {
        return 0.00;
    }
    return ($sub >= FREE_DELIVERY_THRESHOLD) ? 0.00 : STANDARD_DELIVERY_FEE;
}

/**
 * Resolve menu image URL safely (supports uploaded local images and external URLs)
 */
function resolveMenuImage($imageUrl) {
    $fallback = getAppUrl() . '/assets/images/biryani-placeholder.svg';
    $url = trim((string)$imageUrl);
    if (empty($url)) {
        return $fallback;
    }
    if (preg_match('#^https?://#i', $url) || strpos($url, 'data:image/') === 0) {
        return $url;
    }
    return getAppUrl() . '/' . ltrim($url, '/');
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
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Normalize legacy order status names to the 5-stage tracking pipeline
 */
function normalizeOrderStatus($status) {
    $map = [
        'Received'  => 'Order Placed',
        'Preparing' => 'Preparing Food',
        'Ready'     => 'Preparing Food',
    ];
    return $map[$status] ?? $status;
}

/**
 * Render Status Badge HTML for Order Statuses
 */
function getOrderStatusBadge($status) {
    $normalized = normalizeOrderStatus($status);
    switch ($normalized) {
        case 'Awaiting Payment':
            return '<span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i> Awaiting Payment</span>';
        case 'Order Placed':
            return '<span class="badge bg-secondary"><i class="bi bi-receipt me-1"></i> Order Placed</span>';
        case 'Order Accepted':
            return '<span class="badge bg-info text-dark"><i class="bi bi-hand-thumbs-up-fill me-1"></i> Order Accepted</span>';
        case 'Preparing Food':
            return '<span class="badge bg-warning text-dark"><i class="bi bi-fire me-1"></i> Preparing Food</span>';
        case 'Out for Delivery':
            return '<span class="badge bg-primary"><i class="bi bi-truck me-1"></i> Out for Delivery</span>';
        case 'Delivered':
            return '<span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i> Delivered</span>';
        case 'Rejected':
            return '<span class="badge bg-danger"><i class="bi bi-x-octagon-fill me-1"></i> Rejected</span>';
        case 'Cancelled':
            return '<span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i> Cancelled</span>';
        default:
            return '<span class="badge bg-secondary">' . htmlspecialchars($normalized) . '</span>';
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
        case 'Initiated':
            return '<span class="badge bg-warning-subtle text-warning border border-warning"><i class="bi bi-clock-history me-1"></i> Pending</span>';
        case 'Failed':
            return '<span class="badge bg-danger-subtle text-danger border border-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> Failed</span>';
        case 'Refunded':
            return '<span class="badge bg-info-subtle text-info border border-info"><i class="bi bi-arrow-counterclockwise me-1"></i> Refunded</span>';
        default:
            return '<span class="badge bg-light text-dark">' . htmlspecialchars((string)$status) . '</span>';
    }
}

/**
 * Generate & Verify HMAC Signature for UPI Payment Gateway Security
 */
function getGatewaySecret() {
    return hash('sha256', __DIR__ . '::RoyalBiryaniPalace::UPI_GW_2026');
}

function generatePaymentSignature($orderNumber, $amount, $gatewayOrderId) {
    $payload = $orderNumber . '|' . number_format((float)$amount, 2, '.', '') . '|' . $gatewayOrderId;
    return hash_hmac('sha256', $payload, getGatewaySecret());
}

function verifyPaymentSignature($orderNumber, $amount, $gatewayOrderId, $signature) {
    $expected = generatePaymentSignature($orderNumber, $amount, $gatewayOrderId);
    return hash_equals($expected, (string)$signature);
}

/**
 * Normalize mobile number for WhatsApp wa.me links (defaults 10-digit numbers to +91)
 */
function formatWhatsAppPhone($phone) {
    $digits = preg_replace('/\D+/', '', (string)$phone);
    if (strlen($digits) === 10) {
        return '91' . $digits;
    }
    return $digits;
}

/**
 * Build a crisp itemized plain-text receipt for sharing to the customer's mobile number
 */
function buildShareReceiptText($order, $baseUrl = '') {
    $lines = [];
    $lines[] = "*" . RESTAURANT_NAME . " - PAID RECEIPT*";
    $lines[] = "Order ID: " . ($order['order_number'] ?? '');
    $lines[] = "Customer: " . ($order['customer_name'] ?? '') . " (" . ($order['customer_phone'] ?? '') . ")";
    $lines[] = "Date: " . formatDateTime($order['created_at'] ?? date('Y-m-d H:i:s'));
    $lines[] = "--------------------------------";
    if (!empty($order['items'])) {
        foreach ($order['items'] as $it) {
            $lines[] = intval($it['quantity']) . "x " . $it['item_name'] . " - ₹" . number_format((float)$it['subtotal'], 2);
        }
    }
    $lines[] = "--------------------------------";
    $lines[] = "Subtotal: ₹" . number_format((float)($order['subtotal'] ?? 0), 2);
    if (floatval($order['discount_amount'] ?? 0) > 0) {
        $lines[] = "Discount (" . ($order['coupon_code'] ?? 'OFFER') . "): -₹" . number_format((float)$order['discount_amount'], 2);
    }
    $lines[] = "GST (5%): ₹" . number_format((float)($order['tax_amount'] ?? 0), 2);
    $del = floatval($order['delivery_charge'] ?? 0);
    $lines[] = "Delivery: " . ($del == 0 ? 'FREE' : '₹' . number_format($del, 2));
    $lines[] = "*Total Paid: ₹" . number_format((float)($order['total_amount'] ?? 0), 2) . "*";
    $lines[] = "Payment: " . ($order['payment_method'] ?? 'UPI') . " (" . ($order['payment_status'] ?? 'Paid') . ")";
    if (!empty($order['payment_ref'])) {
        $lines[] = "Txn Ref: " . $order['payment_ref'];
    }
    if (!empty($baseUrl)) {
        $lines[] = "Track Order: " . rtrim($baseUrl, '/') . "/customer/track.php?order=" . urlencode($order['order_number']);
    }
    $lines[] = "Thank you for ordering with " . RESTAURANT_NAME . "!";
    return implode("\n", $lines);
}

/**
 * Log System Activity to DB
 */
function logActivity($action, $details = '', $userName = null) {
    try {
        $db = getDB();
        $user = function_exists('currentUser') ? currentUser() : null;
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

<?php
// Royal Biryani Palace (BiryaniTrack) - Helper Functions & Display Utilities
if (function_exists('date_default_timezone_set')) {
    date_default_timezone_set('Asia/Kolkata');
}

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
 * Calculate Delivery Charge based on subtotal and order type
 */
function calculateDeliveryCharge($subtotal, $orderType = 'Delivery') {
    if ($orderType === 'Dine-In Pre-Booking') {
        return 0.00;
    }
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
 * Determine whether an order is a Prebook (scheduled) order
 */
function isPrebookOrder($order) {
    if (!is_array($order)) return false;
    return (($order['order_type'] ?? 'instant') === 'prebook') && !empty($order['scheduled_for']);
}

/**
 * Available 30-minute prebook delivery time slots (10:00 AM to 10:30 PM)
 */
function getPrebookTimeSlots() {
    $slots = [];
    for ($hour = 10; $hour <= 22; $hour++) {
        foreach (['00', '30'] as $min) {
            if ($hour === 22 && $min === '30') {
                // Keep 10:30 PM as last slot
            }
            $val = sprintf('%02d:%s', $hour, $min);
            $ts = strtotime("2026-01-01 {$val}:00");
            $slots[$val] = date('h:i A', $ts);
        }
    }
    return $slots;
}

/**
 * Render badge for Prebook vs Instant order
 */
function getOrderTypeBadge($order) {
    if (isPrebookOrder($order)) {
        $slot = formatDateTime($order['scheduled_for']);
        return '<span class="badge bg-info text-dark"><i class="bi bi-calendar2-check-fill me-1"></i> Prebook: ' . htmlspecialchars($slot) . '</span>';
    }
    return '<span class="badge bg-dark-subtle text-light border border-secondary"><i class="bi bi-lightning-fill text-warning me-1"></i> Instant</span>';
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
        case 'Table Ready':
            return '<span class="badge bg-primary"><i class="bi bi-cup-hot-fill me-1"></i> Table Ready</span>';
        case 'Delivered':
            return '<span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i> Delivered</span>';
        case 'Served':
            return '<span class="badge bg-success"><i class="bi bi-check2-all me-1"></i> Dine-In Served</span>';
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
    if (($order['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking') {
        $lines[] = "Type: Hotel Dine-In Pre-Booking";
        $lines[] = "Arrival: " . ($order['visit_date'] ?? '') . " at " . formatVisitTimeDisplay($order['visit_time'] ?? '') . " (" . intval($order['guest_count'] ?? 1) . " Guests)";
        if (!empty($order['assigned_table'])) {
            $lines[] = "Assigned Table: " . $order['assigned_table'];
        }
    }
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

/**
 * Format a stored pre-booking time string (HH:MM or hh:mm AM/PM) for clean UI display
 */
function formatVisitTimeDisplay($visitTime) {
    $raw = trim((string)$visitTime);
    if ($raw === '') {
        return 'N/A';
    }
    $ts = strtotime('1970-01-01 ' . $raw);
    if ($ts === false) {
        return $raw;
    }
    return date('h:i A', $ts);
}

/**
 * Compute Kitchen Prep Timing & Urgency Metadata for a Dine-In Pre-Booking Order
 */
function getPrebookingTimingMeta($visitDate, $visitTime, $orderStatus = 'Order Placed') {
    $normStatus = normalizeOrderStatus($orderStatus);
    $dateStr = trim((string)$visitDate) ?: date('Y-m-d');
    $timeStr = trim((string)$visitTime) ?: '19:30';

    $arrivalTs = strtotime($dateStr . ' ' . $timeStr);
    if ($arrivalTs === false) {
        $arrivalTs = time() + 3600;
    }

    $prepLeadMinutes = 25;
    $prepStartTs = $arrivalTs - ($prepLeadMinutes * 60);
    $now = time();
    $minutesLeft = (int)round(($arrivalTs - $now) / 60);
    $prepDeltaMinutes = (int)round(($prepStartTs - $now) / 60);

    $today = date('Y-m-d', $now);
    $tomorrow = date('Y-m-d', strtotime('+1 day', $now));
    if ($dateStr === $today) {
        $dateLabel = 'Today';
    } elseif ($dateStr === $tomorrow) {
        $dateLabel = 'Tomorrow';
    } else {
        $dateLabel = date('d M Y', $arrivalTs);
    }

    $timeDisplay = date('h:i A', $arrivalTs);
    $prepStartLabel = date('h:i A', $prepStartTs);
    if (date('Y-m-d', $prepStartTs) !== $today) {
        $prepStartLabel = date('d M, h:i A', $prepStartTs);
    }

    $isUrgent = false;
    if (in_array($normStatus, ['Served', 'Delivered'], true)) {
        $badgeClass = 'bg-success';
        $urgencyText = 'Completed';
    } elseif (in_array($normStatus, ['Cancelled', 'Rejected'], true)) {
        $badgeClass = 'bg-danger';
        $urgencyText = $normStatus;
    } elseif ($normStatus === 'Table Ready') {
        $badgeClass = 'bg-primary';
        $urgencyText = $minutesLeft <= 0 ? 'Guest Arriving / At Table' : "Ready • Arrives in {$minutesLeft}m";
    } elseif ($minutesLeft < -15) {
        $badgeClass = 'bg-danger';
        $urgencyText = 'Overdue by ' . abs($minutesLeft) . ' mins';
        $isUrgent = true;
    } elseif ($minutesLeft <= 0) {
        $badgeClass = 'bg-danger';
        $urgencyText = 'ARRIVING NOW!';
        $isUrgent = true;
    } elseif ($prepDeltaMinutes <= 0) {
        $badgeClass = 'bg-danger';
        $urgencyText = "PREP NOW • Arrives in {$minutesLeft}m";
        $isUrgent = true;
    } elseif ($prepDeltaMinutes <= 20) {
        $badgeClass = 'bg-warning text-dark';
        $urgencyText = "Prep in {$prepDeltaMinutes}m • Arrives in {$minutesLeft}m";
        $isUrgent = true;
    } else {
        $hours = intdiv($minutesLeft, 60);
        $mins = $minutesLeft % 60;
        $etaLabel = $hours > 0 ? "{$hours}h {$mins}m" : "{$mins}m";
        $badgeClass = 'bg-info text-dark';
        $urgencyText = "Scheduled (in {$etaLabel})";
    }

    return [
        'timestamp'        => $arrivalTs,
        'minutes_left'     => $minutesLeft,
        'prep_start_ts'    => $prepStartTs,
        'prep_start_label' => $prepStartLabel,
        'date_label'       => $dateLabel,
        'time_display'     => $timeDisplay,
        'visit_display'    => $dateLabel . ', ' . $timeDisplay,
        'badge_class'      => $badgeClass,
        'urgency_text'     => $urgencyText,
        'is_urgent'        => $isUrgent,
        'sort_key'         => $arrivalTs,
    ];
}

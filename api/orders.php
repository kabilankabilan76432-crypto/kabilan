<?php
// Royal Biryani Palace (BiryaniTrack) - Real-Time Orders & Receipt Sharing REST API Endpoint
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Notification.php';

$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    if (!isStaff()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    $status = $_GET['status'] ?? 'all';
    $orders = Order::getAllOrders($status);
    echo json_encode(['success' => true, 'data' => $orders]);
    exit;
}

if ($action === 'track') {
    $orderNo = trim($_GET['order'] ?? '');
    if (!empty($orderNo)) {
        $order = Order::findByOrderNumber($orderNo);
        if ($order) {
            $order['normalized_status'] = normalizeOrderStatus($order['order_status']);
            $order['formatted_updated_at'] = formatDateTime($order['updated_at'] ?? $order['created_at']);
            echo json_encode(['success' => true, 'data' => $order]);
            exit;
        }
    }
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}

if ($action === 'share_receipt' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderNo = trim($_POST['order_number'] ?? '');
    $order = !empty($orderNo) ? Order::findByOrderNumber($orderNo) : null;
    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found.']);
        exit;
    }
    if (($order['payment_status'] ?? '') !== 'Paid') {
        echo json_encode(['success' => false, 'message' => 'Receipt sharing is unlocked once the order is Paid.']);
        exit;
    }

    Notification::sendReceiptToMobile($order);
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $baseUrl = $scheme . '://' . $host . getAppUrl();
    $receiptText = buildShareReceiptText($order, $baseUrl);
    $waPhone = formatWhatsAppPhone($order['customer_phone']);

    echo json_encode([
        'success'      => true,
        'message'      => 'Paid receipt sent to mobile ' . $order['customer_phone'] . '!',
        'phone'        => $order['customer_phone'],
        'whatsapp_url' => 'https://wa.me/' . $waPhone . '?text=' . rawurlencode($receiptText),
        'sms_url'      => 'sms:' . $order['customer_phone'] . '?body=' . rawurlencode($receiptText),
        'receipt_text' => $receiptText
    ]);
    exit;
}

if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isStaff()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $orderId   = intval($_POST['order_id'] ?? 0);
    $newStatus = trim($_POST['status'] ?? '');
    $pStatus   = trim($_POST['payment_status'] ?? '');
    $staffNote = trim($_POST['staff_note'] ?? '');

    if ($orderId > 0 && !empty($newStatus)) {
        $success = Order::updateStatus($orderId, $newStatus, $pStatus ?: null, $staffNote);
        echo json_encode(['success' => $success]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);

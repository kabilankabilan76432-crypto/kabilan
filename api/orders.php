<?php
// BiryaniTrack - Real-Time Orders REST API Endpoint
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';

$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    $status = $_GET['status'] ?? 'all';
    $orders = Order::getAllOrders($status);
    echo json_encode(['success' => true, 'data' => $orders]);
    exit;
}

if ($action === 'track') {
    $orderNo = $_GET['order'] ?? '';
    if (!empty($orderNo)) {
        $order = Order::findByOrderNumber($orderNo);
        if ($order) {
            echo json_encode(['success' => true, 'data' => $order]);
            exit;
        }
    }
    echo json_encode(['success' => false, 'message' => 'Order not found']);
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

    if ($orderId > 0 && !empty($newStatus)) {
        $success = Order::updateStatus($orderId, $newStatus, $pStatus ?: null);
        echo json_encode(['success' => $success]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);

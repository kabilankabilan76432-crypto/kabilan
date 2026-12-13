<?php
// Royal Biryani Palace (BiryaniTrack) - Secure UPI Payment Gateway Verification API
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please sign in to your account to verify payment.']);
    exit;
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF security token. Refresh the page and retry.']);
    exit;
}

$action         = trim($_POST['action'] ?? 'verify');
$orderNumber    = trim($_POST['order_number'] ?? '');
$gatewayOrderId = trim($_POST['gateway_order_id'] ?? '');
$gatewaySig     = trim($_POST['gateway_signature'] ?? '');

if (empty($orderNumber)) {
    echo json_encode(['success' => false, 'message' => 'Missing order reference.']);
    exit;
}

$order = Order::findByOrderNumber($orderNumber);
if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found.']);
    exit;
}

if ($action === 'cancel') {
    Order::markPaymentFailed($order['id'], 'Customer cancelled UPI payment');
    if (!empty($_SESSION['pending_cart_backup'])) {
        $_SESSION['cart'] = $_SESSION['pending_cart_backup'];
        unset($_SESSION['pending_cart_backup']);
    }
    setFlash('warning', 'UPI payment was cancelled and your cart has been restored.');
    echo json_encode(['success' => true, 'redirect' => 'cart.php']);
    exit;
}

// Verify HMAC gateway signature before confirming order
if (!verifyPaymentSignature($order['order_number'], $order['total_amount'], $gatewayOrderId, $gatewaySig)) {
    echo json_encode(['success' => false, 'message' => 'Gateway signature mismatch! Payment could not be verified.']);
    exit;
}

$transactionId = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', trim($_POST['transaction_id'] ?? '')));
$upiApp        = trim($_POST['upi_app'] ?? 'Google Pay');
$upiVpa        = trim($_POST['upi_vpa'] ?? '');

if (strlen($transactionId) < 8) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid UPI UTR / Transaction ID (minimum 8 characters).']);
    exit;
}

$confirmed = Order::confirmOnlinePayment($order['id'], $transactionId, $upiApp, $upiVpa);
if ($confirmed) {
    unset($_SESSION['pending_cart_backup']);
    setFlash('success', 'Payment verified! Your order is confirmed and sent to the kitchen.');
    echo json_encode([
        'success'  => true,
        'message'  => 'Payment verified securely! Redirecting to order confirmation...',
        'redirect' => 'order_success.php?order=' . urlencode($order['order_number'])
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unable to verify payment. Please contact support.']);

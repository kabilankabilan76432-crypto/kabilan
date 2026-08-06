<?php
// BiryaniTrack - Customer Checkout Page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/User.php';

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    header('Location: menu.php');
    exit;
}

$user = currentUser();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['customer_name'] ?? '');
    $phone   = trim($_POST['customer_phone'] ?? '');
    $address = trim($_POST['delivery_address'] ?? '');
    $payment = trim($_POST['payment_method'] ?? 'Cash on Delivery');
    $notes   = trim($_POST['notes'] ?? '');

    if (empty($name) || empty($phone) || empty($address)) {
        $error = 'Please complete all required contact and delivery address fields.';
    } else {
        // Format items for Order creation
        $orderItems = [];
        foreach ($cart as $it) {
            $orderItems[] = [
                'menu_item_id' => $it['id'],
                'item_name'    => $it['name'],
                'quantity'     => $it['quantity'],
                'unit_price'   => $it['price']
            ];
        }

        $customerId = $user['id'] ?? null;
        $createdOrder = Order::create($customerId, $name, $phone, $address, $orderItems, $payment, $notes);

        if ($createdOrder) {
            // Clear cart
            unset($_SESSION['cart']);
            setFlash('success', 'Order placed successfully! Kitchen is preparing your Biryani.');
            header('Location: order_success.php?order=' . urlencode($createdOrder['order_number']));
            exit;
        } else {
            $error = 'Order creation failed. Please try again.';
        }
    }
}

$pageTitle = 'Checkout - BiryaniTrack';
require_once __DIR__ . '/../includes/header.php';

$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += floatval($item['price']) * intval($item['quantity']);
}
$tax = $subtotal * 0.05;
$total = $subtotal + $tax;
?>

<div class="container py-4">
    <div class="mb-4">
        <h2 class="fw-bold"><i class="bi bi-truck text-warning me-2"></i> Delivery & Checkout</h2>
        <p class="text-muted small">Provide your contact info & delivery address</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger shadow-sm mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="checkout.php">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card custom-card shadow-sm mb-4">
                    <div class="card-header bg-dark text-white p-3 fw-bold fs-5">
                        <i class="bi bi-geo-alt me-2"></i> Delivery Details
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label for="customer_name" class="form-label fw-semibold">Full Name *</label>
                            <input type="text" class="form-control" id="customer_name" name="customer_name" required value="<?php echo htmlspecialchars($_POST['customer_name'] ?? ($user['name'] ?? '')); ?>">
                        </div>

                        <div class="mb-3">
                            <label for="customer_phone" class="form-label fw-semibold">Phone Number *</label>
                            <input type="tel" class="form-control" id="customer_phone" name="customer_phone" placeholder="10-digit mobile number" required value="<?php echo htmlspecialchars($_POST['customer_phone'] ?? ''); ?>">
                        </div>

                        <div class="mb-3">
                            <label for="delivery_address" class="form-label fw-semibold">Delivery Address *</label>
                            <textarea class="form-control" id="delivery_address" name="delivery_address" rows="3" placeholder="House/Flat No, Street Name, Landmark, Area" required><?php echo htmlspecialchars($_POST['delivery_address'] ?? ''); ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label fw-semibold">Special Instructions for Kitchen (Optional)</label>
                            <input type="text" class="form-control" id="notes" name="notes" placeholder="e.g. Extra spicy, less oil, call on arrival">
                        </div>
                    </div>
                </div>

                <div class="card custom-card shadow-sm">
                    <div class="card-header bg-dark text-white p-3 fw-bold fs-5">
                        <i class="bi bi-credit-card me-2"></i> Payment Selection
                    </div>
                    <div class="card-body p-4">
                        <div class="form-check mb-3 p-3 border rounded">
                            <input class="form-check-input" type="radio" name="payment_method" id="payCOD" value="Cash on Delivery" checked>
                            <label class="form-check-input-label fw-bold" for="payCOD">
                                <i class="bi bi-cash-coin me-2 text-success fs-5"></i> Cash / Pay on Delivery
                            </label>
                            <small class="text-muted d-block ms-4">Pay via cash or UPI to the delivery executive upon arrival.</small>
                        </div>

                        <div class="form-check mb-3 p-3 border rounded">
                            <input class="form-check-input" type="radio" name="payment_method" id="payUPI" value="UPI Instant">
                            <label class="form-check-input-label fw-bold" for="payUPI">
                                <i class="bi bi-qr-code-scan me-2 text-primary fs-5"></i> Instant UPI / GPay / PhonePe (Demo)
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card custom-card shadow-lg sticky-top" style="top: 80px;">
                    <div class="card-header bg-warning text-dark p-3 fw-bold fs-5">
                        Items in Your Order
                    </div>
                    <div class="card-body p-4">
                        <ul class="list-group list-group-flush mb-3">
                            <?php foreach ($cart as $item): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <h6 class="my-0 fw-bold"><?php echo htmlspecialchars($item['name']); ?></h6>
                                        <small class="text-muted">Qty: <?php echo $item['quantity']; ?> x <?php echo formatCurrency($item['price']); ?></small>
                                    </div>
                                    <span class="text-dark fw-bold"><?php echo formatCurrency($item['price'] * $item['quantity']); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Subtotal</span>
                            <span class="fw-semibold"><?php echo formatCurrency($subtotal); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">GST Tax (5%)</span>
                            <span class="fw-semibold"><?php echo formatCurrency($tax); ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-4 fs-4 fw-bold">
                            <span>Grand Total</span>
                            <span class="text-warning"><?php echo formatCurrency($total); ?></span>
                        </div>

                        <button type="submit" class="btn btn-primary-custom w-100 py-3 fs-6 fw-bold shadow">
                            <i class="bi bi-check-circle-fill me-2"></i> Confirm & Place Order
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

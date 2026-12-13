<?php
// Royal Biryani Palace (BiryaniTrack) - Secure Checkout Page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Customer.php';
require_once __DIR__ . '/../models/Offer.php';

// Only logged-in customers can proceed to checkout and order food
requireCustomerLogin('customer/checkout.php');

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    setFlash('warning', 'Your cart is empty. Please add dishes before checkout.');
    header('Location: menu.php');
    exit;
}

$user = currentUser();
$savedProfile = $user ? User::findById($user['id']) : null;
$savedCustomer = $user ? Customer::findByUserId($user['id']) : null;

// Calculate authoritative totals
$subtotal = 0.0;
foreach ($cart as $item) {
    $subtotal += floatval($item['price']) * intval($item['quantity']);
}

$appliedCoupon = $_SESSION['applied_coupon'] ?? '';
$discountAmount = 0.0;
if (!empty($appliedCoupon)) {
    $couponCheck = Offer::validateCoupon($appliedCoupon, $subtotal);
    if ($couponCheck['valid']) {
        $discountAmount = $couponCheck['discount'];
    } else {
        $appliedCoupon = '';
        unset($_SESSION['applied_coupon']);
    }
}

$taxableSubtotal = max(0, $subtotal - $discountAmount);
$tax = round($taxableSubtotal * 0.05, 2);
$deliveryCharge = calculateDeliveryCharge($subtotal);
$total = round($taxableSubtotal + $tax + $deliveryCharge, 2);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please refresh and try again.';
    } else {
        $name    = trim($_POST['customer_name'] ?? '');
        $phone   = preg_replace('/\s+/', '', trim($_POST['customer_phone'] ?? ''));
        $email   = trim($_POST['customer_email'] ?? '');
        $address = trim($_POST['delivery_address'] ?? '');
        $payment = trim($_POST['payment_method'] ?? 'Cash on Delivery');
        $notes   = trim($_POST['notes'] ?? '');
        $saveAddress = isset($_POST['save_address']);

        $allowedPayments = ['Google Pay (GPay / UPI)', 'Other UPI Apps', 'Cash on Delivery'];
        if (!in_array($payment, $allowedPayments, true)) {
            $payment = 'Cash on Delivery';
        }

        if (empty($name) || empty($phone) || empty($address)) {
            $error = 'Please complete your Name, Mobile Number, and Delivery Address.';
        } elseif (!preg_match('/^[0-9+\-]{10,15}$/', $phone)) {
            $error = 'Please enter a valid 10-digit mobile number.';
        } else {
            if ($user && $saveAddress) {
                User::updateProfile($user['id'], $name, $email ?: $user['email'], $phone, $address);
                $_SESSION['user_phone'] = $phone;
            }

            $orderItems = [];
            foreach ($cart as $it) {
                $orderItems[] = [
                    'menu_item_id' => $it['id'],
                    'item_name'    => $it['name'],
                    'quantity'     => $it['quantity'],
                    'unit_price'   => $it['price']
                ];
            }

            $isOnlineUPI = ($payment !== 'Cash on Delivery');
            $initialStatus = $isOnlineUPI ? 'Awaiting Payment' : 'Order Placed';

            $createdOrder = Order::create(
                $user['id'] ?? null,
                $name,
                $phone,
                $address,
                $orderItems,
                $payment,
                $notes,
                $email,
                $appliedCoupon ?: null,
                $discountAmount,
                $deliveryCharge,
                $initialStatus
            );

            if ($createdOrder) {
                if ($isOnlineUPI) {
                    $_SESSION['pending_cart_backup'] = $cart;
                    unset($_SESSION['cart'], $_SESSION['applied_coupon']);
                    $gpayQuery = ($payment === 'Google Pay (GPay / UPI)') ? '&method=gpay&auto_gpay=1' : '&method=upi';
                    header('Location: payment.php?order=' . urlencode($createdOrder['order_number']) . $gpayQuery);
                    exit;
                } else {
                    unset($_SESSION['cart'], $_SESSION['applied_coupon']);
                    setFlash('success', 'Order placed successfully! We have sent your order confirmation.');
                    header('Location: order_success.php?order=' . urlencode($createdOrder['order_number']));
                    exit;
                }
            } else {
                $error = 'Could not create order. Please try again.';
            }
        }
    }
}

$prefillName = $_POST['customer_name'] ?? ($savedProfile['name'] ?? '');
$prefillPhone = $_POST['customer_phone'] ?? ($savedProfile['phone'] ?? ($savedCustomer['phone'] ?? ''));
$prefillEmail = $_POST['customer_email'] ?? ($savedProfile['email'] ?? '');
$prefillAddress = $_POST['delivery_address'] ?? ($savedProfile['address'] ?? ($savedCustomer['address'] ?? ''));

$pageTitle = 'Secure Checkout - Royal Biryani Palace';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="mb-4 pb-3 border-bottom">
        <h2 class="fw-bold mb-1"><i class="bi bi-shield-check text-orange me-2"></i> Secure Checkout</h2>
        <p class="text-muted small mb-0">Confirm delivery details and pay securely via Google Pay / UPI or Cash on Delivery</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger shadow-sm mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="checkout.php">
        <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card custom-card shadow-sm mb-4">
                    <div class="card-header bg-brown-dark text-white p-3 fw-bold fs-5">
                        <i class="bi bi-geo-alt-fill text-gold me-2"></i> Delivery Details
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="customer_name" class="form-label fw-semibold">Full Name *</label>
                                <input type="text" class="form-control" id="customer_name" name="customer_name" required value="<?php echo htmlspecialchars($prefillName); ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="customer_phone" class="form-label fw-semibold">Mobile Number (for SMS alerts) *</label>
                                <input type="tel" class="form-control" id="customer_phone" name="customer_phone" placeholder="10-digit mobile number" required value="<?php echo htmlspecialchars($prefillPhone); ?>">
                            </div>
                            <div class="col-12">
                                <label for="customer_email" class="form-label fw-semibold">Email Address (for Email receipt)</label>
                                <input type="email" class="form-control" id="customer_email" name="customer_email" placeholder="name@example.com" value="<?php echo htmlspecialchars($prefillEmail); ?>">
                            </div>
                            <div class="col-12">
                                <label for="delivery_address" class="form-label fw-semibold">Delivery Address *</label>
                                <textarea class="form-control" id="delivery_address" name="delivery_address" rows="3" placeholder="House/Flat No, Street Name, Landmark, Area" required><?php echo htmlspecialchars($prefillAddress); ?></textarea>
                            </div>
                            <?php if ($user): ?>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="save_address" name="save_address" checked>
                                        <label class="form-check-label small fw-semibold" for="save_address">
                                            Save this delivery address to my profile for future orders
                                        </label>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div class="col-12">
                                <label for="notes" class="form-label fw-semibold">Cooking / Delivery Instructions (Optional)</label>
                                <input type="text" class="form-control" id="notes" name="notes" placeholder="e.g. Extra spicy, ring doorbell on arrival" value="<?php echo htmlspecialchars($_POST['notes'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Method Selection -->
                <div class="card custom-card shadow-sm">
                    <div class="card-header bg-brand-black text-white p-3 fw-bold fs-5">
                        <i class="bi bi-credit-card-2-front text-gold me-2"></i> Select Payment Method
                    </div>
                    <div class="card-body p-4">
                        <label class="d-block p-3 border rounded-3 mb-3 cursor-pointer">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="payGPay" value="Google Pay (GPay / UPI)" checked>
                                <span class="form-check-label fw-bold d-flex align-items-center justify-content-between">
                                    <span><i class="bi bi-google me-2 text-primary fs-5"></i> Google Pay (GPay / UPI)</span>
                                    <span class="badge bg-success">Instant QR &amp; Link</span>
                                </span>
                                <small class="text-muted d-block mt-1">Pay via Google Pay QR Code or UPI payment link with secure payment gateway verification.</small>
                            </div>
                        </label>

                        <label class="d-block p-3 border rounded-3 mb-3 cursor-pointer">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="payOtherUPI" value="Other UPI Apps">
                                <span class="form-check-label fw-bold d-flex align-items-center justify-content-between">
                                    <span><i class="bi bi-qr-code-scan me-2 text-orange fs-5"></i> Other UPI Apps (PhonePe / Paytm / BHIM)</span>
                                    <span class="badge bg-warning text-dark">UPI Verified</span>
                                </span>
                                <small class="text-muted d-block mt-1">Scan dynamic UPI QR or open any UPI app on your phone.</small>
                            </div>
                        </label>

                        <label class="d-block p-3 border rounded-3 cursor-pointer">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="payCOD" value="Cash on Delivery">
                                <span class="form-check-label fw-bold d-flex align-items-center justify-content-between">
                                    <span><i class="bi bi-cash-coin me-2 text-success fs-5"></i> Cash on Delivery</span>
                                    <span class="badge bg-secondary">Pay at Doorstep</span>
                                </span>
                                <small class="text-muted d-block mt-1">Pay cash when your hot Biryani arrives at your doorstep.</small>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card custom-card shadow-lg sticky-top" style="top: 85px;">
                    <div class="card-header bg-warning text-dark p-3 fw-bold fs-5">
                        <i class="bi bi-receipt me-2"></i> Order Summary
                    </div>
                    <div class="card-body p-4">
                        <ul class="list-group list-group-flush mb-3">
                            <?php foreach ($cart as $item): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <h6 class="my-0 fw-bold"><?php echo htmlspecialchars($item['name']); ?></h6>
                                        <small class="text-muted">Qty: <?php echo intval($item['quantity']); ?> &times; <?php echo formatCurrency($item['price']); ?></small>
                                    </div>
                                    <span class="fw-bold"><?php echo formatCurrency($item['price'] * $item['quantity']); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Subtotal</span>
                            <span class="fw-semibold"><?php echo formatCurrency($subtotal); ?></span>
                        </div>
                        <?php if ($discountAmount > 0): ?>
                            <div class="d-flex justify-content-between mb-2 text-success">
                                <span>Coupon (<?php echo htmlspecialchars($appliedCoupon); ?>)</span>
                                <span class="fw-bold">-<?php echo formatCurrency($discountAmount); ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">GST Tax (5%)</span>
                            <span class="fw-semibold"><?php echo formatCurrency($tax); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Delivery Charge</span>
                            <span class="fw-semibold <?php echo $deliveryCharge == 0 ? 'text-success' : ''; ?>">
                                <?php echo $deliveryCharge == 0 ? 'FREE' : formatCurrency($deliveryCharge); ?>
                            </span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-4 fs-4 fw-bold">
                            <span>Total Payable</span>
                            <span class="text-orange"><?php echo formatCurrency($total); ?></span>
                        </div>

                        <button type="submit" id="checkoutSubmitBtn" class="btn btn-primary-custom w-100 py-3 fs-6 fw-bold shadow">
                            <i class="bi bi-google me-2"></i> Access Google Pay (GPay) &amp; Pay <?php echo formatCurrency($total); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const submitBtn = document.getElementById('checkoutSubmitBtn');
    const totalFormatted = <?php echo json_encode(formatCurrency($total)); ?>;

    function updatePayBtn() {
        const selected = document.querySelector('input[name="payment_method"]:checked');
        if (!selected || !submitBtn) return;
        if (selected.value === 'Google Pay (GPay / UPI)') {
            submitBtn.innerHTML = `<i class="bi bi-google me-2"></i> Access Google Pay (GPay) &amp; Pay ${totalFormatted}`;
        } else if (selected.value === 'Other UPI Apps') {
            submitBtn.innerHTML = `<i class="bi bi-qr-code-scan me-2"></i> Open UPI Gateway &amp; Pay ${totalFormatted}`;
        } else {
            submitBtn.innerHTML = `<i class="bi bi-check-circle-fill me-2"></i> Confirm &amp; Place COD Order (${totalFormatted})`;
        }
    }

    document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
        radio.addEventListener('change', updatePayBtn);
    });
    updatePayBtn();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

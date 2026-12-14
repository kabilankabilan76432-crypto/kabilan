<?php
// Royal Biryani Palace (BiryaniTrack) - Secure Checkout (Home Delivery & Hotel Dine-In Pre-Booking)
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

if (isset($_GET['mode'])) {
    $_SESSION['order_type'] = ($_GET['mode'] === 'prebook') ? 'Dine-In Pre-Booking' : 'Delivery';
}
$selectedOrderType = $_POST['order_type'] ?? ($_SESSION['order_type'] ?? 'Delivery');
if (!in_array($selectedOrderType, ['Delivery', 'Dine-In Pre-Booking'], true)) {
    $selectedOrderType = 'Delivery';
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
$deliveryChargeForDelivery = calculateDeliveryCharge($subtotal, 'Delivery');
$deliveryCharge = ($selectedOrderType === 'Dine-In Pre-Booking') ? 0.00 : $deliveryChargeForDelivery;
$total = round($taxableSubtotal + $tax + $deliveryCharge, 2);
$totalForDelivery = round($taxableSubtotal + $tax + $deliveryChargeForDelivery, 2);
$totalForPrebook  = round($taxableSubtotal + $tax, 2);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please refresh and try again.';
    } else {
        $orderType       = ($_POST['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking' ? 'Dine-In Pre-Booking' : 'Delivery';
        $_SESSION['order_type'] = $orderType;

        $name            = trim($_POST['customer_name'] ?? '');
        $phone           = preg_replace('/\s+/', '', trim($_POST['customer_phone'] ?? ''));
        $email           = trim($_POST['customer_email'] ?? '');
        $address         = trim($_POST['delivery_address'] ?? '');
        $payment         = trim($_POST['payment_method'] ?? 'Cash on Delivery');
        $notes           = trim($_POST['notes'] ?? '');
        $saveAddress     = isset($_POST['save_address']);

        $visitDate       = trim($_POST['visit_date'] ?? date('Y-m-d'));
        $visitTime       = trim($_POST['visit_time'] ?? '');
        $guestCount      = max(1, min(30, intval($_POST['guest_count'] ?? 2)));
        $tablePreference = trim($_POST['table_preference'] ?? 'Family Dining Hall');

        $allowedPayments = ['Google Pay (GPay / UPI)', 'Other UPI Apps', 'Cash on Delivery', 'Pay at Hotel'];
        if (!in_array($payment, $allowedPayments, true)) {
            $payment = ($orderType === 'Dine-In Pre-Booking') ? 'Pay at Hotel' : 'Cash on Delivery';
        }
        if ($orderType === 'Dine-In Pre-Booking' && $payment === 'Cash on Delivery') {
            $payment = 'Pay at Hotel';
        }

        if (empty($name) || empty($phone)) {
            $error = 'Please enter your Name and Mobile Number.';
        } elseif (!preg_match('/^[0-9+\-]{10,15}$/', $phone)) {
            $error = 'Please enter a valid 10-digit mobile number.';
        } elseif ($orderType === 'Delivery' && empty($address)) {
            $error = 'Please enter your Delivery Address.';
        } elseif ($orderType === 'Dine-In Pre-Booking' && (empty($visitDate) || empty($visitTime))) {
            $error = 'Please choose your Arrival Date and Time for Hotel Dine-In Pre-Booking.';
        } elseif ($orderType === 'Dine-In Pre-Booking' && $visitDate < date('Y-m-d')) {
            $error = 'Pre-booking visit date cannot be in the past.';
        } elseif ($orderType === 'Dine-In Pre-Booking' && strtotime($visitDate . ' ' . $visitTime) === false) {
            $error = 'Please enter a valid arrival time for your Hotel Pre-Booking.';
        } else {
            if ($orderType === 'Delivery' && $user && $saveAddress) {
                User::updateProfile($user['id'], $name, $email ?: $user['email'], $phone, $address);
                $_SESSION['user_phone'] = $phone;
            }

            if ($orderType === 'Dine-In Pre-Booking') {
                $formattedVisitTime = formatVisitTimeDisplay($visitTime);
                $finalAddress = 'Hotel Dine-In: ' . RESTAURANT_ADDRESS . " | Arrival: {$visitDate} at {$formattedVisitTime} ({$guestCount} Guests, {$tablePreference})";
                $finalDeliveryCharge = 0.00;
            } else {
                $finalAddress = $address;
                $finalDeliveryCharge = $deliveryChargeForDelivery;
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

            $isOnlineUPI = !in_array($payment, ['Cash on Delivery', 'Pay at Hotel'], true);
            $initialStatus = $isOnlineUPI ? 'Awaiting Payment' : 'Order Placed';

            $createdOrder = Order::create(
                $user['id'] ?? null,
                $name,
                $phone,
                $finalAddress,
                $orderItems,
                $payment,
                $notes,
                $email,
                $appliedCoupon ?: null,
                $discountAmount,
                $finalDeliveryCharge,
                $initialStatus,
                [
                    'order_type'       => $orderType,
                    'visit_date'       => ($orderType === 'Dine-In Pre-Booking') ? $visitDate : null,
                    'visit_time'       => ($orderType === 'Dine-In Pre-Booking') ? $visitTime : null,
                    'guest_count'      => $guestCount,
                    'table_preference' => ($orderType === 'Dine-In Pre-Booking') ? $tablePreference : null,
                ]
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
                    setFlash('success', $orderType === 'Dine-In Pre-Booking'
                        ? 'Dine-In Pre-Booking confirmed! We will have your table & Biryani ready for your arrival.'
                        : 'Order placed successfully! We have sent your order confirmation.');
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

// Default arrival time: current IST time + 45 mins rounded up to 15-min interval
$defaultTs = (int)(ceil((time() + 2700) / 900) * 900);
$defaultVisitTime24 = date('H:i', $defaultTs);
$prevVisitTime = $_POST['visit_time'] ?? $defaultVisitTime24;
if (!preg_match('/^\d{2}:\d{2}$/', $prevVisitTime) && strtotime('1970-01-01 ' . $prevVisitTime) !== false) {
    $prevVisitTime = date('H:i', strtotime('1970-01-01 ' . $prevVisitTime));
}
$quickTimeChips = [
    '12:30' => '12:30 PM',
    '13:30' => '01:30 PM',
    '16:00' => '04:00 PM',
    '19:30' => '07:30 PM',
    '20:30' => '08:30 PM',
    '21:30' => '09:30 PM',
];

$pageTitle = 'Secure Checkout - Royal Biryani Palace';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="mb-4 pb-3 border-bottom">
        <h2 class="font-serif fw-bold mb-1"><i class="bi bi-shield-check text-orange me-2"></i> Checkout &amp; Hotel Pre-Booking</h2>
        <p class="text-muted small mb-0">Choose Home Delivery or Pre-Book your meal to dine fresh at our hotel</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger shadow-sm mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="checkout.php" id="checkoutForm">
        <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">

        <div class="row g-4">
            <div class="col-lg-7">
                <!-- 1. Dining / Order Mode Selection -->
                <div class="card custom-card shadow-sm mb-4">
                    <div class="card-header bg-brand-black text-white p-3 fw-bold fs-5">
                        <i class="bi bi-calendar2-check-fill text-gold me-2"></i> Choose How You Want Your Biryani
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="d-block p-3 border rounded-3 h-100 cursor-pointer">
                                    <div class="form-check">
                                        <input class="form-check-input order-type-radio" type="radio" name="order_type" id="modeDelivery" value="Delivery" <?php echo $selectedOrderType === 'Delivery' ? 'checked' : ''; ?>>
                                        <span class="form-check-label fw-bold d-block">
                                            <i class="bi bi-truck text-orange me-1"></i> Home Delivery
                                        </span>
                                        <small class="text-muted d-block mt-1">Delivered hot to your doorstep (<?php echo $deliveryChargeForDelivery == 0 ? 'FREE' : formatCurrency($deliveryChargeForDelivery); ?>).</small>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-6">
                                <label class="d-block p-3 border border-warning rounded-3 h-100 cursor-pointer" style="background: rgba(212, 175, 55, 0.08);">
                                    <div class="form-check">
                                        <input class="form-check-input order-type-radio" type="radio" name="order_type" id="modePrebook" value="Dine-In Pre-Booking" <?php echo $selectedOrderType === 'Dine-In Pre-Booking' ? 'checked' : ''; ?>>
                                        <span class="form-check-label fw-bold d-flex justify-content-between align-items-center">
                                            <span><i class="bi bi-cup-hot-fill text-gold me-1"></i> Hotel Dine-In Pre-Book</span>
                                            <span class="badge bg-success">₹0 Fee</span>
                                        </span>
                                        <small class="text-muted d-block mt-1">Order ahead, reserve your time &amp; table, and arrive at our hotel to enjoy it fresh!</small>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Customer Contact & Delivery / Hotel Reservation Details -->
                <div class="card custom-card shadow-sm mb-4">
                    <div class="card-header bg-brown-dark text-white p-3 fw-bold fs-5">
                        <i class="bi bi-person-lines-fill text-gold me-2"></i> Contact &amp; Booking Details
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="customer_name" class="form-label fw-semibold">Full Name *</label>
                                <input type="text" class="form-control" id="customer_name" name="customer_name" required value="<?php echo htmlspecialchars($prefillName); ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="customer_phone" class="form-label fw-semibold">Mobile Number (for SMS / Receipt) *</label>
                                <input type="tel" class="form-control" id="customer_phone" name="customer_phone" placeholder="10-digit mobile number" required value="<?php echo htmlspecialchars($prefillPhone); ?>">
                            </div>
                            <div class="col-12">
                                <label for="customer_email" class="form-label fw-semibold">Email Address (for Email confirmation)</label>
                                <input type="email" class="form-control" id="customer_email" name="customer_email" placeholder="name@example.com" value="<?php echo htmlspecialchars($prefillEmail); ?>">
                            </div>
                        </div>

                        <!-- Delivery Address Block -->
                        <div id="deliveryFieldsBlock" class="mt-3 <?php echo $selectedOrderType === 'Dine-In Pre-Booking' ? 'd-none' : ''; ?>">
                            <div class="mb-3">
                                <label for="delivery_address" class="form-label fw-semibold">Delivery Address *</label>
                                <textarea class="form-control" id="delivery_address" name="delivery_address" rows="3" placeholder="House/Flat No, Street Name, Landmark, Area"><?php echo htmlspecialchars($prefillAddress); ?></textarea>
                            </div>
                            <?php if ($user): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="save_address" name="save_address" checked>
                                    <label class="form-check-label small fw-semibold" for="save_address">
                                        Save this delivery address to my profile for future orders
                                    </label>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Hotel Dine-In Pre-Booking Block -->
                        <div id="prebookFieldsBlock" class="mt-3 p-3 rounded-3 border border-warning <?php echo $selectedOrderType === 'Dine-In Pre-Booking' ? '' : 'd-none'; ?>" style="background: rgba(212, 175, 55, 0.08);">
                            <h6 class="fw-bold text-gold mb-2"><i class="bi bi-building me-1"></i> Hotel Reservation &amp; Arrival Details</h6>
                            <p class="small text-muted mb-3">
                                <strong>Venue:</strong> <?php echo RESTAURANT_NAME; ?> &mdash; <?php echo RESTAURANT_ADDRESS; ?>
                            </p>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="visit_date" class="form-label small fw-bold">Visit Date *</label>
                                    <input type="date" class="form-control" id="visit_date" name="visit_date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($_POST['visit_date'] ?? date('Y-m-d')); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="visit_time" class="form-label small fw-bold">Exact Arrival Time (Kitchen Preps 25m Prior) *</label>
                                    <input type="time" class="form-control" id="visit_time" name="visit_time" value="<?php echo htmlspecialchars($prevVisitTime); ?>">
                                    <div class="d-flex flex-wrap gap-1 mt-2">
                                        <?php foreach ($quickTimeChips as $val24 => $label12): ?>
                                            <button type="button" class="btn btn-outline-warning btn-sm py-0 px-2 quick-time-chip" data-time="<?php echo $val24; ?>" style="font-size: 0.72rem;">
                                                <?php echo $label12; ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="guest_count" class="form-label small fw-bold">Number of Guests *</label>
                                    <input type="number" class="form-control" id="guest_count" name="guest_count" min="1" max="30" value="<?php echo intval($_POST['guest_count'] ?? 2); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="table_preference" class="form-label small fw-bold">Seating Preference</label>
                                    <select class="form-select" id="table_preference" name="table_preference">
                                        <?php
                                        $prevPref = $_POST['table_preference'] ?? 'Family Dining Hall';
                                        foreach (['Family Dining Hall', 'Royal AC Lounge', 'Garden Courtyard', 'VIP Private Booth'] as $pref):
                                        ?>
                                            <option value="<?php echo $pref; ?>" <?php echo $prevPref === $pref ? 'selected' : ''; ?>><?php echo $pref; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3">
                            <label for="notes" class="form-label fw-semibold">Special Instructions (Optional)</label>
                            <input type="text" class="form-control" id="notes" name="notes" placeholder="e.g. Extra spicy, keep baby chair ready, birthday dessert" value="<?php echo htmlspecialchars($_POST['notes'] ?? ''); ?>">
                        </div>
                    </div>
                </div>

                <!-- 3. Payment Method Selection -->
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
                                <small class="text-muted d-block mt-1">Pay upfront via Google Pay QR Code or UPI link with instant paid receipt to your mobile.</small>
                            </div>
                        </label>

                        <label class="d-block p-3 border rounded-3 mb-3 cursor-pointer">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="payOtherUPI" value="Other UPI Apps">
                                <span class="form-check-label fw-bold d-flex align-items-center justify-content-between">
                                    <span><i class="bi bi-qr-code-scan me-2 text-orange fs-5"></i> Other UPI Apps (PhonePe / Paytm / BHIM)</span>
                                    <span class="badge bg-warning text-dark">UPI Verified</span>
                                </span>
                                <small class="text-muted d-block mt-1">Scan dynamic UPI QR or launch any UPI app on your phone.</small>
                            </div>
                        </label>

                        <label class="d-block p-3 border rounded-3 cursor-pointer">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="payCOD" value="Cash on Delivery">
                                <span class="form-check-label fw-bold d-flex align-items-center justify-content-between">
                                    <span id="codLabelTitle"><i class="bi bi-cash-coin me-2 text-success fs-5"></i> <?php echo $selectedOrderType === 'Dine-In Pre-Booking' ? 'Pay at Hotel Counter' : 'Cash on Delivery'; ?></span>
                                    <span class="badge bg-secondary" id="codBadgeText"><?php echo $selectedOrderType === 'Dine-In Pre-Booking' ? 'Pay When You Dine' : 'Pay at Doorstep'; ?></span>
                                </span>
                                <small class="text-muted d-block mt-1" id="codHelpText">
                                    <?php echo $selectedOrderType === 'Dine-In Pre-Booking' ? 'Pay by cash, card, or UPI at the hotel counter after enjoying your meal.' : 'Pay cash when your hot Biryani arrives at your doorstep.'; ?>
                                </small>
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
                            <span class="text-muted">Booking Type</span>
                            <span class="badge bg-dark text-gold" id="summaryModeBadge"><?php echo htmlspecialchars($selectedOrderType); ?></span>
                        </div>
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
                            <span id="summaryDeliveryVal" class="fw-semibold <?php echo $deliveryCharge == 0 ? 'text-success' : ''; ?>">
                                <?php echo $deliveryCharge == 0 ? 'FREE' : formatCurrency($deliveryCharge); ?>
                            </span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-4 fs-4 fw-bold">
                            <span>Total Payable</span>
                            <span class="text-orange" id="summaryGrandTotal"><?php echo formatCurrency($total); ?></span>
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
    const deliveryBlock = document.getElementById('deliveryFieldsBlock');
    const prebookBlock = document.getElementById('prebookFieldsBlock');
    const deliveryAddrInput = document.getElementById('delivery_address');
    const visitDateInput = document.getElementById('visit_date');
    const visitTimeInput = document.getElementById('visit_time');
    const summaryModeBadge = document.getElementById('summaryModeBadge');
    const summaryDeliveryVal = document.getElementById('summaryDeliveryVal');
    const summaryGrandTotal = document.getElementById('summaryGrandTotal');
    const codLabelTitle = document.getElementById('codLabelTitle');
    const codBadgeText = document.getElementById('codBadgeText');
    const codHelpText = document.getElementById('codHelpText');

    const totalDeliveryFmt = <?php echo json_encode(formatCurrency($totalForDelivery)); ?>;
    const totalPrebookFmt  = <?php echo json_encode(formatCurrency($totalForPrebook)); ?>;
    const deliveryFeeFmt   = <?php echo json_encode($deliveryChargeForDelivery == 0 ? 'FREE' : formatCurrency($deliveryChargeForDelivery)); ?>;

    function getCurrentOrderType() {
        const checked = document.querySelector('input[name="order_type"]:checked');
        return checked ? checked.value : 'Delivery';
    }

    function updateOrderModeUI() {
        const type = getCurrentOrderType();
        const isPrebook = (type === 'Dine-In Pre-Booking');

        if (isPrebook) {
            deliveryBlock.classList.add('d-none');
            prebookBlock.classList.remove('d-none');
            deliveryAddrInput.removeAttribute('required');
            if (visitDateInput) visitDateInput.setAttribute('required', 'required');
            if (visitTimeInput) visitTimeInput.setAttribute('required', 'required');
            summaryModeBadge.innerText = 'Dine-In Pre-Booking';
            summaryDeliveryVal.innerText = 'FREE (Hotel Dine-In)';
            summaryDeliveryVal.className = 'fw-bold text-success';
            summaryGrandTotal.innerText = totalPrebookFmt;
            codLabelTitle.innerHTML = '<i class="bi bi-cash-coin me-2 text-success fs-5"></i> Pay at Hotel Counter';
            codBadgeText.innerText = 'Pay When You Dine';
            codHelpText.innerText = 'Pay by cash, card, or UPI at the hotel counter when you arrive to dine.';
        } else {
            deliveryBlock.classList.remove('d-none');
            prebookBlock.classList.add('d-none');
            deliveryAddrInput.setAttribute('required', 'required');
            if (visitDateInput) visitDateInput.removeAttribute('required');
            if (visitTimeInput) visitTimeInput.removeAttribute('required');
            summaryModeBadge.innerText = 'Delivery';
            summaryDeliveryVal.innerText = deliveryFeeFmt;
            summaryDeliveryVal.className = 'fw-semibold' + (deliveryFeeFmt === 'FREE' ? ' text-success' : '');
            summaryGrandTotal.innerText = totalDeliveryFmt;
            codLabelTitle.innerHTML = '<i class="bi bi-cash-coin me-2 text-success fs-5"></i> Cash on Delivery';
            codBadgeText.innerText = 'Pay at Doorstep';
            codHelpText.innerText = 'Pay cash when your hot Biryani arrives at your doorstep.';
        }
        updatePayBtn();
    }

    function updatePayBtn() {
        const selected = document.querySelector('input[name="payment_method"]:checked');
        if (!selected || !submitBtn) return;
        const isPrebook = (getCurrentOrderType() === 'Dine-In Pre-Booking');
        const activeTotal = isPrebook ? totalPrebookFmt : totalDeliveryFmt;

        if (selected.value === 'Google Pay (GPay / UPI)') {
            submitBtn.innerHTML = `<i class="bi bi-google me-2"></i> Access Google Pay (GPay) &amp; Pay ${activeTotal}`;
        } else if (selected.value === 'Other UPI Apps') {
            submitBtn.innerHTML = `<i class="bi bi-qr-code-scan me-2"></i> Open UPI Gateway &amp; Pay ${activeTotal}`;
        } else {
            submitBtn.innerHTML = isPrebook
                ? `<i class="bi bi-calendar2-check-fill me-2"></i> Confirm Hotel Pre-Booking (${activeTotal})`
                : `<i class="bi bi-check-circle-fill me-2"></i> Confirm &amp; Place COD Order (${activeTotal})`;
        }
    }

    document.querySelectorAll('.order-type-radio').forEach(r => r.addEventListener('change', updateOrderModeUI));
    document.querySelectorAll('input[name="payment_method"]').forEach(r => r.addEventListener('change', updatePayBtn));
    document.querySelectorAll('.quick-time-chip').forEach(btn => {
        btn.addEventListener('click', function() {
            if (visitTimeInput) {
                visitTimeInput.value = this.getAttribute('data-time');
            }
        });
    });
    updateOrderModeUI();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

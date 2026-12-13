<?php
// Royal Biryani Palace (BiryaniTrack) - Secure Google Pay (GPay) & UPI Payment Gateway
$pageTitle = 'Google Pay / UPI Gateway - Royal Biryani Palace';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';

requireCustomerLogin('customer/menu.php');

$orderNo = trim($_GET['order'] ?? '');
$autoGpay = isset($_GET['auto_gpay']) && $_GET['auto_gpay'] === '1';
$order = !empty($orderNo) ? Order::findByOrderNumber($orderNo) : null;

if (!$order) {
    setFlash('danger', 'Invalid payment session.');
    header('Location: menu.php');
    exit;
}

if ($order['payment_status'] === 'Paid') {
    header('Location: order_success.php?order=' . urlencode($order['order_number']));
    exit;
}

$payment = $order['payment'] ?? null;
$gatewayOrderId = $payment['gateway_order_id'] ?? ('GW-' . $order['order_number']);
$gatewaySig = $payment['gateway_signature'] ?? generatePaymentSignature($order['order_number'], $order['total_amount'], $gatewayOrderId);

$amountFormatted = number_format((float)$order['total_amount'], 2, '.', '');
$upiParams = http_build_query([
    'pa' => MERCHANT_UPI_ID,
    'pn' => MERCHANT_UPI_NAME,
    'tr' => $gatewayOrderId,
    'tn' => 'Biryani Order ' . $order['order_number'],
    'am' => $amountFormatted,
    'cu' => 'INR'
]);
$upiLink  = 'upi://pay?' . $upiParams;
$gpayLink = 'tez://upi/pay?' . $upiParams;

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card custom-card shadow-lg overflow-hidden border-0">
                <div class="card-header bg-brand-black text-white p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                    <div>
                        <span class="badge bg-warning text-dark fw-bold mb-1"><i class="bi bi-shield-lock-fill me-1"></i> SECURE GOOGLE PAY / UPI GATEWAY</span>
                        <h4 class="fw-bold mb-0"><?php echo htmlspecialchars($order['payment_method']); ?></h4>
                        <small class="text-white-50">
                            Order Ref: <?php echo htmlspecialchars($order['order_number']); ?> • Receipt Mobile: <strong><?php echo htmlspecialchars($order['customer_phone']); ?></strong>
                        </small>
                    </div>
                    <div class="text-md-end mt-3 mt-md-0">
                        <small class="text-white-50 d-block">Amount to Pay</small>
                        <h2 class="fw-bold text-gold mb-0"><?php echo formatCurrency($order['total_amount']); ?></h2>
                    </div>
                </div>

                <div class="card-body p-4 p-md-5">
                    <?php if ($autoGpay || strpos($order['payment_method'], 'Google Pay') !== false): ?>
                        <div class="alert alert-primary border-primary d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-4">
                            <div>
                                <strong><i class="bi bi-google me-1"></i> Google Pay (GPay) Ready!</strong>
                                <span class="small d-block">Tap below to open Google Pay directly on your device, or scan the QR code &amp; verify below.</span>
                            </div>
                            <a href="<?php echo htmlspecialchars($gpayLink); ?>" id="launchGpayBtn" class="btn btn-primary fw-bold flex-shrink-0 shadow-sm">
                                <i class="bi bi-google me-1"></i> Open Google Pay (GPay)
                            </a>
                        </div>
                    <?php endif; ?>

                    <div class="row g-4 align-items-center">
                        <!-- Left: GPay / UPI QR Code & App Links -->
                        <div class="col-md-6 text-center border-end-md">
                            <h5 class="fw-bold mb-2">Scan QR with GPay / Any UPI App</h5>
                            <p class="text-muted small mb-3">
                                Scan for exact amount <strong><?php echo formatCurrency($order['total_amount']); ?></strong>. Once paid, your receipt is automatically shared to <strong><?php echo htmlspecialchars($order['customer_phone']); ?></strong>.
                            </p>

                            <div class="upi-qr-box mb-3">
                                <div id="upiQrContainer" class="d-flex justify-content-center align-items-center" style="width: 210px; height: 210px;"></div>
                            </div>

                            <div class="p-2 bg-light rounded border d-flex justify-content-between align-items-center mb-3 mx-auto" style="max-width: 310px;">
                                <span class="small fw-bold text-dark">UPI ID: <code><?php echo MERCHANT_UPI_ID; ?></code></span>
                                <button type="button" class="btn btn-sm btn-outline-dark" id="copyUpiBtn" data-upi="<?php echo MERCHANT_UPI_ID; ?>">
                                    <i class="bi bi-clipboard"></i> Copy
                                </button>
                            </div>

                            <div class="d-grid gap-2 mx-auto" style="max-width: 310px;">
                                <a href="<?php echo htmlspecialchars($gpayLink); ?>" id="gpayDeepLinkBtn" class="btn btn-primary fw-bold py-2">
                                    <i class="bi bi-google me-2"></i> Pay Now with Google Pay (GPay)
                                </a>
                                <a href="<?php echo htmlspecialchars($upiLink); ?>" class="btn btn-outline-dark btn-sm fw-semibold">
                                    <i class="bi bi-phone me-1"></i> Open PhonePe / Paytm / Any UPI App
                                </a>
                            </div>
                        </div>

                        <!-- Right: Payment Gateway Verification Panel -->
                        <div class="col-md-6">
                            <div class="p-4 rounded-4 bg-light border">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="fw-bold mb-0"><i class="bi bi-patch-check-fill text-success me-1"></i> Verify Payment</h5>
                                    <span class="badge bg-dark text-gold" id="gwTimer">09:59</span>
                                </div>
                                <p class="small text-muted mb-3">
                                    Order confirmation &amp; paid receipt sharing to <strong><?php echo htmlspecialchars($order['customer_phone']); ?></strong> activate immediately upon verification.
                                </p>

                                <div id="payStatusBox" class="alert d-none mb-3"></div>

                                <form id="upiVerifyForm">
                                    <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
                                    <input type="hidden" name="order_number" value="<?php echo htmlspecialchars($order['order_number']); ?>">
                                    <input type="hidden" name="gateway_order_id" value="<?php echo htmlspecialchars($gatewayOrderId); ?>">
                                    <input type="hidden" name="gateway_signature" value="<?php echo htmlspecialchars($gatewaySig); ?>">

                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">UPI App Used</label>
                                        <select name="upi_app" id="upiAppSelect" class="form-select form-select-sm">
                                            <option value="Google Pay" <?php echo strpos($order['payment_method'], 'Google Pay') !== false ? 'selected' : ''; ?>>Google Pay (GPay)</option>
                                            <option value="PhonePe">PhonePe</option>
                                            <option value="Paytm">Paytm</option>
                                            <option value="BHIM UPI">BHIM / Other UPI</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Your UPI ID (Optional)</label>
                                        <input type="text" name="upi_vpa" id="upiVpaInput" class="form-control form-control-sm" placeholder="e.g. yourname@okicici">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">12-Digit UPI Transaction / UTR Reference *</label>
                                        <input type="text" name="transaction_id" id="utrInput" class="form-control" placeholder="e.g. 429812345678" required minlength="8" maxlength="24">
                                        <small class="text-muted">Enter the UTR from your GPay / UPI receipt.</small>
                                    </div>

                                    <button type="submit" id="verifyBtn" class="btn btn-success w-100 fw-bold py-2 mb-2">
                                        <i class="bi bi-shield-check me-1"></i> Verify Payment &amp; Share Receipt
                                    </button>
                                </form>

                                <hr class="my-3">

                                <button type="button" id="simulateGpayBtn" class="btn btn-gold w-100 btn-sm fw-bold mb-2">
                                    <i class="bi bi-google me-1"></i> Authorize &amp; Verify GPay Payment (Instant Test)
                                </button>

                                <button type="button" id="cancelPayBtn" class="btn btn-outline-danger w-100 btn-sm">
                                    <i class="bi bi-x-circle me-1"></i> Cancel Payment &amp; Return to Cart
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const upiUri = <?php echo json_encode($upiLink); ?>;
    const gpayUri = <?php echo json_encode($gpayLink); ?>;
    const autoGpay = <?php echo json_encode($autoGpay); ?>;
    const qrContainer = document.getElementById('upiQrContainer');

    if (typeof QRCode !== 'undefined') {
        new QRCode(qrContainer, {
            text: upiUri,
            width: 200,
            height: 200,
            colorDark: '#1C100B',
            colorLight: '#FFFFFF',
            correctLevel: QRCode.CorrectLevel.M
        });
    } else {
        qrContainer.innerHTML = `<div class="p-3 text-center border rounded bg-light"><i class="bi bi-qr-code display-1 text-dark"></i><small class="d-block mt-2 fw-bold">${<?php echo json_encode(MERCHANT_UPI_ID); ?>}</small></div>`;
    }

    // Attempt GPay app launch on mobile devices when coming directly from GPay selection
    if (autoGpay && /Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) {
        setTimeout(() => {
            window.location.href = gpayUri;
        }, 400);
    }

    // Highlight verification box when GPay button is clicked on desktop
    ['launchGpayBtn', 'gpayDeepLinkBtn'].forEach(btnId => {
        const el = document.getElementById(btnId);
        if (el) {
            el.addEventListener('click', function() {
                showToast('Launching Google Pay (GPay)... Complete payment and verify below.', 'info');
                const utr = document.getElementById('utrInput');
                if (utr) utr.focus();
            });
        }
    });

    document.getElementById('copyUpiBtn').addEventListener('click', function() {
        const upi = this.dataset.upi;
        if (navigator.clipboard) {
            navigator.clipboard.writeText(upi);
        }
        showToast('Merchant UPI ID copied: ' + upi, 'success');
    });

    let secondsLeft = 599;
    const timerEl = document.getElementById('gwTimer');
    const timerInterval = setInterval(() => {
        secondsLeft = Math.max(0, secondsLeft - 1);
        const mins = String(Math.floor(secondsLeft / 60)).padStart(2, '0');
        const secs = String(secondsLeft % 60).padStart(2, '0');
        timerEl.innerText = mins + ':' + secs;
        if (secondsLeft === 0) clearInterval(timerInterval);
    }, 1000);

    const form = document.getElementById('upiVerifyForm');
    const statusBox = document.getElementById('payStatusBox');

    function submitVerification(txId) {
        const formData = new FormData(form);
        formData.set('action', 'verify');
        if (txId) formData.set('transaction_id', txId);

        statusBox.className = 'alert alert-info';
        statusBox.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Verifying payment with UPI gateway...';

        fetch('../api/payment.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                statusBox.className = 'alert alert-success fw-bold';
                statusBox.innerHTML = '<i class="bi bi-check-circle-fill me-2"></i> ' + data.message;
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 900);
            } else {
                statusBox.className = 'alert alert-danger';
                statusBox.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-2"></i> ' + (data.message || 'Verification failed.');
            }
        })
        .catch(() => {
            statusBox.className = 'alert alert-danger';
            statusBox.innerHTML = 'Network error while verifying payment.';
        });
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        submitVerification();
    });

    document.getElementById('simulateGpayBtn').addEventListener('click', function() {
        const randUtr = 'GPAY' + Date.now().toString().slice(-8);
        document.getElementById('upiAppSelect').value = 'Google Pay';
        document.getElementById('utrInput').value = randUtr;
        if (!document.getElementById('upiVpaInput').value) {
            document.getElementById('upiVpaInput').value = 'customer@okaxis';
        }
        submitVerification(randUtr);
    });

    document.getElementById('cancelPayBtn').addEventListener('click', function() {
        if (!confirm('Cancel this UPI payment and restore your cart?')) return;
        const formData = new FormData(form);
        formData.set('action', 'cancel');
        fetch('../api/payment.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            window.location.href = data.redirect || 'cart.php';
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

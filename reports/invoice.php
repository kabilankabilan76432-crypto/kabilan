<?php
// BiryaniTrack - Printable Tax Invoice View
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/Order.php';

$orderNo = $_GET['order'] ?? '';
$order = Order::findByOrderNumber($orderNo);

if (!$order) {
    die("Invalid Order Number");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Invoice - <?php echo htmlspecialchars($order['order_number']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: 'Inter', sans-serif; padding: 20px; }
        .invoice-card { background: #fff; border-radius: 12px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); max-width: 800px; margin: auto; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff; padding: 0; }
            .invoice-card { box-shadow: none; padding: 0; }
        }
    </style>
</head>
<body>

<div class="invoice-card printable-invoice">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
        <div>
            <h3 class="fw-bold text-warning mb-1"><i class="bi bi-fire"></i> BiryaniTrack</h3>
            <p class="text-muted small mb-0">Authentic Hyderabadi Biryani & Catering Service<br>GSTIN: 36AAACB1234F1Z5 | FSSAI: 13621000112233</p>
        </div>
        <div class="text-end">
            <h4 class="fw-bold mb-0">TAX INVOICE</h4>
            <span class="badge bg-warning text-dark px-3 py-2 fs-6 mt-1"><?php echo htmlspecialchars($order['order_number']); ?></span>
        </div>
    </div>

    <!-- Info Row -->
    <div class="row mb-4">
        <div class="col-6">
            <h6 class="fw-bold text-uppercase text-muted small">Billed To:</h6>
            <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($order['customer_name']); ?></h5>
            <p class="text-muted small mb-0">Phone: <?php echo htmlspecialchars($order['customer_phone']); ?></p>
            <p class="text-muted small mb-0">Address: <?php echo htmlspecialchars($order['delivery_address']); ?></p>
        </div>
        <div class="col-6 text-end">
            <h6 class="fw-bold text-uppercase text-muted small">Order Meta:</h6>
            <p class="mb-1"><strong>Type:</strong> <?php echo htmlspecialchars($order['order_type'] ?? 'Delivery'); ?></p>
            <?php if (($order['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking'): ?>
                <p class="mb-1"><strong>Visit Slot:</strong> <?php echo htmlspecialchars($order['visit_date'] ?? ''); ?> at <?php echo htmlspecialchars(formatVisitTimeDisplay($order['visit_time'] ?? '')); ?> (<?php echo intval($order['guest_count'] ?? 1); ?> Guests)</p>
                <?php if (!empty($order['assigned_table'])): ?>
                    <p class="mb-1"><strong>Assigned Table:</strong> <?php echo htmlspecialchars($order['assigned_table']); ?></p>
                <?php endif; ?>
            <?php endif; ?>
            <p class="mb-1"><strong>Invoice Date:</strong> <?php echo formatDateTime($order['created_at']); ?></p>
            <p class="mb-1"><strong>Payment Mode:</strong> <?php echo htmlspecialchars($order['payment_method']); ?></p>
            <p class="mb-0"><strong>Status:</strong> <?php echo htmlspecialchars($order['order_status']); ?></p>
        </div>
    </div>

    <!-- Items Table -->
    <table class="table table-bordered align-middle mb-4">
        <thead class="table-dark">
            <tr>
                <th>#</th>
                <th>Menu Item Description</th>
                <th class="text-center">Qty</th>
                <th class="text-end">Unit Price</th>
                <th class="text-end">Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php $i = 1; foreach ($order['items'] as $item): ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td class="fw-bold"><?php echo htmlspecialchars($item['item_name']); ?></td>
                    <td class="text-center"><?php echo $item['quantity']; ?></td>
                    <td class="text-end"><?php echo formatCurrency($item['unit_price']); ?></td>
                    <td class="text-end fw-bold"><?php echo formatCurrency($item['subtotal']); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Totals Summary -->
    <div class="row justify-content-end mb-4">
        <div class="col-6 col-md-5">
            <div class="p-3 bg-light rounded border">
                <div class="d-flex justify-content-between mb-2">
                    <span>Subtotal:</span>
                    <span><?php echo formatCurrency($order['subtotal']); ?></span>
                </div>
                <?php if (floatval($order['discount_amount'] ?? 0) > 0): ?>
                    <div class="d-flex justify-content-between mb-2 text-success">
                        <span>Discount (<?php echo htmlspecialchars($order['coupon_code'] ?? ''); ?>):</span>
                        <span>-<?php echo formatCurrency($order['discount_amount']); ?></span>
                    </div>
                <?php endif; ?>
                <div class="d-flex justify-content-between mb-2">
                    <span>GST (5%):</span>
                    <span><?php echo formatCurrency($order['tax_amount']); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Delivery Charge:</span>
                    <span><?php echo floatval($order['delivery_charge'] ?? 0) == 0 ? 'FREE' : formatCurrency($order['delivery_charge']); ?></span>
                </div>
                <hr>
                <div class="d-flex justify-content-between fs-5 fw-bold text-dark">
                    <span>Total Amount:</span>
                    <span class="text-warning"><?php echo formatCurrency($order['total_amount']); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer Note & Action Buttons -->
    <?php
    $isPaid = (($order['payment_status'] ?? '') === 'Paid');
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $baseUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . getAppUrl();
    $receiptText = buildShareReceiptText($order, $baseUrl);
    $waPhone = formatWhatsAppPhone($order['customer_phone']);
    ?>
    <div class="text-center pt-3 border-top">
        <p class="text-muted small mb-3">Thank you for dining with <?php echo RESTAURANT_NAME; ?>! We hope you loved our authentic Dum Biryani.</p>
        <div class="no-print d-flex flex-wrap justify-content-center gap-2">
            <button class="btn btn-primary-custom px-4" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print Invoice / Save PDF</button>
            <?php if ($isPaid): ?>
                <a href="<?php echo htmlspecialchars('https://wa.me/' . $waPhone . '?text=' . rawurlencode($receiptText)); ?>" target="_blank" class="btn btn-success px-4">
                    <i class="bi bi-whatsapp me-1"></i> Share Receipt to <?php echo htmlspecialchars($order['customer_phone']); ?>
                </a>
                <a href="<?php echo htmlspecialchars('sms:' . $order['customer_phone'] . '?body=' . rawurlencode($receiptText)); ?>" class="btn btn-outline-dark px-3">
                    <i class="bi bi-chat-dots me-1"></i> SMS Receipt
                </a>
            <?php endif; ?>
            <button class="btn btn-outline-secondary px-4" onclick="window.close()">Close Window</button>
        </div>
    </div>
</div>

</body>
</html>

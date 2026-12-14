<?php
// Royal Biryani Palace (BiryaniTrack) - Order Processing, UPI Payment & Lifecycle Engine

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/Inventory.php';
require_once __DIR__ . '/Customer.php';
require_once __DIR__ . '/Notification.php';

class Order {

    public static function create(
        $customerId,
        $customerName,
        $customerPhone,
        $address,
        $items,
        $paymentMethod = 'Cash on Delivery',
        $notes = '',
        $customerEmail = '',
        $couponCode = null,
        $discountAmount = 0.00,
        $deliveryCharge = null,
        $initialStatus = 'Order Placed',
        $prebooking = []
    ) {
        $db = getDB();

        if (empty($items)) {
            return false;
        }

        try {
            $db->beginTransaction();

            $orderNumber = 'BT-' . date('Ymd') . '-' . str_pad(rand(100, 999), 3, '0', STR_PAD_LEFT) . strtoupper(substr(bin2hex(random_bytes(2)), 0, 2));

            $orderType       = $prebooking['order_type'] ?? 'Delivery';
            $visitDate       = $prebooking['visit_date'] ?? null;
            $visitTime       = $prebooking['visit_time'] ?? null;
            $guestCount      = max(1, intval($prebooking['guest_count'] ?? 1));
            $tablePreference = $prebooking['table_preference'] ?? null;

            $subtotal = 0.0;
            foreach ($items as $it) {
                $subtotal += floatval($it['unit_price']) * intval($it['quantity']);
            }
            $discount = min((float)$discountAmount, $subtotal);
            $taxable = max(0, $subtotal - $discount);
            $taxAmount = round($taxable * 0.05, 2);
            $delivery = ($deliveryCharge !== null) ? (float)$deliveryCharge : calculateDeliveryCharge($subtotal, $orderType);
            if ($orderType === 'Dine-In Pre-Booking') {
                $delivery = 0.00;
            }
            $totalAmount = round($taxable + $taxAmount + $delivery, 2);

            $stmt = $db->prepare("
                INSERT INTO orders (
                    order_number, customer_id, customer_name, customer_phone, customer_email,
                    order_type, visit_date, visit_time, guest_count, table_preference,
                    delivery_address, subtotal, discount_amount, coupon_code, tax_amount,
                    delivery_charge, total_amount, order_status, payment_status, payment_method, notes
                )
                VALUES (
                    :ord_no, :cid, :cname, :cphone, :cemail,
                    :otype, :vdate, :vtime, :gcount, :tpref,
                    :addr, :subtotal, :discount, :coupon, :tax,
                    :delivery, :total, :ostatus, 'Pending', :pmethod, :notes
                )
            ");
            $stmt->execute([
                ':ord_no'   => $orderNumber,
                ':cid'      => $customerId,
                ':cname'    => $customerName,
                ':cphone'   => $customerPhone,
                ':cemail'   => $customerEmail,
                ':otype'    => $orderType,
                ':vdate'    => $visitDate ?: null,
                ':vtime'    => $visitTime ?: null,
                ':gcount'   => $guestCount,
                ':tpref'    => $tablePreference ?: null,
                ':addr'     => $address,
                ':subtotal' => $subtotal,
                ':discount' => $discount,
                ':coupon'   => $couponCode ?: null,
                ':tax'      => $taxAmount,
                ':delivery' => $delivery,
                ':total'    => $totalAmount,
                ':ostatus'  => $initialStatus,
                ':pmethod'  => $paymentMethod,
                ':notes'    => $notes
            ]);

            $orderId = $db->lastInsertId();

            $itemStmt = $db->prepare("
                INSERT INTO order_items (order_id, menu_item_id, item_name, quantity, unit_price, subtotal)
                VALUES (:oid, :mid, :name, :qty, :price, :subtotal)
            ");
            foreach ($items as $it) {
                $itemSubtotal = floatval($it['unit_price']) * intval($it['quantity']);
                $itemStmt->execute([
                    ':oid'      => $orderId,
                    ':mid'      => $it['menu_item_id'],
                    ':name'     => $it['item_name'],
                    ':qty'      => $it['quantity'],
                    ':price'    => $it['unit_price'],
                    ':subtotal' => $itemSubtotal
                ]);
            }

            $deliveryStmt = $db->prepare("INSERT INTO delivery_logs (order_id, driver_name, delivery_status) VALUES (:oid, 'Pending Assignment', 'Pending')");
            $deliveryStmt->execute([':oid' => $orderId]);

            $gatewayOrderId = null;
            $gatewaySig = null;

            if ($initialStatus === 'Awaiting Payment') {
                // Create payment gateway intent awaiting verification
                $gatewayOrderId = 'GW-' . date('YmdHis') . '-' . rand(100, 999);
                $gatewaySig = generatePaymentSignature($orderNumber, $totalAmount, $gatewayOrderId);
                $pStmt = $db->prepare("
                    INSERT INTO payments (order_id, transaction_id, gateway_order_id, payment_method, amount, status, gateway_signature)
                    VALUES (:oid, :txid, :gwoid, :pmethod, :amt, 'Initiated', :sig)
                ");
                $pStmt->execute([
                    ':oid'     => $orderId,
                    ':txid'    => 'PENDING-' . $gatewayOrderId,
                    ':gwoid'   => $gatewayOrderId,
                    ':pmethod' => $paymentMethod,
                    ':amt'     => $totalAmount,
                    ':sig'     => $gatewaySig
                ]);
            } else {
                // COD Order is confirmed immediately
                if ($customerId) {
                    Customer::updatePurchaseStats($customerId, $totalAmount);
                }
            }

            $db->commit();

            if ($initialStatus === 'Order Placed') {
                $createdOrder = self::findById($orderId);
                Notification::notifyOrderEvent($createdOrder, 'Order Placed');
            }

            return [
                'id'               => $orderId,
                'order_number'     => $orderNumber,
                'total_amount'     => $totalAmount,
                'gateway_order_id' => $gatewayOrderId,
                'gateway_sig'      => $gatewaySig
            ];

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return false;
        }
    }

    /**
     * Confirm Order ONLY after payment gateway signature & transaction verification succeeds
     */
    public static function confirmOnlinePayment($orderId, $transactionId, $upiApp = 'Google Pay', $upiVpa = '') {
        $db = getDB();
        $order = self::findById($orderId);
        if (!$order) {
            return false;
        }

        if ($order['payment_status'] === 'Paid') {
            return true;
        }

        try {
            $db->beginTransaction();
            $now = date('Y-m-d H:i:s');

            $uOrder = $db->prepare("
                UPDATE orders 
                SET payment_status = 'Paid', order_status = 'Order Placed', payment_ref = :pref, updated_at = :now
                WHERE id = :id
            ");
            $uOrder->execute([
                ':pref' => $transactionId,
                ':now'  => $now,
                ':id'   => $orderId
            ]);

            $payment = self::getPaymentByOrderId($orderId);
            if ($payment) {
                $uPay = $db->prepare("
                    UPDATE payments 
                    SET transaction_id = :txid, upi_app = :uapp, upi_vpa = :uvpa, status = 'Completed', verified_at = :vat
                    WHERE id = :pid
                ");
                $uPay->execute([
                    ':txid' => $transactionId,
                    ':uapp' => $upiApp,
                    ':uvpa' => $upiVpa,
                    ':vat'  => $now,
                    ':pid'  => $payment['id']
                ]);
            } else {
                $iPay = $db->prepare("
                    INSERT INTO payments (order_id, transaction_id, gateway_order_id, payment_method, upi_app, upi_vpa, amount, status, verified_at)
                    VALUES (:oid, :txid, :gwoid, :pm, :uapp, :uvpa, :amt, 'Completed', :vat)
                ");
                $iPay->execute([
                    ':oid'   => $orderId,
                    ':txid'  => $transactionId,
                    ':gwoid' => 'GW-' . $order['order_number'],
                    ':pm'    => $order['payment_method'],
                    ':uapp'  => $upiApp,
                    ':uvpa'  => $upiVpa,
                    ':amt'   => $order['total_amount'],
                    ':vat'   => $now
                ]);
            }

            if (!empty($order['customer_id'])) {
                Customer::updatePurchaseStats($order['customer_id'], $order['total_amount']);
            }

            $db->commit();

            $freshOrder = self::findById($orderId);
            Notification::notifyOrderEvent($freshOrder, 'Payment Success');
            Notification::notifyOrderEvent($freshOrder, 'Order Placed');
            Notification::sendReceiptToMobile($freshOrder);
            logActivity("UPI Payment Verified", "Order {$order['order_number']} confirmed via {$upiApp} (Ref: {$transactionId})");
            return true;

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return false;
        }
    }

    public static function markPaymentFailed($orderId, $reason = 'Cancelled by customer') {
        $db = getDB();
        $stmt = $db->prepare("UPDATE orders SET payment_status = 'Failed', order_status = 'Cancelled' WHERE id = :id AND payment_status != 'Paid'");
        $stmt->execute([':id' => $orderId]);
        $pStmt = $db->prepare("UPDATE payments SET status = 'Failed' WHERE order_id = :oid AND status != 'Completed'");
        $pStmt->execute([':oid' => $orderId]);
        logActivity("Payment Failed", "Order ID {$orderId} payment failed: {$reason}");
        return true;
    }

    public static function updateStatus($orderId, $newStatus, $paymentStatus = null, $staffNote = '', $assignedTable = null) {
        $db = getDB();
        $order = self::findById($orderId);
        if (!$order) return false;

        $previousStatus = normalizeOrderStatus($order['order_status']);
        $previousPayStatus = $order['payment_status'] ?? 'Pending';
        $newStatus = normalizeOrderStatus($newStatus);
        $staffNote = trim((string)$staffNote);
        $assignedTable = ($assignedTable !== null) ? trim((string)$assignedTable) : null;
        $now = date('Y-m-d H:i:s');

        $sql = "UPDATE orders SET order_status = :status, updated_at = :now";
        $params = [':status' => $newStatus, ':now' => $now, ':id' => $orderId];

        if (!empty($paymentStatus)) {
            $sql .= ", payment_status = :pstatus";
            $params[':pstatus'] = $paymentStatus;
        }

        if ($assignedTable !== null && $assignedTable !== '') {
            $sql .= ", assigned_table = :atable";
            $params[':atable'] = $assignedTable;
        }

        $sql .= " WHERE id = :id";
        $stmt = $db->prepare($sql);
        $updated = $stmt->execute($params);

        if ($updated) {
            // Automatic inventory deduction when kitchen begins preparing food
            if (in_array($newStatus, ['Preparing Food', 'Table Ready', 'Out for Delivery', 'Delivered', 'Served'], true)
                && in_array($previousStatus, ['Order Placed', 'Order Accepted'], true)) {
                Inventory::deductStockForOrder($orderId, $order['order_number']);
            }

            // Always update delivery_logs status / staff note
            $dSql = "UPDATE delivery_logs SET delivery_status = :dstatus, updated_at = :now";
            $dParams = [':dstatus' => $newStatus, ':now' => $now, ':oid' => $orderId];
            if ($staffNote !== '') {
                $dSql .= ", notes = :notes";
                $dParams[':notes'] = $staffNote;
            }
            $dSql .= " WHERE order_id = :oid";
            $dStmt = $db->prepare($dSql);
            $dStmt->execute($dParams);

            $freshOrder = self::findById($orderId);

            // If payment status just transitioned to Paid (e.g. COD collected), record payment & share receipt to mobile
            if ($paymentStatus === 'Paid' && $previousPayStatus !== 'Paid') {
                $existingPay = self::getPaymentByOrderId($orderId);
                if (!$existingPay) {
                    $pIns = $db->prepare("
                        INSERT INTO payments (order_id, transaction_id, gateway_order_id, payment_method, amount, status, verified_at)
                        VALUES (:oid, :txid, :gwoid, :pm, :amt, 'Completed', :vat)
                    ");
                    $pIns->execute([
                        ':oid'   => $orderId,
                        ':txid'  => 'COD-' . $order['order_number'],
                        ':gwoid' => 'COD-' . $order['order_number'],
                        ':pm'    => $order['payment_method'],
                        ':amt'   => $order['total_amount'],
                        ':vat'   => $now
                    ]);
                }
                Notification::notifyOrderEvent($freshOrder, 'Payment Success');
                Notification::sendReceiptToMobile($freshOrder);
            }

            if ($newStatus !== $previousStatus || $staffNote !== '' || ($assignedTable !== null && $assignedTable !== '')) {
                $tableTxt = ($assignedTable !== null && $assignedTable !== '') ? " [Assigned Table: {$assignedTable}]" : '';
                $customMsg = ($staffNote !== '') ? "Order {$order['order_number']} ({$newStatus}){$tableTxt}: {$staffNote}" : null;
                Notification::notifyOrderEvent($freshOrder, $newStatus, $customMsg);
            }

            logActivity("Order Status Updated", "Order {$order['order_number']} changed from {$previousStatus} to {$newStatus}" . ($staffNote ? " ({$staffNote})" : ""));
            return true;
        }
        return false;
    }

    public static function findById($id) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM orders WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $order = $stmt->fetch();
        if ($order) {
            $order['items'] = self::getOrderItems($id);
            $order['delivery'] = self::getDeliveryLog($id);
            $order['payment'] = self::getPaymentByOrderId($id);
            $order['updates'] = Notification::getOrderTimelineNotifications($order['order_number']);
        }
        return $order;
    }

    public static function findByOrderNumber($orderNumber) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM orders WHERE order_number = :ord_no LIMIT 1");
        $stmt->execute([':ord_no' => trim($orderNumber)]);
        $order = $stmt->fetch();
        if ($order) {
            $order['items'] = self::getOrderItems($order['id']);
            $order['delivery'] = self::getDeliveryLog($order['id']);
            $order['payment'] = self::getPaymentByOrderId($order['id']);
            $order['updates'] = Notification::getOrderTimelineNotifications($order['order_number']);
        }
        return $order;
    }

    public static function getPaymentByOrderId($orderId) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM payments WHERE order_id = :oid ORDER BY id DESC LIMIT 1");
        $stmt->execute([':oid' => $orderId]);
        return $stmt->fetch();
    }

    public static function getOrderItems($orderId) {
        $db = getDB();
        $stmt = $db->prepare("
            SELECT oi.*, m.image_url, m.category 
            FROM order_items oi
            LEFT JOIN menu_items m ON oi.menu_item_id = m.id
            WHERE oi.order_id = :oid
        ");
        $stmt->execute([':oid' => $orderId]);
        return $stmt->fetchAll();
    }

    public static function getDeliveryLog($orderId) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM delivery_logs WHERE order_id = :oid LIMIT 1");
        $stmt->execute([':oid' => $orderId]);
        return $stmt->fetch();
    }

    public static function getAllOrders($statusFilter = 'all', $search = '', $dateFrom = null, $dateTo = null, $typeFilter = 'all') {
        $db = getDB();
        $sql = "SELECT * FROM orders WHERE 1=1";
        $params = [];

        if ($statusFilter && $statusFilter !== 'all') {
            $sql .= " AND order_status = :status";
            $params[':status'] = $statusFilter;
        }

        if ($typeFilter && $typeFilter !== 'all') {
            $sql .= " AND order_type = :otype";
            $params[':otype'] = $typeFilter;
        }

        if (!empty($search)) {
            $sql .= " AND (order_number LIKE :search OR customer_name LIKE :search OR customer_phone LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        if ($dateFrom) {
            $sql .= " AND DATE(created_at) >= :dfrom";
            $params[':dfrom'] = $dateFrom;
        }

        if ($dateTo) {
            $sql .= " AND DATE(created_at) <= :dto";
            $params[':dto'] = $dateTo;
        }

        $sql .= " ORDER BY created_at DESC, id DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getCustomerOrders($customerId) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM orders WHERE customer_id = :cid ORDER BY created_at DESC, id DESC");
        $stmt->execute([':cid' => $customerId]);
        return $stmt->fetchAll();
    }

    public static function getDashboardStats() {
        $db = getDB();
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');

        $stats = [];

        $stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = :today AND order_status != 'Awaiting Payment'");
        $stmt->execute([':today' => $today]);
        $stats['today_orders'] = $stmt->fetchColumn();

        $stmt = $db->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('Order Placed', 'Order Accepted', 'Preparing Food', 'Table Ready', 'Out for Delivery', 'Received', 'Preparing', 'Ready')");
        $stats['pending_orders'] = $stmt->fetchColumn();

        $stmt = $db->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('Delivered', 'Served')");
        $stats['completed_orders'] = $stmt->fetchColumn();

        $stmt = $db->query("SELECT COUNT(*) FROM orders WHERE order_type = 'Dine-In Pre-Booking' AND order_status != 'Awaiting Payment'");
        $stats['prebooking_orders'] = $stmt->fetchColumn();

        $stmt = $db->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('Cancelled', 'Rejected')");
        $stats['cancelled_orders'] = $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE DATE(created_at) = :today AND order_status NOT IN ('Cancelled', 'Rejected', 'Awaiting Payment')");
        $stmt->execute([':today' => $today]);
        $stats['today_revenue'] = $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE DATE(created_at) >= :mstart AND order_status NOT IN ('Cancelled', 'Rejected', 'Awaiting Payment')");
        $stmt->execute([':mstart' => $monthStart]);
        $stats['monthly_revenue'] = $stmt->fetchColumn();

        $stmt = $db->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE order_status NOT IN ('Cancelled', 'Rejected', 'Awaiting Payment')");
        $stats['total_revenue'] = $stmt->fetchColumn();

        $stmt = $db->query("SELECT COUNT(*) FROM orders WHERE order_status NOT IN ('Awaiting Payment')");
        $stats['total_orders'] = $stmt->fetchColumn();

        return $stats;
    }
}

<?php
// BiryaniTrack - Order Processing & Lifecycle Engine

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Inventory.php';
require_once __DIR__ . '/Customer.php';
require_once __DIR__ . '/Notification.php';

class Order {

    public static function create($customerId, $customerName, $customerPhone, $address, $items, $paymentMethod = 'Cash on Delivery', $notes = '') {
        $db = getDB();

        if (empty($items)) {
            return false;
        }

        try {
            $db->beginTransaction();

            $orderNumber = 'BT-' . date('Ymd') . '-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
            
            // Calculate totals
            $subtotal = 0;
            foreach ($items as $it) {
                $subtotal += floatval($it['unit_price']) * intval($it['quantity']);
            }
            $taxAmount = $subtotal * 0.05; // 5% GST tax
            $totalAmount = $subtotal + $taxAmount;

            $stmt = $db->prepare("
                INSERT INTO orders (order_number, customer_id, customer_name, customer_phone, delivery_address, subtotal, tax_amount, total_amount, order_status, payment_status, payment_method, notes)
                VALUES (:ord_no, :cid, :cname, :cphone, :addr, :subtotal, :tax, :total, 'Received', 'Pending', :pmethod, :notes)
            ");
            $stmt->execute([
                ':ord_no'   => $orderNumber,
                ':cid'      => $customerId,
                ':cname'    => $customerName,
                ':cphone'   => $customerPhone,
                ':addr'     => $address,
                ':subtotal' => $subtotal,
                ':tax'      => $taxAmount,
                ':total'    => $totalAmount,
                ':pmethod'  => $paymentMethod,
                ':notes'    => $notes
            ]);

            $orderId = $db->lastInsertId();

            // Insert order items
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

            // Create initial Delivery log
            $deliveryStmt = $db->prepare("INSERT INTO delivery_logs (order_id, driver_name, delivery_status) VALUES (:oid, 'Pending Assignment', 'Pending')");
            $deliveryStmt->execute([':oid' => $orderId]);

            // Update Customer purchase record if customer ID available
            if ($customerId) {
                Customer::updatePurchaseStats($customerId, $totalAmount);
            }

            // Trigger New Order Notification
            Notification::create('New Order', "New Order {$orderNumber} received from {$customerName} for " . formatCurrency($totalAmount));

            $db->commit();
            return ['id' => $orderId, 'order_number' => $orderNumber];

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return false;
        }
    }

    public static function updateStatus($orderId, $newStatus, $paymentStatus = null) {
        $db = getDB();
        $order = self::findById($orderId);
        if (!$order) return false;

        $previousStatus = $order['order_status'];

        $sql = "UPDATE orders SET order_status = :status";
        $params = [':status' => $newStatus, ':id' => $orderId];

        if ($paymentStatus) {
            $sql .= ", payment_status = :pstatus";
            $params[':pstatus'] = $paymentStatus;
        }

        $sql .= " WHERE id = :id";
        $stmt = $db->prepare($sql);
        $updated = $stmt->execute($params);

        if ($updated) {
            // AUTOMATIC STOCK DEDUCTION WHEN ORDER MOVES FROM 'Received' TO 'Preparing' OR 'Ready'
            if (in_array($newStatus, ['Preparing', 'Ready', 'Delivered']) && $previousStatus === 'Received') {
                Inventory::deductStockForOrder($orderId, $order['order_number']);
            }

            // Update Delivery status if relevant
            if (in_array($newStatus, ['Out for Delivery', 'Delivered', 'Cancelled'])) {
                $dStmt = $db->prepare("UPDATE delivery_logs SET delivery_status = :dstatus WHERE order_id = :oid");
                $dStmt->execute([':dstatus' => $newStatus, ':oid' => $orderId]);
            }

            if ($newStatus === 'Cancelled') {
                Notification::create('Order Cancelled', "Order {$order['order_number']} has been cancelled.");
            }

            logActivity("Order Status Updated", "Order {$order['order_number']} status changed from {$previousStatus} to {$newStatus}");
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
        }
        return $order;
    }

    public static function findByOrderNumber($orderNumber) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM orders WHERE order_number = :ord_no LIMIT 1");
        $stmt->execute([':ord_no' => $orderNumber]);
        $order = $stmt->fetch();
        if ($order) {
            $order['items'] = self::getOrderItems($order['id']);
            $order['delivery'] = self::getDeliveryLog($order['id']);
        }
        return $order;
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

    public static function getAllOrders($statusFilter = 'all', $search = '', $dateFrom = null, $dateTo = null) {
        $db = getDB();
        $sql = "SELECT * FROM orders WHERE 1=1";
        $params = [];

        if ($statusFilter && $statusFilter !== 'all') {
            $sql .= " AND order_status = :status";
            $params[':status'] = $statusFilter;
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

        $sql .= " ORDER BY created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getCustomerOrders($customerId) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM orders WHERE customer_id = :cid ORDER BY created_at DESC");
        $stmt->execute([':cid' => $customerId]);
        return $stmt->fetchAll();
    }

    public static function getDashboardStats() {
        $db = getDB();
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');

        $stats = [];

        // Today's orders
        $stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = :today");
        $stmt->execute([':today' => $today]);
        $stats['today_orders'] = $stmt->fetchColumn();

        // Pending orders
        $stmt = $db->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('Received', 'Preparing', 'Ready', 'Out for Delivery')");
        $stats['pending_orders'] = $stmt->fetchColumn();

        // Completed orders
        $stmt = $db->query("SELECT COUNT(*) FROM orders WHERE order_status = 'Delivered'");
        $stats['completed_orders'] = $stmt->fetchColumn();

        // Cancelled orders
        $stmt = $db->query("SELECT COUNT(*) FROM orders WHERE order_status = 'Cancelled'");
        $stats['cancelled_orders'] = $stmt->fetchColumn();

        // Today's Revenue
        $stmt = $db->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE DATE(created_at) = :today AND order_status != 'Cancelled'");
        $stmt->execute([':today' => $today]);
        $stats['today_revenue'] = $stmt->fetchColumn();

        // Monthly Revenue
        $stmt = $db->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE DATE(created_at) >= :mstart AND order_status != 'Cancelled'");
        $stmt->execute([':mstart' => $monthStart]);
        $stats['monthly_revenue'] = $stmt->fetchColumn();

        return $stats;
    }
}

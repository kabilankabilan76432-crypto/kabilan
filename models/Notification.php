<?php
// Royal Biryani Palace (BiryaniTrack) - Notification & Email/SMS Dispatch Model

require_once __DIR__ . '/../config/database.php';

class Notification {

    public static function create($type, $message, $userId = null, $orderNumber = null, $title = null, $channel = 'in_app') {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, order_number, type, title, message, channel, is_read)
            VALUES (:uid, :ord, :type, :title, :msg, :channel, 0)
        ");
        return $stmt->execute([
            ':uid'     => $userId,
            ':ord'     => $orderNumber,
            ':type'    => $type,
            ':title'   => $title ?: $type,
            ':msg'     => $message,
            ':channel' => $channel
        ]);
    }

    public static function getUnreadNotifications($limit = 10, $userId = null, $isStaff = true) {
        $db = getDB();
        $limit = max(1, intval($limit));
        if ($isStaff) {
            if ($userId) {
                $stmt = $db->prepare("SELECT * FROM notifications WHERE is_read = 0 AND (user_id IS NULL OR user_id = :uid) ORDER BY created_at DESC, id DESC LIMIT {$limit}");
                $stmt->execute([':uid' => $userId]);
            } else {
                $stmt = $db->query("SELECT * FROM notifications WHERE is_read = 0 AND user_id IS NULL ORDER BY created_at DESC, id DESC LIMIT {$limit}");
            }
        } elseif ($userId) {
            $stmt = $db->prepare("SELECT * FROM notifications WHERE is_read = 0 AND user_id = :uid ORDER BY created_at DESC, id DESC LIMIT {$limit}");
            $stmt->execute([':uid' => $userId]);
        } else {
            return [];
        }
        return $stmt->fetchAll();
    }

    public static function getUserNotifications($userId, $limit = 15) {
        $db = getDB();
        $limit = max(1, intval($limit));
        $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC, id DESC LIMIT {$limit}");
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    public static function markAsRead($id, $userId = null) {
        $db = getDB();
        if ($userId) {
            $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid");
            return $stmt->execute([':id' => $id, ':uid' => $userId]);
        }
        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public static function markAllAsRead($userId = null, $isStaff = false) {
        $db = getDB();
        if ($isStaff) {
            return $db->exec("UPDATE notifications SET is_read = 1 WHERE is_read = 0");
        }
        if ($userId) {
            $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE is_read = 0 AND user_id = :uid");
            return $stmt->execute([':uid' => $userId]);
        }
        return false;
    }

    /**
     * Log & dispatch Email or SMS notification
     */
    public static function sendDispatch($channel, $recipient, $subject, $message, $userId = null, $orderNumber = null) {
        if (empty($recipient)) {
            return false;
        }
        $db = getDB();
        $status = 'Sent';

        // Enable native PHP mail() only when SMTP is explicitly configured
        if ($channel === 'Email' && defined('ENABLE_NATIVE_MAIL') && ENABLE_NATIVE_MAIL && filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $headers = "From: Royal Biryani Palace <orders@royalbiryanipalace.com>\r\nContent-Type: text/plain; charset=UTF-8\r\n";
            @mail($recipient, $subject, $message, $headers);
        }

        $stmt = $db->prepare("
            INSERT INTO notification_logs (user_id, order_number, channel, recipient, subject, message, status)
            VALUES (:uid, :ord, :channel, :recipient, :subject, :msg, :status)
        ");
        return $stmt->execute([
            ':uid'       => $userId,
            ':ord'       => $orderNumber,
            ':channel'   => $channel,
            ':recipient' => $recipient,
            ':subject'   => $subject,
            ':msg'       => $message,
            ':status'    => $status
        ]);
    }

    /**
     * Trigger multi-channel notifications for order lifecycle & payment events
     */
    public static function notifyOrderEvent($order, $eventType, $customMessage = null) {
        if (!$order) return;

        $orderNo    = $order['order_number'];
        $customerId = $order['customer_id'] ?? null;
        $name       = $order['customer_name'] ?? 'Valued Customer';
        $phone      = $order['customer_phone'] ?? '';
        $email      = $order['customer_email'] ?? '';
        $amount     = number_format((float)($order['total_amount'] ?? 0), 2);
        $isPrebook  = (($order['order_type'] ?? 'Delivery') === 'Dine-In Pre-Booking');
        $visitInfo  = $isPrebook ? (" for " . ($order['visit_date'] ?? '') . " at " . formatVisitTimeDisplay($order['visit_time'] ?? '') . " (" . intval($order['guest_count'] ?? 1) . " guests)") : '';
        $tableLabel = !empty($order['assigned_table']) ? (" Table: " . $order['assigned_table'] . ".") : '';

        $templates = [
            'Order Placed' => [
                'title' => $isPrebook ? "Dine-In Pre-Booking Confirmed ({$orderNo})" : "Order Confirmed ({$orderNo})",
                'msg'   => $isPrebook
                    ? "Hi {$name}, your Hotel Dine-In Pre-Booking {$orderNo} (₹{$amount}) is confirmed{$visitInfo}! Your Biryani will be freshly prepared for your arrival."
                    : "Hi {$name}, your order {$orderNo} (₹{$amount}) has been placed successfully! We will notify you once the restaurant accepts it.",
                'admin' => $isPrebook
                    ? "New Hotel Dine-In Pre-Booking {$orderNo} by {$name}{$visitInfo} (₹{$amount})."
                    : "New Order {$orderNo} placed by {$name} for ₹{$amount}."
            ],
            'Payment Success' => [
                'title' => "Payment Received ({$orderNo})",
                'msg'   => "Payment of ₹{$amount} for Order {$orderNo} succeeded via {$order['payment_method']}. Ref: " . ($order['payment_ref'] ?: 'Verified') . ".",
                'admin' => "UPI Payment of ₹{$amount} verified for Order {$orderNo}."
            ],
            'Order Accepted' => [
                'title' => $isPrebook ? "Pre-Booking Accepted ({$orderNo})" : "Order Accepted ({$orderNo})",
                'msg'   => $isPrebook
                    ? "Great news {$name}! Your Dine-In Pre-Booking {$orderNo} is accepted{$visitInfo}.{$tableLabel}"
                    : "Great news {$name}! Royal Biryani Palace has accepted your order {$orderNo}. Kitchen prep starts shortly.",
            ],
            'Preparing Food' => [
                'title' => "Preparing Your Biryani ({$orderNo})",
                'msg'   => "Our master chefs are now slow-cooking your fresh Dum Biryani for order {$orderNo}.",
            ],
            'Table Ready' => [
                'title' => "Table & Hot Biryani Ready ({$orderNo})",
                'msg'   => "Welcome {$name}! Your table{$tableLabel} and steaming Dum Biryani for pre-booking {$orderNo} are ready at Royal Biryani Palace!",
            ],
            'Out for Delivery' => [
                'title' => "Out for Delivery ({$orderNo})",
                'msg'   => "Your hot Biryani order {$orderNo} is out for delivery! Keep your phone handy.",
            ],
            'Delivered' => [
                'title' => "Order Delivered ({$orderNo})",
                'msg'   => "Order {$orderNo} has been delivered. Enjoy your Royal Biryani! Don't forget to leave a review.",
            ],
            'Served' => [
                'title' => "Dine-In Served ({$orderNo})",
                'msg'   => "Thank you for dining with us at Royal Biryani Palace for pre-booking {$orderNo}! We hope you loved the meal.",
            ],
            'Rejected' => [
                'title' => "Order Rejected ({$orderNo})",
                'msg'   => "Sorry {$name}, order {$orderNo} could not be fulfilled at this time. Any online payment will be refunded.",
            ],
            'Cancelled' => [
                'title' => "Order Cancelled ({$orderNo})",
                'msg'   => "Order {$orderNo} has been cancelled.",
            ],
        ];

        $tpl = $templates[$eventType] ?? [
            'title' => "Order Update ({$orderNo})",
            'msg'   => $customMessage ?: "Order {$orderNo} status updated to {$eventType}."
        ];

        $msg = $customMessage ?: $tpl['msg'];

        // 1. Customer In-App Notification
        if ($customerId) {
            self::create($eventType, $msg, $customerId, $orderNo, $tpl['title'], 'in_app');
        }

        // 2. Admin In-App Notification (for new orders / payments)
        if (!empty($tpl['admin'])) {
            self::create($eventType, $tpl['admin'], null, $orderNo, $tpl['title'], 'in_app');
        }

        // 3. SMS Dispatch Log
        if (!empty($phone)) {
            self::sendDispatch('SMS', $phone, $tpl['title'], $msg, $customerId, $orderNo);
        }

        // 4. Email Dispatch Log
        if (!empty($email)) {
            self::sendDispatch('Email', $email, "Royal Biryani Palace - " . $tpl['title'], $msg, $customerId, $orderNo);
        }
    }

    /**
     * Automatically build & send the itemized Paid Receipt to the customer's mentioned mobile number (and email)
     */
    public static function sendReceiptToMobile($order) {
        if (!$order || ($order['payment_status'] ?? '') !== 'Paid') {
            return false;
        }
        $phone = $order['customer_phone'] ?? '';
        $email = $order['customer_email'] ?? '';
        $orderNo = $order['order_number'] ?? '';
        $customerId = $order['customer_id'] ?? null;

        $receiptMsg = buildShareReceiptText($order);

        if (!empty($phone)) {
            self::sendDispatch('SMS', $phone, "Paid Receipt ({$orderNo})", $receiptMsg, $customerId, $orderNo);
        }
        if (!empty($email)) {
            self::sendDispatch('Email', $email, "Royal Biryani Palace - Paid Receipt ({$orderNo})", $receiptMsg, $customerId, $orderNo);
        }
        if ($customerId) {
            self::create(
                'Paid Receipt',
                "Receipt for paid order {$orderNo} (₹" . number_format((float)$order['total_amount'], 2) . ") has been sent to mobile {$phone}.",
                $customerId,
                $orderNo,
                "Paid Receipt Sent ({$orderNo})"
            );
        }
        return true;
    }

    public static function getOrderTimelineNotifications($orderNumber) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM notifications WHERE order_number = :ord ORDER BY created_at DESC, id DESC LIMIT 20");
        $stmt->execute([':ord' => $orderNumber]);
        return $stmt->fetchAll();
    }

    public static function getOrderNotificationLogs($orderNumber) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM notification_logs WHERE order_number = :ord ORDER BY created_at DESC, id DESC");
        $stmt->execute([':ord' => $orderNumber]);
        return $stmt->fetchAll();
    }

    public static function getAllLogs($limit = 60) {
        $db = getDB();
        $limit = max(1, intval($limit));
        $stmt = $db->query("SELECT * FROM notification_logs ORDER BY created_at DESC, id DESC LIMIT {$limit}");
        return $stmt->fetchAll();
    }
}

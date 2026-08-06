<?php
// BiryaniTrack - Customer Relationship Model

require_once __DIR__ . '/../config/database.php';

class Customer {

    public static function getAllCustomers($search = '') {
        $db = getDB();
        $sql = "
            SELECT c.*, u.name, u.email 
            FROM customers c
            JOIN users u ON c.user_id = u.id
            WHERE 1=1
        ";
        $params = [];

        if (!empty($search)) {
            $sql .= " AND (u.name LIKE :search OR u.email LIKE :search OR c.phone LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        $sql .= " ORDER BY c.total_purchases DESC, c.id DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findByUserId($userId) {
        $db = getDB();
        $stmt = $db->prepare("
            SELECT c.*, u.name, u.email 
            FROM customers c
            JOIN users u ON c.user_id = u.id
            WHERE c.user_id = :uid LIMIT 1
        ");
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetch();
    }

    public static function createOrUpdate($userId, $phone, $address) {
        $db = getDB();
        $existing = self::findByUserId($userId);

        if ($existing) {
            $stmt = $db->prepare("UPDATE customers SET phone = :phone, address = :addr WHERE user_id = :uid");
            return $stmt->execute([':phone' => $phone, ':addr' => $address, ':uid' => $userId]);
        } else {
            $stmt = $db->prepare("INSERT INTO customers (user_id, phone, address, total_purchases) VALUES (:uid, :phone, :addr, 0.00)");
            return $stmt->execute([':uid' => $userId, ':phone' => $phone, ':addr' => $address]);
        }
    }

    public static function updatePurchaseStats($customerId, $addedAmount) {
        $db = getDB();
        $now = date('Y-m-d H:i:s');
        $stmt = $db->prepare("
            UPDATE customers 
            SET total_purchases = total_purchases + :amt, last_order_date = :now 
            WHERE id = :cid OR user_id = :cid
        ");
        return $stmt->execute([':amt' => $addedAmount, ':now' => $now, ':cid' => $customerId]);
    }
}

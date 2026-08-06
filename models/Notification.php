<?php
// BiryaniTrack - Notification Queue Model

require_once __DIR__ . '/../config/database.php';

class Notification {

    public static function create($type, $message) {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO notifications (type, message, is_read) VALUES (:type, :msg, 0)");
        return $stmt->execute([':type' => $type, ':msg' => $message]);
    }

    public static function getUnreadNotifications($limit = 10) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM notifications WHERE is_read = 0 ORDER BY created_at DESC LIMIT " . intval($limit));
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function markAsRead($id) {
        $db = getDB();
        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public static function markAllAsRead() {
        $db = getDB();
        return $db->exec("UPDATE notifications SET is_read = 1 WHERE is_read = 0");
    }
}

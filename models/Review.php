<?php
// Royal Biryani Palace (BiryaniTrack) - Customer Reviews Model

require_once __DIR__ . '/../config/database.php';

class Review {

    public static function getApprovedReviews($limit = 6) {
        $db = getDB();
        $limit = max(1, intval($limit));
        $stmt = $db->query("SELECT * FROM reviews WHERE is_approved = 1 ORDER BY id DESC LIMIT {$limit}");
        return $stmt->fetchAll();
    }

    public static function create($userId, $customerName, $dishName, $rating, $comment) {
        $db = getDB();
        $rating = max(1, min(5, intval($rating)));
        $stmt = $db->prepare("
            INSERT INTO reviews (user_id, customer_name, dish_name, rating, comment, is_approved)
            VALUES (:uid, :cname, :dish, :rating, :comment, 1)
        ");
        return $stmt->execute([
            ':uid'     => $userId,
            ':cname'   => $customerName,
            ':dish'    => $dishName,
            ':rating'  => $rating,
            ':comment' => $comment
        ]);
    }
}

<?php
// Royal Biryani Palace (BiryaniTrack) - Special Offers & Discount Coupon Model

require_once __DIR__ . '/../config/database.php';

class Offer {

    public static function getAllOffers($activeOnly = false) {
        $db = getDB();
        $sql = "SELECT * FROM offers";
        if ($activeOnly) {
            $sql .= " WHERE is_active = 1 AND (valid_until IS NULL OR valid_until >= :today)";
            $stmt = $db->prepare($sql . " ORDER BY is_featured DESC, id DESC");
            $stmt->execute([':today' => date('Y-m-d')]);
            return $stmt->fetchAll();
        }
        return $db->query($sql . " ORDER BY is_active DESC, id DESC")->fetchAll();
    }

    public static function getFeaturedOffers($limit = 3) {
        $db = getDB();
        $limit = max(1, intval($limit));
        $stmt = $db->prepare("
            SELECT * FROM offers 
            WHERE is_active = 1 AND is_featured = 1 AND (valid_until IS NULL OR valid_until >= :today)
            ORDER BY id ASC LIMIT {$limit}
        ");
        $stmt->execute([':today' => date('Y-m-d')]);
        return $stmt->fetchAll();
    }

    public static function findByCode($code) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM offers WHERE UPPER(code) = UPPER(:code) LIMIT 1");
        $stmt->execute([':code' => trim($code)]);
        return $stmt->fetch();
    }

    public static function validateCoupon($code, $subtotal) {
        $code = strtoupper(trim($code));
        if (empty($code)) {
            return ['valid' => false, 'message' => 'Please enter a coupon code.', 'discount' => 0.00];
        }

        $offer = self::findByCode($code);
        if (!$offer || !$offer['is_active']) {
            return ['valid' => false, 'message' => "Coupon '{$code}' is invalid or inactive.", 'discount' => 0.00];
        }

        if (!empty($offer['valid_until']) && $offer['valid_until'] < date('Y-m-d')) {
            return ['valid' => false, 'message' => "Coupon '{$code}' has expired.", 'discount' => 0.00];
        }

        $minOrder = (float)$offer['min_order_amount'];
        if ($subtotal < $minOrder) {
            return [
                'valid'    => false,
                'message'  => "Minimum order of ₹" . number_format($minOrder, 2) . " required for '{$code}'.",
                'discount' => 0.00
            ];
        }

        $discount = 0.00;
        if ($offer['discount_type'] === 'percent') {
            $discount = round(($subtotal * (float)$offer['discount_value']) / 100, 2);
            if ((float)$offer['max_discount'] > 0) {
                $discount = min($discount, (float)$offer['max_discount']);
            }
        } else {
            $discount = (float)$offer['discount_value'];
        }

        $discount = min($discount, $subtotal);

        return [
            'valid'    => true,
            'offer'    => $offer,
            'discount' => round($discount, 2),
            'message'  => "Coupon '{$offer['code']}' applied! You saved ₹" . number_format($discount, 2) . "."
        ];
    }

    public static function create($code, $title, $description, $discountType, $discountValue, $minOrderAmount, $maxDiscount, $validUntil, $isActive = 1, $isFeatured = 1) {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO offers (code, title, description, discount_type, discount_value, min_order_amount, max_discount, valid_until, is_active, is_featured)
            VALUES (:code, :title, :desc, :dtype, :dval, :min_amt, :max_disc, :valid_until, :active, :featured)
        ");
        return $stmt->execute([
            ':code'        => strtoupper(trim($code)),
            ':title'       => $title,
            ':desc'        => $description,
            ':dtype'       => $discountType,
            ':dval'        => $discountValue,
            ':min_amt'     => $minOrderAmount,
            ':max_disc'    => $maxDiscount,
            ':valid_until' => $validUntil ?: null,
            ':active'      => $isActive ? 1 : 0,
            ':featured'    => $isFeatured ? 1 : 0
        ]);
    }

    public static function update($id, $code, $title, $description, $discountType, $discountValue, $minOrderAmount, $maxDiscount, $validUntil, $isActive, $isFeatured) {
        $db = getDB();
        $stmt = $db->prepare("
            UPDATE offers 
            SET code = :code, title = :title, description = :desc, discount_type = :dtype,
                discount_value = :dval, min_order_amount = :min_amt, max_discount = :max_disc,
                valid_until = :valid_until, is_active = :active, is_featured = :featured
            WHERE id = :id
        ");
        return $stmt->execute([
            ':id'          => $id,
            ':code'        => strtoupper(trim($code)),
            ':title'       => $title,
            ':desc'        => $description,
            ':dtype'       => $discountType,
            ':dval'        => $discountValue,
            ':min_amt'     => $minOrderAmount,
            ':max_disc'    => $maxDiscount,
            ':valid_until' => $validUntil ?: null,
            ':active'      => $isActive ? 1 : 0,
            ':featured'    => $isFeatured ? 1 : 0
        ]);
    }

    public static function toggleActive($id) {
        $db = getDB();
        $stmt = $db->prepare("UPDATE offers SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public static function delete($id) {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM offers WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}

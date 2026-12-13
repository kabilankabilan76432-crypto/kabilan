<?php
// Royal Biryani Palace (BiryaniTrack) - Menu Items & Recipe Mapping Model

require_once __DIR__ . '/../config/database.php';

class Menu {

    public static function getAllItems($status = 'active', $category = null) {
        $db = getDB();
        $sql = "SELECT * FROM menu_items WHERE 1=1";
        $params = [];

        if ($status !== 'all') {
            $sql .= " AND status = :status";
            $params[':status'] = $status;
        }

        if ($category && $category !== 'all') {
            $sql .= " AND category = :category";
            $params[':category'] = $category;
        }

        $sql .= " ORDER BY is_todays_special DESC, is_bestseller DESC, id ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getBestSellers($limit = 4) {
        $db = getDB();
        $limit = max(1, intval($limit));
        $stmt = $db->query("SELECT * FROM menu_items WHERE status = 'active' AND is_available = 1 ORDER BY is_bestseller DESC, rating DESC, id ASC LIMIT {$limit}");
        return $stmt->fetchAll();
    }

    public static function getTodaysSpecials($limit = 2) {
        $db = getDB();
        $limit = max(1, intval($limit));
        $stmt = $db->query("SELECT * FROM menu_items WHERE status = 'active' AND is_available = 1 AND is_todays_special = 1 ORDER BY id ASC LIMIT {$limit}");
        $items = $stmt->fetchAll();
        if (empty($items)) {
            $stmt = $db->query("SELECT * FROM menu_items WHERE status = 'active' AND is_available = 1 ORDER BY id ASC LIMIT {$limit}");
            $items = $stmt->fetchAll();
        }
        return $items;
    }

    public static function findById($id) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM menu_items WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $item = $stmt->fetch();
        if ($item) {
            $item['recipes'] = self::getRecipesForItem($id);
        }
        return $item;
    }

    public static function getCategories() {
        $db = getDB();
        $stmt = $db->query("SELECT DISTINCT category FROM menu_items WHERE status = 'active' ORDER BY category ASC");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function uploadMenuImage($fileInputName = 'image_file') {
        if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $file = $_FILES[$fileInputName];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            return null;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
            'gif'  => 'image/gif',
        ];
        if (!isset($allowed[$ext])) {
            return null;
        }

        $uploadDir = __DIR__ . '/../assets/uploads/menu';
        $isVercel = (bool)getenv('VERCEL');
        if (!$isVercel && (is_dir($uploadDir) || @mkdir($uploadDir, 0775, true)) && is_writable($uploadDir)) {
            $filename = 'dish_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $destPath = $uploadDir . '/' . $filename;
            if (move_uploaded_file($file['tmp_name'], $destPath)) {
                return 'assets/uploads/menu/' . $filename;
            }
        }

        // Read-only serverless fallback (e.g. Vercel): store compact image as data URI in DB
        if ($file['size'] <= 1572864 && is_readable($file['tmp_name'])) {
            $raw = @file_get_contents($file['tmp_name']);
            if ($raw !== false) {
                return 'data:' . $allowed[$ext] . ';base64,' . base64_encode($raw);
            }
        }
        return null;
    }

    public static function create($name, $category, $price, $description = '', $imageUrl = '', $isAvailable = 1, $recipes = [], $isBestseller = 0, $isTodaysSpecial = 0) {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO menu_items (name, category, price, description, image_url, is_available, is_bestseller, is_todays_special, rating, status)
            VALUES (:name, :category, :price, :description, :image_url, :is_available, :is_best, :is_special, 4.8, 'active')
        ");
        $success = $stmt->execute([
            ':name'         => $name,
            ':category'     => $category,
            ':price'        => $price,
            ':description'  => $description,
            ':image_url'    => $imageUrl ?: 'assets/images/biryani-placeholder.svg',
            ':is_available' => $isAvailable ? 1 : 0,
            ':is_best'      => $isBestseller ? 1 : 0,
            ':is_special'   => $isTodaysSpecial ? 1 : 0
        ]);

        if ($success) {
            $itemId = $db->lastInsertId();
            self::saveRecipesForItem($itemId, $recipes);
            return $itemId;
        }
        return false;
    }

    public static function update($id, $name, $category, $price, $description, $imageUrl, $isAvailable, $recipes = null, $isBestseller = 0, $isTodaysSpecial = 0) {
        $db = getDB();
        $stmt = $db->prepare("
            UPDATE menu_items 
            SET name = :name, category = :category, price = :price, 
                description = :description, image_url = :image_url, is_available = :is_available,
                is_bestseller = :is_best, is_todays_special = :is_special, status = 'active'
            WHERE id = :id
        ");
        $success = $stmt->execute([
            ':id'           => $id,
            ':name'         => $name,
            ':category'     => $category,
            ':price'        => $price,
            ':description'  => $description,
            ':image_url'    => $imageUrl,
            ':is_available' => $isAvailable ? 1 : 0,
            ':is_best'      => $isBestseller ? 1 : 0,
            ':is_special'   => $isTodaysSpecial ? 1 : 0
        ]);

        if ($success && is_array($recipes)) {
            self::saveRecipesForItem($id, $recipes);
        }
        return $success;
    }

    public static function toggleAvailability($id) {
        $db = getDB();
        $stmt = $db->prepare("UPDATE menu_items SET is_available = CASE WHEN is_available = 1 THEN 0 ELSE 1 END WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public static function delete($id, $permanent = false) {
        $db = getDB();
        if ($permanent) {
            $stmt = $db->prepare("DELETE FROM menu_items WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        }
        $stmt = $db->prepare("UPDATE menu_items SET status = 'disabled' WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public static function getRecipesForItem($menuItemId) {
        $db = getDB();
        $stmt = $db->prepare("
            SELECT r.*, i.item_name, i.unit_of_measure, i.current_stock 
            FROM recipes r
            JOIN inventory i ON r.inventory_id = i.id
            WHERE r.menu_item_id = :mid
        ");
        $stmt->execute([':mid' => $menuItemId]);
        return $stmt->fetchAll();
    }

    public static function saveRecipesForItem($menuItemId, $recipes) {
        $db = getDB();
        $del = $db->prepare("DELETE FROM recipes WHERE menu_item_id = :mid");
        $del->execute([':mid' => $menuItemId]);

        if (empty($recipes)) return;

        $ins = $db->prepare("INSERT INTO recipes (menu_item_id, inventory_id, quantity_required) VALUES (:mid, :iid, :qty)");
        foreach ($recipes as $r) {
            if (!empty($r['inventory_id']) && !empty($r['quantity_required']) && $r['quantity_required'] > 0) {
                $ins->execute([
                    ':mid' => $menuItemId,
                    ':iid' => $r['inventory_id'],
                    ':qty' => $r['quantity_required']
                ]);
            }
        }
    }
}

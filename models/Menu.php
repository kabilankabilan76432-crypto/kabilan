<?php
// BiryaniTrack - Menu Items & Recipe Mapping Model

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

        $sql .= " ORDER BY category ASC, id ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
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

    public static function create($name, $category, $price, $description = '', $imageUrl = '', $isAvailable = 1, $recipes = []) {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO menu_items (name, category, price, description, image_url, is_available, status)
            VALUES (:name, :category, :price, :description, :image_url, :is_available, 'active')
        ");
        $success = $stmt->execute([
            ':name'         => $name,
            ':category'     => $category,
            ':price'        => $price,
            ':description'  => $description,
            ':image_url'    => $imageUrl ?: 'https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?auto=format&fit=crop&w=600&q=80',
            ':is_available' => $isAvailable ? 1 : 0
        ]);

        if ($success) {
            $itemId = $db->lastInsertId();
            self::saveRecipesForItem($itemId, $recipes);
            return $itemId;
        }
        return false;
    }

    public static function update($id, $name, $category, $price, $description, $imageUrl, $isAvailable, $recipes = []) {
        $db = getDB();
        $stmt = $db->prepare("
            UPDATE menu_items 
            SET name = :name, category = :category, price = :price, 
                description = :description, image_url = :image_url, is_available = :is_available 
            WHERE id = :id
        ");
        $success = $stmt->execute([
            ':id'           => $id,
            ':name'         => $name,
            ':category'     => $category,
            ':price'        => $price,
            ':description'  => $description,
            ':image_url'    => $imageUrl,
            ':is_available' => $isAvailable ? 1 : 0
        ]);

        if ($success && !empty($recipes)) {
            self::saveRecipesForItem($id, $recipes);
        }
        return $success;
    }

    public static function toggleAvailability($id) {
        $db = getDB();
        $stmt = $db->prepare("UPDATE menu_items SET is_available = CASE WHEN is_available = 1 THEN 0 ELSE 1 END WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public static function delete($id) {
        $db = getDB();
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
        // Delete existing recipes for this item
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

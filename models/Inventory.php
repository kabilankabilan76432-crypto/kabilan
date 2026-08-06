<?php
// BiryaniTrack - Inventory Management & Recipe Automation Engine

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Notification.php';

class Inventory {

    public static function getAllItems($search = '', $lowStockOnly = false) {
        $db = getDB();
        $sql = "SELECT *, (current_stock <= min_stock_level) AS is_low_stock FROM inventory WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $sql .= " AND (item_name LIKE :search OR unit_of_measure LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        if ($lowStockOnly) {
            $sql .= " AND (current_stock <= min_stock_level)";
        }

        $sql .= " ORDER BY is_low_stock DESC, item_name ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findById($id) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM inventory WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public static function create($itemName, $currentStock, $minStockLevel, $unitOfMeasure = 'kg', $costPerUnit = 0.00) {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO inventory (item_name, current_stock, min_stock_level, unit_of_measure, cost_per_unit)
            VALUES (:name, :stock, :min_level, :unit, :cost)
        ");
        $success = $stmt->execute([
            ':name'      => $itemName,
            ':stock'     => $currentStock,
            ':min_level' => $minStockLevel,
            ':unit'      => $unitOfMeasure,
            ':cost'      => $costPerUnit
        ]);

        if ($success) {
            $id = $db->lastInsertId();
            self::logTransaction($id, 'Refill', $currentStock, 0, $currentStock, null, 'Initial Inventory Setup');
            return $id;
        }
        return false;
    }

    public static function update($id, $itemName, $minStockLevel, $unitOfMeasure, $costPerUnit) {
        $db = getDB();
        $stmt = $db->prepare("
            UPDATE inventory 
            SET item_name = :name, min_stock_level = :min_level, unit_of_measure = :unit, cost_per_unit = :cost
            WHERE id = :id
        ");
        return $stmt->execute([
            ':id'        => $id,
            ':name'      => $itemName,
            ':min_level' => $minStockLevel,
            ':unit'      => $unitOfMeasure,
            ':cost'      => $costPerUnit
        ]);
    }

    public static function adjustStock($id, $qtyChange, $type = 'Refill', $referenceOrderNo = null, $notes = '') {
        $db = getDB();
        $item = self::findById($id);
        if (!$item) return false;

        $previousStock = floatval($item['current_stock']);
        $change = floatval($qtyChange);

        if (in_array($type, ['Deduct', 'Wastage'])) {
            $newStock = max(0, $previousStock - $change);
            $actualQtyChanged = $previousStock - $newStock;
        } else { // Refill or Adjustment
            $newStock = $previousStock + $change;
            $actualQtyChanged = $change;
        }

        $stmt = $db->prepare("UPDATE inventory SET current_stock = :new_stock WHERE id = :id");
        $updated = $stmt->execute([':new_stock' => $newStock, ':id' => $id]);

        if ($updated) {
            self::logTransaction($id, $type, $actualQtyChanged, $previousStock, $newStock, $referenceOrderNo, $notes);
            
            // Check for Low Stock Trigger
            if ($newStock <= floatval($item['min_stock_level'])) {
                Notification::create(
                    'Low Inventory',
                    "Alert: Raw ingredient '{$item['item_name']}' is low ({$newStock} {$item['unit_of_measure']} remaining, Minimum: {$item['min_stock_level']} {$item['unit_of_measure']})."
                );
            }
            return true;
        }
        return false;
    }

    public static function delete($id) {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM inventory WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public static function logTransaction($inventoryId, $type, $quantity, $previousStock, $newStock, $orderNo = null, $notes = '') {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO inventory_transactions (inventory_id, transaction_type, quantity, previous_stock, new_stock, reference_order_no, notes)
            VALUES (:iid, :type, :qty, :prev, :new, :order_no, :notes)
        ");
        return $stmt->execute([
            ':iid'      => $inventoryId,
            ':type'     => $type,
            ':qty'      => $quantity,
            ':prev'     => $previousStock,
            ':new'      => $newStock,
            ':order_no' => $orderNo,
            ':notes'    => $notes
        ]);
    }

    public static function getTransactionHistory($inventoryId = null, $limit = 50) {
        $db = getDB();
        $sql = "
            SELECT t.*, i.item_name, i.unit_of_measure 
            FROM inventory_transactions t
            JOIN inventory i ON t.inventory_id = i.id
        ";
        $params = [];
        if ($inventoryId) {
            $sql .= " WHERE t.inventory_id = :iid";
            $params[':iid'] = $inventoryId;
        }
        $sql .= " ORDER BY t.created_at DESC LIMIT " . intval($limit);

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * AUTOMATED RECIPE INVENTORY DEDUCTION AFTER ORDER CONFIRMATION
     */
    public static function deductStockForOrder($orderId, $orderNumber) {
        $db = getDB();
        
        // Fetch items in order
        $stmt = $db->prepare("SELECT menu_item_id, quantity, item_name FROM order_items WHERE order_id = :oid");
        $stmt->execute([':oid' => $orderId]);
        $orderItems = $stmt->fetchAll();

        foreach ($orderItems as $item) {
            $menuItemId = $item['menu_item_id'];
            $orderedQty = floatval($item['quantity']);

            // Get recipes for this menu item
            $recipeStmt = $db->prepare("SELECT inventory_id, quantity_required FROM recipes WHERE menu_item_id = :mid");
            $recipeStmt->execute([':mid' => $menuItemId]);
            $recipes = $recipeStmt->fetchAll();

            foreach ($recipes as $r) {
                $inventoryId = $r['inventory_id'];
                $unitQtyRequired = floatval($r['quantity_required']);
                $totalDeduction = $unitQtyRequired * $orderedQty;

                self::adjustStock(
                    $inventoryId, 
                    $totalDeduction, 
                    'Deduct', 
                    $orderNumber, 
                    "Auto recipe deduction for {$orderedQty}x {$item['item_name']}"
                );
            }
        }
    }

    public static function getLowStockAlerts() {
        return self::getAllItems('', true);
    }
}

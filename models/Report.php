<?php
// BiryaniTrack - Analytics, Reports & SDG 12 Waste Metrics Model

require_once __DIR__ . '/../config/database.php';

class Report {

    public static function getSalesReport($dateFrom = null, $dateTo = null) {
        $db = getDB();
        $sql = "
            SELECT 
                DATE(created_at) as sales_date,
                COUNT(id) as total_orders,
                SUM(CASE WHEN order_status IN ('Delivered', 'Served') THEN 1 ELSE 0 END) as completed_orders,
                SUM(CASE WHEN order_status IN ('Cancelled', 'Rejected') THEN 1 ELSE 0 END) as cancelled_orders,
                COALESCE(SUM(CASE WHEN order_status NOT IN ('Cancelled', 'Rejected', 'Awaiting Payment') THEN total_amount ELSE 0 END), 0) as total_revenue,
                COALESCE(AVG(CASE WHEN order_status NOT IN ('Cancelled', 'Rejected', 'Awaiting Payment') THEN total_amount ELSE NULL END), 0) as avg_order_value
            FROM orders
            WHERE order_status != 'Awaiting Payment'
        ";
        $params = [];

        if ($dateFrom) {
            $sql .= " AND DATE(created_at) >= :dfrom";
            $params[':dfrom'] = $dateFrom;
        }

        if ($dateTo) {
            $sql .= " AND DATE(created_at) <= :dto";
            $params[':dto'] = $dateTo;
        }

        $sql .= " GROUP BY DATE(created_at) ORDER BY sales_date DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getTopSellingBiryani($limit = 5) {
        $db = getDB();
        $stmt = $db->query("
            SELECT oi.item_name, m.category, SUM(oi.quantity) as total_qty_sold, SUM(oi.subtotal) as total_revenue
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            LEFT JOIN menu_items m ON oi.menu_item_id = m.id
            WHERE o.order_status NOT IN ('Cancelled', 'Rejected', 'Awaiting Payment')
            GROUP BY oi.menu_item_id, oi.item_name, m.category
            ORDER BY total_qty_sold DESC
            LIMIT " . intval($limit)
        );
        return $stmt->fetchAll();
    }

    public static function getInventoryUsageReport() {
        $db = getDB();
        $stmt = $db->query("
            SELECT 
                i.item_name, 
                i.unit_of_measure, 
                i.current_stock, 
                i.min_stock_level,
                COALESCE(SUM(CASE WHEN t.transaction_type = 'Deduct' THEN t.quantity ELSE 0 END), 0) as total_deducted,
                COALESCE(SUM(CASE WHEN t.transaction_type = 'Refill' THEN t.quantity ELSE 0 END), 0) as total_refilled,
                COALESCE(SUM(CASE WHEN t.transaction_type = 'Wastage' THEN t.quantity ELSE 0 END), 0) as total_wasted
            FROM inventory i
            LEFT JOIN inventory_transactions t ON i.id = t.inventory_id
            GROUP BY i.id, i.item_name, i.unit_of_measure, i.current_stock, i.min_stock_level
            ORDER BY total_deducted DESC
        ");
        return $stmt->fetchAll();
    }

    public static function getSalesTrendChartData($days = 7) {
        $db = getDB();
        $dates = [];
        $sales = [];
        $orders = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i days"));
            $dates[] = date('d M', strtotime($d));

            $stmt = $db->prepare("
                SELECT COALESCE(SUM(total_amount), 0) as revenue, COUNT(id) as order_count 
                FROM orders 
                WHERE DATE(created_at) = :d AND order_status NOT IN ('Cancelled', 'Rejected', 'Awaiting Payment')
            ");
            $stmt->execute([':d' => $d]);
            $row = $stmt->fetch();

            $sales[] = floatval($row['revenue']);
            $orders[] = intval($row['order_count']);
        }

        return [
            'labels' => $dates,
            'revenue' => $sales,
            'orders' => $orders
        ];
    }

    public static function getPeakOrderingHours() {
        $db = getDB();
        $hourExpr = (getDbDriver() === 'sqlite') ? "CAST(strftime('%H', created_at) AS INTEGER)" : "HOUR(created_at)";
        $stmt = $db->query("
            SELECT {$hourExpr} as hour_of_day, COUNT(id) as total_orders
            FROM orders
            WHERE order_status != 'Awaiting Payment'
            GROUP BY {$hourExpr}
            ORDER BY hour_of_day ASC
        ");
        return $stmt->fetchAll();
    }

    public static function getSDGWasteReductionMetrics() {
        $db = getDB();
        
        // Calculate estimated food savings based on recipe precision
        $stmt = $db->query("SELECT COALESCE(SUM(quantity), 0) FROM inventory_transactions WHERE transaction_type = 'Deduct'");
        $totalDeductedKg = $stmt->fetchColumn();

        $stmtW = $db->query("SELECT COALESCE(SUM(quantity), 0) FROM inventory_transactions WHERE transaction_type = 'Wastage'");
        $totalWastedKg = $stmtW->fetchColumn();

        $efficiencyRatio = ($totalDeductedKg > 0) ? round((1 - ($totalWastedKg / ($totalDeductedKg + $totalWastedKg))) * 100, 1) : 98.5;

        return [
            'total_ingredient_used_kg' => floatval($totalDeductedKg),
            'total_ingredient_wasted_kg' => floatval($totalWastedKg),
            'resource_efficiency_score' => $efficiencyRatio, // %
            'sdg_goal' => 'SDG 12: Responsible Consumption and Production'
        ];
    }
}

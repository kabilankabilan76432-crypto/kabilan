<?php
// BiryaniTrack - CSV / Excel Report Exporter
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/Report.php';

requireAdmin();

$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo   = $_GET['date_to'] ?? date('Y-m-d');

$salesReport = Report::getSalesReport($dateFrom, $dateTo);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=BiryaniTrack_Sales_Report_' . $dateFrom . '_to_' . $dateTo . '.csv');

$output = fopen('php://output', 'w');

// Header row
fputcsv($output, ['Sales Date', 'Total Orders', 'Completed Orders', 'Cancelled Orders', 'Total Revenue (INR)', 'Average Order Value (INR)']);

foreach ($salesReport as $row) {
    fputcsv($output, [
        $row['sales_date'],
        $row['total_orders'],
        $row['completed_orders'],
        $row['cancelled_orders'],
        $row['total_revenue'],
        $row['avg_order_value']
    ]);
}

fclose($output);
exit;

<?php
require 'config.php';

// Filters
$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';
$product_id = $_GET['product_id'] ?? '';
$status = $_GET['status'] ?? '';

// Build query
$sql = "SELECT s.id, s.product_name, s.client_name, s.serial_number, s.client_tel, s.price, s.status, s.sale_date FROM sales s WHERE 1=1";
$params = [];

if ($start) {
    $sql .= " AND s.sale_date >= ?";
    $params[] = $start;
}
if ($end) {
    $sql .= " AND s.sale_date <= ?";
    $params[] = $end;
}
if ($product_id) {
    $sql .= " AND s.product_id = ?";
    $params[] = $product_id;
}
if ($status) {
    $sql .= " AND s.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY s.sale_date DESC, s.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sales = $stmt->fetchAll();

// Generate filename
$date = date('Y-m-d');
$filename = "olix-sales-{$date}.csv";

// Output CSV headers
header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=\"$filename\"");

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for UTF-8 (optional, helps Excel)
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// CSV headers
fputcsv($output, ['ID', 'Product', 'Client', 'Serial', 'Tel', 'Price (RWF)', 'Status', 'Date']);

// Data rows
foreach ($sales as $sale) {
    fputcsv($output, [
        $sale['id'],
        $sale['product_name'],
        $sale['client_name'],
        $sale['serial_number'] ?? '',
        $sale['client_tel'],
        number_format($sale['price'], 2, '.', ''),
        $sale['status'],
        $sale['sale_date']
    ]);
}

fclose($output);
exit;

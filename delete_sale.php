<?php
require 'auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = (int)$_POST['id'];
    
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        flash('Invalid request', 'error');
        header('Location: index.php');
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM sales WHERE id = ?");
    $stmt->execute([$id]);
    $sale = $stmt->fetch();
    
    if (!$sale) {
        flash('Sale not found', 'error');
        header('Location: index.php');
        exit;
    }
    
    // Move to recycle bin
    $stmt = $pdo->prepare("INSERT INTO recycle_bin (type, item_id, product_id, product_name, client_name, client_tel, serial_number, buyer_nid, price, status, sale_date, created_at) VALUES ('sale', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$sale['id'], $sale['product_id'], $sale['product_name'], $sale['client_name'], $sale['client_tel'], $sale['serial_number'], $sale['buyer_nid'], $sale['price'], $sale['status'], $sale['sale_date'], $sale['created_at']]);
    
    // Delete from sales
    $pdo->prepare("DELETE FROM sales WHERE id = ?")->execute([$id]);
    
    flash('Sale moved to recycle bin', 'success');
    $redirect = $_POST['redirect'] ?? 'index.php';
    header("Location: $redirect");
    exit;
}

flash('Invalid request', 'error');
header('Location: index.php');
exit;
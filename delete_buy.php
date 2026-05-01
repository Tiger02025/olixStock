<?php
require 'auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_buy'])) {
    $id = (int)$_POST['buy_id'];
    
    // Get buy details before deletion
    $stmt = $pdo->prepare("SELECT * FROM buys WHERE id = ?");
    $stmt->execute([$id]);
    $buy = $stmt->fetch();
    
    if ($buy) {
        // Move to recycle bin
        $stmt = $pdo->prepare("INSERT INTO recycle_bin (type, item_id, buyer_name, buyer_nid, buyer_phone, product_name, serial_number, price, buy_date, created_at) VALUES ('buy', ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$buy['id'], $buy['buyer_name'], $buy['buyer_nid'], $buy['buyer_phone'], $buy['product_name'], $buy['serial_number'], $buy['price'], $buy['buy_date'], $buy['created_at']]);
        
        // Delete from buys
        $pdo->prepare("DELETE FROM buys WHERE id = ?")->execute([$id]);
        flash('Buy moved to recycle bin', 'success');
    } else {
        flash('Buy record not found', 'error');
    }
    header('Location: buys.php');
    exit;
}

flash('Invalid request', 'error');
header('Location: buys.php');
exit;
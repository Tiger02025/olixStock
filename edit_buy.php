<?php
require 'auth.php';

// Handle form submission for updating buy
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buy_id'])) {
    $id = (int)$_POST['buy_id'];
    $buyer_name = trim($_POST['buyer_name']);
    $buyer_nid = trim($_POST['buyer_nid']);
    $buyer_phone = trim($_POST['buyer_phone'] ?? '');
    $product_name = trim($_POST['product_name']);
    $serial_number = trim($_POST['serial_number'] ?? '');
    $price = (float)$_POST['price'];
    $buy_date = $_POST['buy_date'];
    
    $stmt = $pdo->prepare("UPDATE buys SET buyer_name = ?, buyer_nid = ?, buyer_phone = ?, product_name = ?, serial_number = ?, price = ?, buy_date = ? WHERE id = ?");
    $stmt->execute([$buyer_name, $buyer_nid, $buyer_phone, $product_name, $serial_number, $price, $buy_date, $id]);
    
    flash('Buy record updated successfully', 'success');
    header('Location: buys.php');
    exit;
}

// Handle GET request to show edit form
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM buys WHERE id = ?");
    $stmt->execute([$id]);
    $buy = $stmt->fetch();
    
    if (!$buy) {
        flash('Buy record not found', 'error');
        header('Location: buys.php');
        exit;
    }
} else {
    flash('Invalid request', 'error');
    header('Location: buys.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Buy - OLIX STOCK</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <h1 id="olixTitle" style="cursor: pointer; user-select: none;">OLIX STOCK</h1>
        <div class="nav-links">
            <a href="index.php">Sales</a>
            <a href="stock.php">Stock</a>
            <a href="buys.php" class="active">Buys</a>
            <a href="report.php">Report</a>
        </div>
        <div class="nav-links" style="margin-left: auto;">
            <a href="?logout" class="btn btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <h2 style="color: #00e5ff; margin-bottom: 1.5rem;">Edit Buy Record</h2>
            <form method="POST">
                <input type="hidden" name="buy_id" value="<?= e($buy['id']) ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Buyer Name</label>
                        <input type="text" name="buyer_name" class="form-control" value="<?= e($buy['buyer_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="buyer_phone" class="form-control" value="<?= e($buy['buyer_phone'] ?? '') ?>" placeholder="+250...">
                    </div>
                    <div class="form-group">
                        <label>National ID</label>
                        <input type="text" name="buyer_nid" class="form-control" value="<?= e($buy['buyer_nid']) ?>" placeholder="11985..." required>
                    </div>
                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" name="product_name" class="form-control" value="<?= e($buy['product_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Serial Number</label>
                        <input type="text" name="serial_number" class="form-control" value="<?= e($buy['serial_number'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Price (RWF)</label>
                        <input type="number" step="0.01" name="price" class="form-control" value="<?= e($buy['price']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Date & Time</label>
                        <input type="datetime-local" name="buy_date" class="form-control" value="<?= date('Y-m-d\TH:i', strtotime($buy['buy_date'])) ?>" required>
                    </div>
                </div>
                <div style="margin-top: 1.5rem; display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Update Buy</button>
                    <a href="buys.php" class="btn btn-secondary" style="flex: 1;">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    <script>
        setTimeout(() => {
            const flash = document.querySelector('.flash');
            if (flash) flash.remove();
        }, 3000);
    </script>
</body>
</html>
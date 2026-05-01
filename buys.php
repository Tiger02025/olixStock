<?php
require 'auth.php';

// Handle add buy
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_buy'])) {
    $buyer_name = trim($_POST['buyer_name']);
    $buyer_nid = trim($_POST['buyer_nid']);
    $buyer_phone = trim($_POST['buyer_phone'] ?? '');
    $product_name = trim($_POST['product_name']);
    $serial_number = trim($_POST['serial_number'] ?? '');
    $price = (float)$_POST['price'];
    $buy_date = $_POST['buy_date'];
    
    $stmt = $pdo->prepare("INSERT INTO buys (buyer_name, buyer_nid, buyer_phone, product_name, serial_number, price, buy_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$buyer_name, $buyer_nid, $buyer_phone, $product_name, $serial_number, $price, $buy_date]);
    
    flash('Buy record added successfully', 'success');
    header('Location: buys.php');
    exit;
}

// Handle delete buy
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_buy'])) {
    $id = (int)$_POST['buy_id'];
    $pdo->prepare("DELETE FROM buys WHERE id = ?")->execute([$id]);
    flash('Buy record deleted successfully', 'success');
    header('Location: buys.php');
    exit;
}

// Get all buys
$buys = $pdo->query("SELECT * FROM buys ORDER BY buy_date DESC, id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buys - OLIX STOCK</title>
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
        <div class="add-section">
            <h2 style="color: #00e5ff;">Buys Management</h2>
            <button class="btn btn-primary" onclick="openBuyModal()">+ Add Buy</button>
        </div>

        <!-- Table -->
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Buyer Name</th>
                        <th>Phone Number</th>
                        <th>National ID</th>
                        <th>Product Name</th>
                        <th>Serial Number</th>
                        <th>Price</th>
                        <th>Date & Time</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($buys)): ?>
                        <tr>
                            <td colspan="9" class="empty-state">
                                <p>No buy records found.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($buys as $buy): ?>
                            <tr>
                                <td><?= e($buy['id']) ?></td>
                                <td><?= e($buy['buyer_name']) ?></td>
                                <td><?= e($buy['buyer_phone'] ?? '-') ?></td>
                                <td><?= e($buy['buyer_nid']) ?></td>
                                <td><?= e($buy['product_name']) ?></td>
                                <td><?= e($buy['serial_number'] ?? '-') ?></td>
                                <td><?= formatRWF($buy['price']) ?></td>
                                <td><?= e($buy['buy_date']) ?></td>
                                <td>
                                    <a href="edit_buy.php?id=<?= e($buy['id']) ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <form method="POST" action="delete_buy.php" style="display:inline;" onsubmit="return confirm('Delete this buy record?');">
                                        <input type="hidden" name="delete_buy" value="1">
                                        <input type="hidden" name="buy_id" value="<?= e($buy['id']) ?>">
                                        <button class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal-overlay" id="buyModalOverlay">
        <div class="modal">
            <div class="modal-header">
                <h2>Add New Buy</h2>
                <button class="modal-close" onclick="closeBuyModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="add_buy" value="1">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Buyer Name</label>
                        <input type="text" name="buyer_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="buyer_phone" class="form-control" placeholder="+250...">
                    </div>
                    <div class="form-group">
                        <label>National ID</label>
                        <input type="text" name="buyer_nid" class="form-control" placeholder="11985..." required>
                    </div>
                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" name="product_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Serial Number</label>
                        <input type="text" name="serial_number" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Price (RWF)</label>
                        <input type="number" step="0.01" name="price" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Date & Time</label>
                        <input type="datetime-local" name="buy_date" class="form-control" value="<?= date('Y-m-d\TH:i') ?>" required>
                    </div>
                </div>
                <div style="margin-top: 1.5rem; display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Add Buy</button>
                    <button type="button" class="btn btn-secondary" onclick="closeBuyModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        setTimeout(() => {
            const flash = document.querySelector('.flash');
            if (flash) flash.remove();
        }, 3000);

        function openBuyModal() {
            document.getElementById('buyModalOverlay').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeBuyModal() {
            document.getElementById('buyModalOverlay').classList.remove('active');
            document.body.style.overflow = '';
        }

        document.getElementById('buyModalOverlay').addEventListener('click', (e) => {
            if (e.target === e.currentTarget) closeBuyModal();
        });
    </script>
</body>
</html>
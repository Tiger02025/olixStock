<?php
require 'auth.php';

// Handle restore from recycle bin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_id'])) {
    $restore_id = (int)$_POST['restore_id'];
    $stmt = $pdo->prepare("SELECT * FROM recycle_bin WHERE id = ?");
    $stmt->execute([$restore_id]);
    $item = $stmt->fetch();
    
    if (!$item) {
        flash('Item not found in recycle bin', 'error');
        header('Location: recycle_bin.php');
        exit;
    }
    
    try {
        if ($item['type'] === 'sale') {
            // Check if sale already exists
            $check = $pdo->prepare("SELECT id FROM sales WHERE id = ?");
            $check->execute([$item['item_id']]);
            if ($check->fetch()) {
                // Sale exists, update it
                $stmt = $pdo->prepare("UPDATE sales SET product_id = ?, product_name = ?, client_name = ?, client_tel = ?, serial_number = ?, buyer_nid = ?, price = ?, status = ?, sale_date = ? WHERE id = ?");
                $stmt->execute([$item['product_id'], $item['product_name'], $item['client_name'], $item['client_tel'], $item['serial_number'], $item['buyer_nid'], $item['price'], $item['status'], $item['sale_date'], $item['item_id']]);
            } else {
                // Insert new sale with original ID
                $stmt = $pdo->prepare("INSERT INTO sales (id, product_id, product_name, client_name, client_tel, serial_number, buyer_nid, price, status, sale_date, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$item['item_id'], $item['product_id'], $item['product_name'], $item['client_name'], $item['client_tel'], $item['serial_number'], $item['buyer_nid'], $item['price'], $item['status'], $item['sale_date'], $item['created_at']]);
            }
        } elseif ($item['type'] === 'product') {
            // Check if product already exists
            $check = $pdo->prepare("SELECT id FROM products WHERE id = ?");
            $check->execute([$item['item_id']]);
            if ($check->fetch()) {
                // Product exists, update it
                $stmt = $pdo->prepare("UPDATE products SET name = ?, category = ?, price = ?, quantity = ?, serial_prefix = ? WHERE id = ?");
                $stmt->execute([$item['name'], $item['category'], $item['price'], $item['quantity'], $item['serial_prefix'], $item['item_id']]);
            } else {
                // Insert new product with original ID
                $stmt = $pdo->prepare("INSERT INTO products (id, name, category, price, quantity, serial_prefix, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$item['item_id'], $item['name'], $item['category'], $item['price'], $item['quantity'], $item['serial_prefix'], $item['created_at']]);
            }
        } elseif ($item['type'] === 'buy') {
            // Check if buy already exists
            $check = $pdo->prepare("SELECT id FROM buys WHERE id = ?");
            $check->execute([$item['item_id']]);
            if ($check->fetch()) {
                // Buy exists, update it
                $stmt = $pdo->prepare("UPDATE buys SET buyer_name = ?, buyer_nid = ?, buyer_phone = ?, product_name = ?, serial_number = ?, price = ?, buy_date = ? WHERE id = ?");
                $stmt->execute([$item['buyer_name'], $item['buyer_nid'], $item['buyer_phone'], $item['product_name'], $item['serial_number'], $item['price'], $item['buy_date'], $item['item_id']]);
            } else {
                // Insert new buy with original ID
                $stmt = $pdo->prepare("INSERT INTO buys (id, buyer_name, buyer_nid, buyer_phone, product_name, serial_number, price, buy_date, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$item['item_id'], $item['buyer_name'], $item['buyer_nid'], $item['buyer_phone'], $item['product_name'], $item['serial_number'], $item['price'], $item['buy_date'], $item['created_at']]);
            }
        }
        flash('Item restored successfully', 'success');
        
        // Remove from recycle bin
        $pdo->prepare("DELETE FROM recycle_bin WHERE id = ?")->execute([$restore_id]);
    } catch (PDOException $e) {
        flash('Error restoring item', 'error');
    }
    header('Location: recycle_bin.php');
    exit;
}

// Get all items from recycle bin
$recycle_items = $pdo->query("SELECT * FROM recycle_bin ORDER BY deleted_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recycle Bin - OLIX STOCK</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <h1 id="olixTitle" style="cursor: pointer; user-select: none;">OLIX STOCK</h1>
        <div class="nav-links">
            <a href="index.php">Sales</a>
            <a href="stock.php">Stock</a>
            <a href="buys.php">Buys</a>
            <a href="report.php">Report</a>
        </div>
        <div class="nav-links" style="margin-left: auto;">
            <a href="?logout" class="btn btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="add-section">
            <h2 style="color: #ff3d71;">Recycle Bin (Protected)</h2>
            <p style="color: #9ca3af; font-size: 0.9rem;">Items here cannot be permanently deleted.</p>
        </div>

        <div class="flash-container">
            <?php if ($flash = getFlash()): ?>
                <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Type</th>
                        <th>Name/Product</th>
                        <th>Deleted At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recycle_items)): ?>
                        <tr>
                            <td colspan="5" class="empty-state">
                                <p>Recycle bin is empty.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recycle_items as $item): ?>
                            <tr>
                                <td><?= e($item['id']) ?></td>
                                <td>
                                    <span class="badge" style="background: rgba(255, 61, 113, 0.2);">
                                        <?= e(ucfirst($item['type'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($item['type'] === 'sale'): ?>
                                        <?= e($item['product_name'] ?? 'Sale #' . $item['item_id']) ?>
                                    <?php else: ?>
                                        <?= e($item['name'] ?? 'Product #' . $item['item_id']) ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($item['deleted_at']) ?></td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="restore_id" value="<?= e($item['id']) ?>">
                                        <button class="btn btn-secondary btn-sm">Restore</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script>
        setTimeout(() => {
            const flash = document.querySelector('.flash');
            if (flash) flash.remove();
        }, 3000);

        // 7-click secret to recycle bin
        let clickCount = 0;
        document.getElementById('olixTitle').addEventListener('click', () => {
            clickCount++;
            if (clickCount >= 7) {
                window.location.href = 'recycle_bin.php';
                clickCount = 0;
            }
        });
        document.addEventListener('click', (e) => {
            if (e.target !== document.getElementById('olixTitle')) {
                clickCount = 0;
            }
        });
    </script>
</body>
</html>
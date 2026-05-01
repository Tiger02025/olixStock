<?php
require 'auth.php';

// Filters
$start = $_GET['start'] ?? date('Y-m-01');
$end = $_GET['end'] ?? date('Y-m-d');
$product_id = $_GET['product_id'] ?? '';
$status = $_GET['status'] ?? '';

// Build query
$sql = "SELECT s.*, p.name as product_name FROM sales s LEFT JOIN products p ON s.product_id = p.id WHERE 1=1";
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

// Get all products for dropdown
$allProducts = $pdo->query("SELECT id, name FROM products ORDER BY name")->fetchAll();

// Summary calculations
$totalTransactions = count($sales);
$totalRevenue = array_sum(array_column($sales, 'price'));
$avgSale = $totalTransactions > 0 ? $totalRevenue / $totalTransactions : 0;
$unitsReturned = 0;
foreach ($sales as $sale) {
    if ($sale['status'] === 'RETURNED') {
        $unitsReturned++;
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OLIX STOCK — Report</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <h1 id="olixTitle" style="cursor: pointer; user-select: none;">OLIX STOCK</h1>
        <div class="nav-links">
            <a href="index.php">Sales</a>
            <a href="stock.php">Stock</a>
            <a href="buys.php">Buys</a>
            <a href="report.php" class="active">Report</a>
        </div>
        <div class="nav-links" style="margin-left: auto;">
            <a href="?logout" class="btn btn-sm">Logout</a>
        </div>
    </nav>

    <div class="flash-container">
        <?php if ($flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="container">
        <h2 style="color: #00e5ff; margin-bottom: 1.5rem;">Sales Report</h2>

        <!-- Filters -->
        <div class="filter-bar">
            <div class="filter-group">
                <label>Start Date</label>
                <input type="date" name="start" class="form-control" value="<?= e($start) ?>">
            </div>
            <div class="filter-group">
                <label>End Date</label>
                <input type="date" name="end" class="form-control" value="<?= e($end) ?>">
            </div>
            <div class="filter-group">
                <label>Product</label>
                <select name="product_id" class="form-control">
                    <option value="">All Products</option>
                    <?php foreach ($allProducts as $p): ?>
                        <option value="<?= e($p['id']) ?>" <?= $product_id == $p['id'] ? 'selected' : '' ?>>
                            <?= e($p['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="SOLD" <?= $status === 'SOLD' ? 'selected' : '' ?>>SOLD</option>
                    <option value="PENDING" <?= $status === 'PENDING' ? 'selected' : '' ?>>PENDING</option>
                    <option value="RETURNED" <?= $status === 'RETURNED' ? 'selected' : '' ?>>RETURNED</option>
                </select>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="report.php" class="btn btn-secondary">Clear</a>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="summary-cards">
            <div class="summary-card">
                <h3>Total Transactions</h3>
                <div class="value"><?= $totalTransactions ?></div>
            </div>
            <div class="summary-card alt">
                <h3>Total Revenue</h3>
                <div class="value"><?= formatRWF($totalRevenue) ?></div>
            </div>
            <div class="summary-card">
                <h3>Average Sale</h3>
                <div class="value"><?= formatRWF($avgSale) ?></div>
            </div>
            <div class="summary-card warn">
                <h3>Units Returned</h3>
                <div class="value"><?= $unitsReturned ?></div>
            </div>
        </div>

        <!-- Export CSV Button -->
        <div style="margin-bottom: 1rem;">
            <a href="export_csv.php?<?= $_SERVER['QUERY_STRING'] ?>" class="btn btn-secondary" target="_blank">
                Export CSV
            </a>
        </div>

        <!-- Report Table -->
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th>Client</th>
                        <th>Serial</th>
                        <th>Tel</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sales)): ?>
                        <tr>
                            <td colspan="8" class="empty-state">
                                <p>No sales found for the selected criteria.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($sales as $sale): ?>
                            <tr>
                                <td><?= e($sale['id']) ?></td>
                                <td><?= e($sale['product_name']) ?></td>
                                <td><?= e($sale['client_name']) ?></td>
                                <td><?= e($sale['serial_number'] ?? '-') ?></td>
                                <td><?= e($sale['client_tel']) ?></td>
                                <td><?= formatRWF($sale['price']) ?></td>
                                <td>
                                    <span class="badge badge-<?= strtolower($sale['status']) ?>">
                                        <?= e($sale['status']) ?>
                                    </span>
                                </td>
                                <td><?= e($sale['sale_date']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Flash auto-dismiss -->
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

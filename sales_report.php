<?php
require 'config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Only allow admins
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

date_default_timezone_set('Asia/Manila');

// Default: show all sales
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

$query = "
    SELECT 
        s.id AS sale_id,
        s.amount,
        s.sale_date,
        u.name AS customer_name,
        p.name AS product_name,
        p.image
    FROM sales s
    JOIN users u ON s.user_id = u.id
    JOIN products p ON s.product_id = p.id
    WHERE 1
";

$params = [];

if ($from && $to) {
    $query .= " AND DATE(s.sale_date) BETWEEN ? AND ?";
    $params = [$from, $to];
}

$query .= " ORDER BY s.sale_date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total
$total = 0;
foreach ($sales as $s) {
    $total += $s['amount'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sales Report — Ukay Shop</title>
<style>
body { font-family: Arial, sans-serif; background: #f6f5f3; padding: 20px; }
.container { max-width: 1000px; margin: auto; background: #fff; padding: 25px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
h2 { text-align: center; margin-bottom: 25px; }
form { text-align: center; margin-bottom: 20px; }
input[type="date"] { padding: 6px 10px; border: 1px solid #ccc; border-radius: 6px; }
button { padding: 8px 14px; border: none; border-radius: 6px; background: #4caf50; color: white; font-weight: 600; cursor: pointer; }
table { width: 100%; border-collapse: collapse; margin-top: 10px; }
th, td { padding: 12px; border-bottom: 1px solid #ddd; text-align: left; vertical-align: middle; }
th { background: #f1ede7; }
img { width: 60px; border-radius: 8px; }
.total-box { text-align: right; font-size: 18px; margin-top: 15px; font-weight: bold; }
.back-btn { text-decoration:none; color:#333; background:#d7c9af; padding:8px 14px; border-radius:8px; display:inline-block; margin-top:20px; }
.empty { text-align:center; color:#888; font-style:italic; margin:15px 0; }
</style>
</head>
<body>
<div class="container">
    <h2>💰 Sales Report</h2>

    <form method="get">
        <label>From: <input type="date" name="from" value="<?= htmlspecialchars($from) ?>"></label>
        <label>To: <input type="date" name="to" value="<?= htmlspecialchars($to) ?>"></label>
        <button type="submit">Filter</button>
        <?php if ($from || $to): ?>
            <a href="sales_report.php" style="margin-left:10px; color:#f44336; text-decoration:none;">Clear</a>
        <?php endif; ?>
    </form>

    <?php if (empty($sales)): ?>
        <div class="empty">No sales found for the selected period.</div>
    <?php else: ?>
    <table>
        <tr>
            <th>Image</th>
            <th>Product</th>
            <th>Customer</th>
            <th>Amount</th>
            <th>Date</th>
        </tr>
        <?php foreach ($sales as $s): ?>
        <tr>
            <td><img src="<?= htmlspecialchars($s['image']) ?>" alt="Product"></td>
            <td><?= htmlspecialchars($s['product_name']) ?></td>
            <td><?= htmlspecialchars($s['customer_name']) ?></td>
            <td>₱<?= number_format($s['amount'], 2) ?></td>
            <td><?= date('M d, Y h:i A', strtotime($s['sale_date'])) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <div class="total-box">Total Sales: ₱<?= number_format($total, 2) ?></div>
    <?php endif; ?>

    <a href="admin_orders.php" class="back-btn">← Back to Orders</a>
</div>
</body>
</html>

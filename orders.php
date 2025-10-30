<?php
require 'config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? '';

// Fetch orders grouped by status
$statuses = ['pending', 'approved', 'declined'];
$ordersData = [];

foreach ($statuses as $status) {
    $stmt = $pdo->prepare("
        SELECT o.id AS order_id, p.name, p.price, p.image, o.status, o.created_at
        FROM orders o
        JOIN products p ON o.product_id = p.id
        WHERE o.user_id = ? AND o.status = ?
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$user_id, $status]);
    $ordersData[$status] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Orders — Ukay Shop</title>
<style>
body { font-family: Arial, sans-serif; padding: 20px; background: #f6f5f3; }
.container { max-width: 900px; margin: auto; background: #fff; padding: 25px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
h2 { text-align: center; margin-bottom: 30px; }
.section { margin-bottom: 40px; }
.section h3 { margin-bottom: 10px; color: #333; border-bottom: 2px solid #d7c9af; padding-bottom: 5px; }
table { width: 100%; border-collapse: collapse; margin-top: 10px; }
th, td { padding: 12px; border-bottom: 1px solid #ddd; text-align: left; }
th { background: #f1ede7; }
img { width: 60px; border-radius: 6px; }
.status-badge { padding: 6px 12px; border-radius: 8px; color: #fff; font-weight: 600; }
.status-pending { background: #e6b800; }
.status-approved { background: #4caf50; }
.status-declined { background: #f44336; }
.empty { text-align: center; color: #888; font-style: italic; margin: 15px 0; }
.back-btn { display:inline-block; margin-top:20px; text-decoration:none; color:#333; background:#d7c9af; padding:8px 14px; border-radius:8px; }
.back-btn:hover { background:#c3b499; }
</style>
</head>
<body>
<div class="container">
    <h2><?= htmlspecialchars($user_name) ?>’s Orders</h2>

    <?php foreach ($ordersData as $status => $orders): ?>
    <div class="section">
        <h3>
            <?php if ($status === 'pending') echo "🕓 Pending Orders"; ?>
            <?php if ($status === 'approved') echo "✅ Approved Orders"; ?>
            <?php if ($status === 'declined') echo "❌ Declined Orders"; ?>
        </h3>

        <?php if (empty($orders)): ?>
            <div class="empty">No <?= htmlspecialchars($status) ?> orders.</div>
        <?php else: ?>
        <table>
            <tr>
                <th>Image</th>
                <th>Product</th>
                <th>Price</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
            <?php foreach ($orders as $order): ?>
            <tr>
                <td><img src="<?= htmlspecialchars($order['image']) ?>" alt="Product"></td>
                <td><?= htmlspecialchars($order['name']) ?></td>
                <td>₱<?= number_format($order['price'], 2) ?></td>
                <td>
                    <span class="status-badge status-<?= htmlspecialchars($order['status']) ?>">
                        <?= ucfirst($order['status']) ?>
                    </span>
                </td>
                <td><?= date('M d, Y h:i A', strtotime($order['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <a href="home.php" class="back-btn">← Back to Shop</a>
</div>
</body>
</html>

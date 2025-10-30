<?php
require 'config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// ✅ Only allow admins
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

date_default_timezone_set('Asia/Manila');

// 🔁 Auto-cancel expired approved orders
$now = date('Y-m-d H:i:s');
$stmt = $pdo->query("SELECT id, product_id FROM orders WHERE status = 'approved' AND expiry_date IS NOT NULL AND expiry_date < '$now'");
$expiredOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($expiredOrders as $expired) {
    $pdo->prepare("UPDATE orders SET status = 'canceled' WHERE id = ?")->execute([$expired['id']]);
    $pdo->prepare("UPDATE products SET available = 1 WHERE id = ?")->execute([$expired['product_id']]);
}

// ✅ Handle order actions
// ✅ Handle order actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = $_POST['order_id'] ?? null;
    $action = $_POST['action'] ?? '';
    $expiry_date = $_POST['expiry_date'] ?? null;

    if ($order_id && in_array($action, ['approve', 'decline', 'cancel', 'sold'])) {
        $stmt = $pdo->prepare("SELECT o.*, p.name AS product_name, p.price, p.id AS product_id, u.id AS user_id
                               FROM orders o
                               JOIN products p ON o.product_id = p.id
                               JOIN users u ON o.user_id = u.id
                               WHERE o.id = ?");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($order) {
            $product_id = $order['product_id'];
            $user_id = $order['user_id'];

            if ($action === 'approve') {
                if (!$expiry_date) $expiry_date = date('Y-m-d H:i:s', strtotime('+3 days'));
                $stmt = $pdo->prepare("UPDATE orders SET status = 'approved', expiry_date = ? WHERE id = ?");
                $stmt->execute([$expiry_date, $order_id]);

                // make product unavailable
                $pdo->prepare("UPDATE products SET available = 0 WHERE id = ?")->execute([$product_id]);

                // decline only pending orders for same product
$pdo->prepare("
    UPDATE orders 
    SET status = 'declined' 
    WHERE product_id = ? 
      AND id != ? 
      AND status = 'pending'
")->execute([$product_id, $order_id]);

                // remove from others’ carts
                $pdo->prepare("DELETE FROM cart WHERE product_id = ? AND user_id != ?")->execute([$product_id, $user_id]);

            } elseif ($action === 'decline') {
                $pdo->prepare("UPDATE orders SET status = 'declined' WHERE id = ?")->execute([$order_id]);

            } elseif ($action === 'cancel') {
                $pdo->prepare("UPDATE orders SET status = 'canceled' WHERE id = ?")->execute([$order_id]);
                $pdo->prepare("UPDATE products SET available = 1 WHERE id = ?")->execute([$product_id]);

            } elseif ($action === 'sold') {
                // ✅ Mark this order as sold
                $pdo->prepare("UPDATE orders SET status = 'sold' WHERE id = ?")->execute([$order_id]);

                // keep product unavailable (sold)
                $pdo->prepare("UPDATE products SET available = 0 WHERE id = ?")->execute([$product_id]);

                // ✅ Prevent duplicate sale record
                $saleCheck = $pdo->prepare("SELECT COUNT(*) FROM sales WHERE order_id = ?");
                $saleCheck->execute([$order_id]);
                if ($saleCheck->fetchColumn() == 0) {
                    $saleStmt = $pdo->prepare("
                        INSERT INTO sales (order_id, user_id, product_id, amount, sale_date)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $saleStmt->execute([$order_id, $user_id, $product_id, $order['price'], $now]);
                }

               
            }
        }
    }
}
// ✅ Fetch all orders grouped by status
$statuses = ['pending', 'approved', 'declined', 'canceled', 'sold'];
$ordersData = [];

foreach ($statuses as $status) {
    $stmt = $pdo->prepare("
        SELECT 
            o.id AS order_id,
            o.user_id,
            u.name AS user_name,
            u.email AS user_email,
            u.picture AS user_picture,
            p.name AS product_name,
            p.price,
            p.image,
            o.status,
            o.created_at,
            o.expiry_date
        FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN products p ON o.product_id = p.id
        WHERE o.status = ?
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$status]);
    $ordersData[$status] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Orders — Ukay Shop</title>
<style>
body { font-family: Arial, sans-serif; background: #f6f5f3; padding: 25px; }
.container { max-width: 1050px; margin: auto; background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
h2 { text-align: center; margin-bottom: 30px; color: #333; }
.section { margin-bottom: 45px; }
.section h3 { border-bottom: 2px solid #d7c9af; padding-bottom: 5px; color: #333; margin-bottom: 10px; }
table { width: 100%; border-collapse: collapse; margin-top: 10px; }
th, td { padding: 12px; border-bottom: 1px solid #ddd; text-align: left; vertical-align: middle; }
th { background: #f1ede7; }
img { width: 70px; border-radius: 10px; }
.user-info { display: flex; align-items: center; gap: 10px; position: relative; }
.user-info img { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 1px solid #ddd; }
.user-tooltip { visibility: hidden; opacity: 0; position: absolute; bottom: -28px; left: 40px; background: #333; color: #fff; font-size: 13px; padding: 5px 8px; border-radius: 6px; transition: opacity 0.2s; white-space: nowrap; }
.user-info:hover .user-tooltip { visibility: visible; opacity: 1; }
.status-badge { padding: 6px 12px; border-radius: 8px; color: #fff; font-weight: 600; text-transform: capitalize; }
.status-pending { background: #e6b800; }
.status-approved { background: #4caf50; }
.status-declined { background: #f44336; }
.status-canceled { background: #777; }
.status-sold { background: #2196f3; }
.action-btns { display:flex; flex-wrap:wrap; gap:10px; }
button { padding:6px 10px; border:none; border-radius:6px; cursor:pointer; font-weight:600; }
.approve { background:#4caf50; color:white; }
.decline { background:#f44336; color:white; }
.cancel { background:#777; color:white; }
.sold { background:#2196f3; color:white; }
input[type="datetime-local"] { padding:6px; border:1px solid #ccc; border-radius:6px; }
.empty { text-align:center; color:#888; font-style:italic; margin:15px 0; }
.back-btn { text-decoration:none; color:#333; background:#d7c9af; padding:10px 18px; border-radius:8px; display:inline-block; margin-top:25px; font-weight:600; transition:0.3s; }
.back-btn:hover { background:#c8b793; }
</style>
</head>
<body>
<div class="container">
    <h2>🛒 Admin — Manage Orders</h2>

    <?php foreach ($ordersData as $status => $orders): ?>
    <div class="section">
        <h3>
            <?php if ($status === 'pending') echo "🕓 Pending Orders"; ?>
            <?php if ($status === 'approved') echo "✅ Approved Orders"; ?>
            <?php if ($status === 'declined') echo "❌ Declined Orders"; ?>
            <?php if ($status === 'canceled') echo "🚫 Canceled Orders"; ?>
            <?php if ($status === 'sold') echo "💰 Sold Orders"; ?>
        </h3>

        <?php if (empty($orders)): ?>
            <div class="empty">No <?= htmlspecialchars($status) ?> orders.</div>
        <?php else: ?>
        <table>
            <tr>
                <th>User</th>
                <th>Product Image</th>
                <th>Product</th>
                <th>Price</th>
                <th>Status</th>
                <th>Date</th>
                <th>Expiry</th>
                <?php if (in_array($status, ['pending','approved'])): ?><th>Action</th><?php endif; ?>
            </tr>
            <?php foreach ($orders as $o): ?>
            <tr>
                <td>
                    <div class="user-info">
                        <img src="<?= htmlspecialchars($o['user_picture'] ?: 'https://via.placeholder.com/36') ?>" alt="User">
                        <span><?= htmlspecialchars($o['user_name']) ?></span>
                        <div class="user-tooltip"><?= htmlspecialchars($o['user_email']) ?></div>
                    </div>
                </td>
                <td><img src="<?= htmlspecialchars($o['image']) ?>" alt="Product"></td>
                <td><?= htmlspecialchars($o['product_name']) ?></td>
                <td>₱<?= number_format($o['price'], 2) ?></td>
                <td><span class="status-badge status-<?= htmlspecialchars($o['status']) ?>"><?= htmlspecialchars($o['status']) ?></span></td>
                <td><?= date('M d, Y h:i A', strtotime($o['created_at'])) ?></td>
                <td><?= $o['expiry_date'] ? date('M d, Y h:i A', strtotime($o['expiry_date'])) : '-' ?></td>
                <?php if (in_array($status, ['pending','approved'])): ?>
                <td>
                    <div class="action-btns">
                        <?php if ($status === 'pending'): ?>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                                <input type="hidden" name="action" value="approve">
                                <input type="datetime-local" name="expiry_date" required>
                                <button type="submit" class="approve">Approve</button>
                            </form>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                                <input type="hidden" name="action" value="decline">
                                <button type="submit" class="decline">Decline</button>
                            </form>
                        <?php elseif ($status === 'approved'): ?>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                                <input type="hidden" name="action" value="sold">
                                <button type="submit" class="sold" onclick="return confirm('Mark this order as sold (successful payment/pickup)?')">Mark as Sold</button>
                            </form>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                                <input type="hidden" name="action" value="cancel">
                                <button type="submit" class="cancel" onclick="return confirm('Cancel this order and make the product available again?')">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
</div>
</body>
</html>

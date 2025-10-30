<?php
require 'config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$user_name = $_SESSION['user_name'];

// Fetch available products grouped by category
$stmt = $pdo->prepare("
    SELECT 
        c.name AS category_name,
        COUNT(p.id) AS available_count
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.available = 1
      AND p.id NOT IN (
          SELECT product_id FROM orders WHERE status IN ('approved', 'sold')
      )
    GROUP BY p.category_id
    ORDER BY c.name
");
$stmt->execute();
$inventory = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Inventory — Ukay Shop</title>
<style>
body { font-family: Arial, sans-serif; background:#f6f5f3; padding:20px; }
.container { max-width:800px; margin:auto; }
h2 { text-align:center; margin-bottom:20px; }
button.back { padding:10px 18px; margin-bottom:20px; border:none; border-radius:12px; background:#2196F3; color:white; font-weight:600; cursor:pointer; }
table { width:100%; border-collapse:collapse; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 12px rgba(0,0,0,0.08); }
th, td { padding:12px; text-align:left; border-bottom:1px solid #ddd; }
th { background:#d7c9af; color:#000; }
tr:last-child td { border-bottom:none; }
.available { font-weight:600; color:green; }
</style>
</head>
<body>
<div class="container">
    <h2><?= htmlspecialchars($user_name) ?>'s Inventory Summary</h2>
    
    <!-- Back to Dashboard Button -->
    <button class="back" onclick="location.href='dashboard.php'">← Back to Dashboard</button>
    
    <?php if (empty($inventory)): ?>
        <p style="text-align:center;">No available products in your inventory.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Available Products</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inventory as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['category_name']); ?></td>
                    <td class="available"><?= $row['available_count']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>

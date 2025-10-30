<?php
require 'config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle removing item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_id'])) {
    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$_POST['remove_id'], $user_id]);
    $success = "Item removed from your cart.";
}

// Handle placing order (only selected items)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    if (!empty($_POST['selected_items'])) {
        $selectedItems = $_POST['selected_items']; // array of product IDs

        $pdo->beginTransaction();
        try {
            $insertOrder = $pdo->prepare("INSERT INTO orders (user_id, product_id, status, payment_method) VALUES (?, ?, 'pending', 'cash')");
            $deleteCart = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");

            foreach ($selectedItems as $productId) {
                $insertOrder->execute([$user_id, $productId]);
                $deleteCart->execute([$user_id, $productId]);
            }

            $pdo->commit();
            $success = "Selected items have been ordered successfully! Waiting for admin approval.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Failed to place your order. Please try again.";
        }
    } else {
        $error = "Please select at least one item to order.";
    }
}

// Fetch user cart
$stmt = $pdo->prepare("SELECT c.id AS cart_id, p.id AS product_id, p.name, p.price, p.image, c.quantity 
                       FROM cart c 
                       JOIN products p ON c.product_id = p.id 
                       WHERE c.user_id = ?");
$stmt->execute([$user_id]);
$cart = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Your Cart — Ukay Shop</title>
<style>
body { font-family: Arial, sans-serif; padding: 20px; background: #f6f5f3; }
.container { max-width: 850px; margin: auto; background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
h2 { text-align: center; }
table { width: 100%; border-collapse: collapse; margin-top: 20px; }
th, td { padding: 12px; border-bottom: 1px solid #ddd; text-align: left; }
img { width: 60px; border-radius: 8px; }
button { background: #d7c9af; border: none; padding: 8px 12px; border-radius: 8px; cursor: pointer; }
button:hover { background: #c9bca3; }
.total { text-align: right; font-weight: bold; margin-top: 20px; }
a { text-decoration: none; display: inline-block; margin-top: 20px; color: #333; }
.success { color: green; text-align:center; margin-bottom:10px; }
.error { color: red; text-align:center; margin-bottom:10px; }
.place-order { display:block; margin:20px auto 0; background:#a49476; color:#fff; padding:10px 20px; border:none; border-radius:8px; cursor:pointer; transition:0.2s; }
.place-order:hover { background:#8a7c61; }
.place-order:disabled { background:#ccc; cursor:not-allowed; }
.selected-summary { text-align:right; margin-top:10px; font-weight:600; color:#333; }
</style>
<script>
function toggleSelectAll(source) {
    const checkboxes = document.getElementsByName('selected_items[]');
    for (let i = 0; i < checkboxes.length; i++) {
        checkboxes[i].checked = source.checked;
    }
    updateSelectedSummary();
}

function updateSelectedSummary() {
    const checkboxes = document.getElementsByName('selected_items[]');
    let total = 0;
    let count = 0;
    for (let i = 0; i < checkboxes.length; i++) {
        if (checkboxes[i].checked) {
            count++;
            total += parseFloat(checkboxes[i].dataset.price);
        }
    }

    const summary = document.getElementById('selectedSummary');
    const placeOrderBtn = document.getElementById('placeOrderBtn');

    if (count > 0) {
        summary.innerText = `Selected ${count} item${count>1?'s':''} — Total ₱${total.toFixed(2)}`;
        placeOrderBtn.disabled = false;
    } else {
        summary.innerText = 'No items selected.';
        placeOrderBtn.disabled = true;
    }
}
</script>
</head>
<body>
<div class="container">
    <h2>Your Cart</h2>

    <?php if ($success): ?><div class="success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <?php if (empty($cart)): ?>
        <p>Your cart is empty.</p>
    <?php else: ?>
    <form method="POST" onsubmit="return confirm('Place order for selected items?');">
        <table>
            <tr>
                <th><input type="checkbox" onclick="toggleSelectAll(this)"> Select All</th>
                <th>Image</th>
                <th>Product</th>
                <th>Price</th>
                <th>Qty</th>
                <th>Subtotal</th>
                <th></th>
            </tr>
            <?php foreach ($cart as $item): 
                $subtotal = $item['price'] * $item['quantity'];
                $total += $subtotal;
            ?>
            <tr>
                <td><input type="checkbox" name="selected_items[]" value="<?= $item['product_id'] ?>" data-price="<?= $subtotal ?>" onchange="updateSelectedSummary()"></td>
                <td><img src="<?= htmlspecialchars($item['image']) ?>"></td>
                <td><?= htmlspecialchars($item['name']) ?></td>
                <td>₱<?= number_format($item['price'], 2) ?></td>
                <td><?= $item['quantity'] ?></td>
                <td>₱<?= number_format($subtotal, 2) ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="remove_id" value="<?= $item['cart_id'] ?>">
                        <button type="submit">Remove</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>

        <div id="selectedSummary" class="selected-summary">No items selected.</div>

        <button type="submit" name="place_order" id="placeOrderBtn" class="place-order" disabled>
            Place Order (Cash on Pickup)
        </button>
    </form>
    <?php endif; ?>

    <a href="home.php">← Back to Shop</a>
</div>

<script>
// Initialize summary when page loads
updateSelectedSummary();
</script>
</body>
</html>

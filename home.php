<?php
require 'config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$role = $_SESSION['role'] ?? 'user';
$success = '';
$error = '';

// Handle Add to Cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = 1;

    $stmt = $pdo->prepare("SELECT id FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $error = "You already added this item to your cart.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $product_id, $quantity]);
        $success = "Product added to your cart!";
    }
}

// Fetch categories
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch all available products (not yet approved or sold)
$products = $pdo->query("
    SELECT 
        p.*, 
        c.name AS category_name,
        (SELECT COUNT(DISTINCT user_id) FROM cart WHERE product_id = p.id) AS cart_count
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.id NOT IN (
        SELECT product_id FROM orders WHERE status IN ('approved', 'sold')
    )
    ORDER BY p.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Home — Ukay Shop</title>
<style>
:root {
    --bg: #f6f5f3;
    --card: #ffffff;
    --text: #1d1d1d;
    --muted: #7a7a7a;
    --accent: #d7c9af;
    --radius: 18px;
}
.dark { --bg:#111213; --card:#18191a; --text:#e7e7e7; --muted:#a7a7a7; --accent:#c3b499; }
* { box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { margin:0; background:var(--bg); color:var(--text); padding:20px; transition:0.25s ease; display:flex; flex-direction:column; align-items:center; }
.container { max-width:1000px; width:100%; text-align:center; }
h2 { font-size:28px; margin-bottom:20px; }
.toggle-theme { position:fixed; top:18px; right:18px; cursor:pointer; font-size:18px; background:var(--accent); padding:10px 14px; border-radius:50%; }
.buttons, .category-filters { display:flex; flex-wrap:wrap; gap:10px; justify-content:center; margin-top:20px; }
button { padding:10px 18px; border:none; border-radius:12px; background:var(--accent); color:#000; font-weight:600; cursor:pointer; font-size:15px; transition:0.2s; }
button:hover { transform:scale(1.05); }
.logout { margin-top:30px; display:inline-block; text-decoration:none; color:var(--text); font-weight:500; }
.products-grid { margin-top:20px; display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:20px; width:100%; }
.product-card { background:var(--card); border-radius:var(--radius); box-shadow:0 4px 12px rgba(0,0,0,0.08); padding:15px; text-align:left; transition:0.25s; }
.product-card:hover { transform:translateY(-3px); }
.product-card img { width:100%; border-radius:10px; margin-bottom:10px; }
.product-card h4 { margin:0 0 5px; font-size:18px; }
.product-card p { margin:0 0 8px; color:var(--muted); font-size:14px; }
.price { font-weight:700; color:var(--text); }
.success{color:green;text-align:center;margin:10px 0;}
.error{color:red;text-align:center;margin:10px 0;}
.popularity-bar { background:#eee; border-radius:10px; height:6px; overflow:hidden; margin-top:4px; }
.popularity-fill { background:var(--accent); height:6px; }
.category-btn.active { background:#4caf50; color:white; }
</style>
</head>
<body>

<div class="toggle-theme" onclick="toggleTheme()">🌓</div>

<div class="container">
<h2>Welcome, <?= htmlspecialchars($user_name) ?>!</h2>

<div class="buttons">
    <button onclick="location.href='profile.php'">Profile</button>
    <button onclick="location.href='cart.php'">View Cart</button>
    <button onclick="location.href='orders.php'">Orders</button>
    <?php if ($role === 'admin'): ?>
        <button onclick="location.href='dashboard.php'">Shop Dashboard</button>
    <?php endif; ?>
</div>

<h3 style="margin-top:40px;">Filter by Category</h3>
<div class="category-filters">
    <button class="category-btn active" data-category="all">All</button>
    <?php foreach ($categories as $cat): ?>
        <button class="category-btn" data-category="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></button>
    <?php endforeach; ?>
</div>

<h2 style="margin-top:30px;">Available Products</h2>
<div class="products-grid" id="productsGrid">
    <?php foreach ($products as $p): ?>
    <div class="product-card" data-category="<?= $p['category_id'] ?>">
        <?php if ($p['image']): ?>
            <img src="<?= htmlspecialchars($p['image']) ?>" alt="Product">
        <?php endif; ?>
        <h4><?= htmlspecialchars($p['name']) ?></h4>
        <p>Category: <?= htmlspecialchars($p['category_name']) ?></p>
        <p class="price">₱<?= number_format($p['price'], 2) ?></p>

        <?php 
        $extras = json_decode($p['extra'], true) ?? [];
        if (!empty($extras)) {
            echo "<ul style='font-size:13px; padding-left:16px; margin-top:6px;'>";
            foreach ($extras as $k => $v) echo "<li>".htmlspecialchars("$k: $v")."</li>";
            echo "</ul>";
        }
        ?>

        <?php if ($p['cart_count'] > 0): ?>
        <p style="font-size:13px; color:var(--muted); margin-top:8px;">
            🛒 <?= $p['cart_count'] ?> user<?= $p['cart_count'] > 1 ? 's' : '' ?> added this to their cart
        </p>
        <div class="popularity-bar">
            <div class="popularity-fill" style="width:<?= min($p['cart_count'] * 10, 100) ?>%;"></div>
        </div>
        <?php endif; ?>

        <form method="POST" style="margin-top:10px;">
            <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
            <button type="submit">Add to Cart</button>
        </form>
    </div>
    <?php endforeach; ?>
</div>

<a href="logout.php" class="logout">Logout</a>
</div>

<script>
function toggleTheme() { document.body.classList.toggle('dark'); }

// Category filter
const categoryButtons = document.querySelectorAll('.category-btn');
const productsGrid = document.getElementById('productsGrid');
categoryButtons.forEach(btn => {
    btn.addEventListener('click', () => {
        categoryButtons.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const cat = btn.dataset.category;
        document.querySelectorAll('.product-card').forEach(card => {
            card.style.display = (cat === 'all' || card.dataset.category === cat) ? 'block' : 'none';
        });
    });
});
</script>
</body>
</html>

<?php
require 'config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Only admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

// Fetch categories
$stmt = $pdo->query("SELECT * FROM categories");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch existing products
$stmt = $pdo->query("SELECT p.*, c.name AS category_name 
                     FROM products p 
                     LEFT JOIN categories c ON p.category_id = c.id 
                     ORDER BY p.created_at ASC");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['delete_id'])) {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$_POST['delete_id']]);
        header("Location: dashboard.php");
        exit;
    }

    $id = $_POST['edit_id'] ?? null;
    $name = $_POST['product_name'] ?? '';
    $price = $_POST['product_price'] ?? '';
    $cat_id = $_POST['category_id'] ?? '';
    $extra = json_encode($_POST['extra'] ?? []);

    // Get existing image from DB if editing
    $existingImage = null;
    if ($id) {
        $stmt = $pdo->prepare("SELECT image FROM products WHERE id=?");
        $stmt->execute([$id]);
        $existingImage = $stmt->fetchColumn();
    }

    $imagePath = $existingImage; // default to existing
    if (!empty($_FILES['product_image']['name'])) {
        $uploadDir = 'uploads/products/';
        if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);
        $tmpName = $_FILES['product_image']['tmp_name'];
        $filename = uniqid() . '_' . basename($_FILES['product_image']['name']);
        move_uploaded_file($tmpName, $uploadDir . $filename);
        $imagePath = $uploadDir . $filename;
    }

    if ($name && $price && $cat_id) {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE products SET name=?, price=?, category_id=?, extra=?, image=? WHERE id=?");
            $stmt->execute([$name, $price, $cat_id, $extra, $imagePath, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (name, price, category_id, extra, image) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $price, $cat_id, $extra, $imagePath]);
        }
        header("Location: dashboard.php");
        exit;
    } else {
        $error = 'Please fill all required fields';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shop Dashboard — Ukay Shop</title>
<style>
:root {
    --bg:#f6f5f3; --card:#fff; --text:#1d1d1d; --muted:#7a7a7a; --accent:#d7c9af; --input-border:#dcdcdc; --radius:18px;
}
body.dark {
    --bg:#111213; --card:#18191a; --text:#e7e7e7; --muted:#a7a7a7; --accent:#c3b499; --input-border:#2b2b2b;
}
* { box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { margin:0; background:var(--bg); color:var(--text); padding:20px; transition:0.25s; display:flex; justify-content:center; }
.container { max-width:1000px; width:100%; display:grid; gap:20px; }
h2 { text-align:center; margin-bottom:20px; }
.success{color:green;text-align:center;margin-bottom:10px;}
.error{color:red;text-align:center;margin-bottom:10px;}
.products-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:15px; }
.product-card { display:flex; flex-direction:column; background:var(--card); padding:15px; border-radius:var(--radius); box-shadow:0 8px 24px rgba(0,0,0,0.08); }
.product-card img { width:100%; border-radius:8px; margin-bottom:10px; }
.product-card input, .product-card select { padding:10px; border:1px solid var(--input-border); border-radius:8px; margin-bottom:8px; background:none; color:var(--text); }
.card-buttons { display:flex; gap:10px; flex-wrap:wrap; }
button, .add-btn { padding:12px; border:none; border-radius:8px; background:var(--accent); color:#000; font-weight:600; cursor:pointer; margin-top:5px; width:100%; }
#modalOverlay { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; }
#modal { background:var(--card); padding:20px; border-radius:var(--radius); min-width:300px; max-width:400px; display:flex; flex-direction:column; gap:10px; }
button.cancel-btn { background:#ccc; color:#000; }
.link-button { display:block; text-align:center; text-decoration:none; margin-top:10px; color:var(--text); font-weight:500; }
.toggle-theme { position:fixed; top:20px; right:20px; cursor:pointer; font-size:18px; background:var(--accent); padding:10px 14px; border-radius:50%; z-index:999; box-shadow:0 4px 10px rgba(0,0,0,0.2); transition:0.3s; }
.toggle-theme:hover { transform:scale(1.1); }
@media(max-width:500px) { .products-grid { grid-template-columns:1fr; } }
</style>
</head>
<body>

<div class="container">
<h2>Shop Dashboard</h2>

<?php if($success) echo "<div class='success'>$success</div>"; ?>
<?php if($error) echo "<div class='error'>$error</div>"; ?>

<div style="display:flex; gap:10px; flex-wrap:wrap; justify-content:center; margin-bottom:10px;">
    <button class="add-btn" onclick="openModal()">＋ Add Product</button>

    <a href="admin_orders.php" class="add-btn" style="text-align:center; text-decoration:none; display:inline-block;">
        🧾 View Orders
    </a>

    <a href="sales_report.php" class="add-btn" style="text-align:center; text-decoration:none; display:inline-block; background:#4caf50; color:white;">
        💰 View Sales Report
    </a>

    <a href="location.php" class="add-btn" style="text-align:center; text-decoration:none; display:inline-block; background:#4caf50; color:white;">
         Location
    </a>
    <a href="inventory.php" class="add-btn" style="text-align:center; text-decoration:none; display:inline-block; background:#4caf50; color:white;">
         Inventory
    </a>
</div>
<div class="products-grid">
<!-- Live Selling Share Link -->
<div class="share-section" style="background:var(--card);padding:15px;border-radius:var(--radius);box-shadow:0 4px 12px rgba(0,0,0,0.08);margin-bottom:15px;">
    <h3 style="margin-top:0;">📺 Live Selling Link</h3>

    <?php
    // Handle Share Link submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['live_link'])) {
        $live_link = trim($_POST['live_link']);
        if ($live_link !== '') {
            // Replace existing link instead of inserting a new one
            $stmt = $pdo->query("SELECT id FROM live_links LIMIT 1");
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $stmt = $pdo->prepare("UPDATE live_links SET url=?, created_at=NOW() WHERE id=?");
                $stmt->execute([$live_link, $existing['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO live_links (url, created_at) VALUES (?, NOW())");
                $stmt->execute([$live_link]);
            }

            echo "<div style='color:green;text-align:center;margin-bottom:10px;'>✅ Live link updated successfully!</div>";
        } else {
            echo "<div style='color:red;text-align:center;margin-bottom:10px;'>⚠️ Please enter a valid link.</div>";
        }
    }

    // Handle link deletion
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_link'])) {
        $pdo->query("DELETE FROM live_links");
        echo "<div style='color:red;text-align:center;margin-bottom:10px;'>🗑️ Live link removed successfully.</div>";
    }

    // Get the most recent live link
    $stmt = $pdo->query("SELECT url, created_at FROM live_links ORDER BY id DESC LIMIT 1");
    $live = $stmt->fetch(PDO::FETCH_ASSOC);
    ?>

    <form method="POST">
        <input type="url" name="live_link" placeholder="Paste your live selling link here..." 
               style="width:100%;padding:10px;border:1px solid var(--input-border);border-radius:8px;margin-bottom:10px;"
               required>
        <button type="submit" class="add-btn" style="width:100%;">Share / Update Link</button>
    </form>

    <?php if ($live): ?>
        <p style="margin-top:12px;text-align:center;">
            <strong>Current Live Link:</strong><br>
            <a href="<?= htmlspecialchars($live['url']) ?>" target="_blank" style="color:#4caf50;">
                <?= htmlspecialchars($live['url']) ?>
            </a><br>
            <small>Shared <?= date('M d, Y h:i A', strtotime($live['created_at'])) ?></small>
        </p>

        <form method="POST" style="text-align:center;margin-top:10px;">
            <button type="submit" name="delete_link" 
                    style="background:#f44336;color:white;padding:10px 15px;border:none;border-radius:8px;cursor:pointer;">
                🗑️ Remove Link
            </button>
        </form>
    <?php endif; ?>
</div>


<div class="products-grid">
<?php foreach($products as $p): ?>
<div class="product-card" data-id="<?php echo $p['id']; ?>">
    <?php if($p['image']): ?><img src="<?php echo htmlspecialchars($p['image']); ?>" alt="Product"><?php endif; ?>
    <input type="text" value="<?php echo htmlspecialchars($p['name']); ?>" readonly>
    <input type="number" value="<?php echo htmlspecialchars($p['price']); ?>" readonly>
    <input type="text" value="<?php echo htmlspecialchars($p['category_name']); ?>" readonly>
    <?php 
        $extras = json_decode($p['extra'], true) ?? [];
        foreach($extras as $k=>$v){
            echo "<input type='text' value='".htmlspecialchars("$k: $v")."' readonly>";
        }
    ?>
    <div class="card-buttons">
        <button type="button" onclick="editProduct(<?php echo $p['id']; ?>)">Edit</button>
        <form method="POST" style="flex:1;">
            <input type="hidden" name="delete_id" value="<?php echo $p['id']; ?>">
            <button type="submit" onclick="return confirm('Delete this product?')">Delete</button>
        </form>
    </div>
</div>
<?php endforeach; ?>
</div>

<!-- Modal -->
<div id="modalOverlay">
    <form method="POST" enctype="multipart/form-data" id="modal" class="card">
        <input type="text" name="product_name" placeholder="Product Name" required>
        <input type="number" name="product_price" placeholder="Price" required>
        <input type="file" name="product_image" accept="image/*">
        <select name="category_id" id="categorySelect" onchange="updateExtraFields(this)" required>
            <option value="">Select Category</option>
            <?php foreach($categories as $cat): ?>
            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <div class="extra-fields"></div>
        <input type="hidden" name="edit_id" value="">
        <div style="display:flex; gap:10px;">
            <button type="submit" class="add-btn" style="flex:1;">Save</button>
            <button type="button" class="cancel-btn" onclick="closeModal()" style="flex:1;">Cancel</button>
        </div>
    </form>
</div>

<a href="home.php" class="link-button">Back to Home</a>
</div>

<div class="toggle-theme" onclick="toggleTheme()">🌓</div>

<script>
const categoryFields = {
    "1": ["size","color","material"],
    "2": ["waist","length","color","material"],
    "3": ["waist","length","color","material"],
    "4": ["type","material","color"],
    "5": ["brand","model","material","color"]
};

function updateExtraFields(select){
    const container = document.querySelector('.extra-fields');
    container.innerHTML='';
    const fields = categoryFields[select.value] || [];
    fields.forEach(f=>{
        const input = document.createElement('input');
        input.name = `extra[${f}]`;
        input.placeholder = f;
        input.required = true;
        container.appendChild(input);
    });
}

function openModal(){
    document.getElementById('modalOverlay').style.display='flex';
    document.querySelector('#modal input[name="edit_id"]').value = '';
    document.getElementById('modal').reset();
    document.querySelector('.extra-fields').innerHTML='';
}

function closeModal(){
    document.getElementById('modalOverlay').style.display='none';
}

function editProduct(id){
    const card = document.querySelector(`.product-card[data-id='${id}']`);
    const modal = document.getElementById('modal');
    openModal();

    const inputs = card.querySelectorAll('input[readonly]');
    modal.querySelector('input[name="product_name"]').value = inputs[0].value;
    modal.querySelector('input[name="product_price"]').value = inputs[1].value;

    const catText = inputs[2].value;
    const select = modal.querySelector('select[name="category_id"]');
    [...select.options].forEach(o => o.selected = (o.text === catText));

    const extraContainer = modal.querySelector('.extra-fields');
    extraContainer.innerHTML = '';
    Array.from(inputs).slice(3).forEach(input => {
        const [k,v] = input.value.split(': ');
        const newInput = document.createElement('input');
        newInput.name = `extra[${k}]`;
        newInput.placeholder = k;
        newInput.value = v;
        newInput.required = true;
        extraContainer.appendChild(newInput);
    });

    modal.querySelector('input[name="edit_id"]').value = id;
}

// Dark/light mode
if(localStorage.getItem('theme') === 'dark'){
    document.body.classList.add('dark');
}

function toggleTheme(){
    document.body.classList.toggle('dark');
    localStorage.setItem('theme', document.body.classList.contains('dark') ? 'dark' : 'light');
}
function shareLink(e){
    e.preventDefault();
    const link = document.getElementById('liveLink').value.trim();
    if(!link){
        alert("Please paste a valid link!");
        return;
    }

    // Here you can later expand it (save to DB, send notifications, etc.)
    document.getElementById('shareStatus').textContent = "✅ Link shared successfully: " + link;

    // Optionally copy to clipboard for convenience
    navigator.clipboard.writeText(link).then(()=>{
        document.getElementById('shareStatus').textContent += " (copied to clipboard)";
    });
    
    document.getElementById('liveLink').value = '';
}

</script>
</body>
</html>

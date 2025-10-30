<?php
// new_password.php
require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// User must have verified the reset code
if (!isset($_SESSION['reset_email']) || !isset($_SESSION['allow_password_reset'])) {
    header("Location: forgot_password.php");
    exit;
}

$email = $_SESSION['reset_email'];
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPass = trim($_POST['new_password']);
    $confirmPass = trim($_POST['confirm_password']);

    // Password Validation
    if (strlen($newPass) < 7) {
        $error = "Password must be at least 7 characters long.";
    } elseif (!preg_match('/[A-Z]/', $newPass)) {
        $error = "Password must contain at least one uppercase letter.";
    } elseif (!preg_match('/[0-9]/', $newPass)) {
        $error = "Password must contain at least one number.";
    } elseif ($newPass !== $confirmPass) {
        $error = "Passwords do not match!";
    } else {
        $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_code = NULL, reset_code_time = NULL WHERE email = ?");
        $stmt->execute([$newPass, $email]);

        unset($_SESSION['reset_email']);
        unset($_SESSION['allow_password_reset']);

        header("Location: login.php?reset=success");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Create New Password — Ukay Shop</title>
<style>
:root {
    --bg: #f6f5f3;
    --card: #ffffff;
    --text: #1d1d1d;
    --muted: #7a7a7a;
    --accent: #d7c9af;
    --input-border: #dcdcdc;
    --radius: 18px;
}
.dark {
    --bg: #111213;
    --card: #18191a;
    --text: #e7e7e7;
    --muted: #a7a7a7;
    --accent: #c3b499;
    --input-border: #2b2b2b;
}
* { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
body {
    margin:0;
    background: var(--bg);
    color: var(--text);
    display:flex;
    justify-content:center;
    align-items:center;
    min-height:100vh;
    padding:20px;
    transition:0.25s ease;
}
.container {
    display:grid;
    grid-template-columns:1fr 460px;
    gap:40px;
    max-width:1100px;
    width:100%;
}
.brand {
    display:flex;
    flex-direction:column;
    justify-content:center;
    padding-left:20px;
}
.brand h1 {
    margin:0;
    font-size:40px;
    font-weight:600;
}
.tagline {
    margin-top:8px;
    font-size:15px;
    color:var(--muted);
}
.card {
    background: var(--card);
    padding: 32px;
    border-radius: var(--radius);
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    position: relative;
}
.toggle-theme {
    position: absolute;
    top: 18px;
    right: 18px;
    cursor: pointer;
    font-size: 14px;
    color: var(--muted);
}
h2 {
    margin: 0 0 8px 0;
    font-size: 22px;
}
.subtext {
    font-size: 14px;
    color: var(--muted);
    margin-bottom: 18px;
}
.error {
    color: #d9534f;
    background: rgba(217,83,79,0.06);
    padding: 10px 12px;
    border-radius: 8px;
    margin-bottom: 14px;
}
label {
    display:block;
    margin-bottom: 6px;
    font-size: 14px;
    color: var(--muted);
}
.field {
    position: relative;
    margin-bottom: 18px;
}
input[type="password"] {
    width: 100%;
    padding: 12px 44px 12px 12px;
    border-radius: 10px;
    border: 1px solid var(--input-border);
    font-size: 14px;
    background: transparent;
    color: var(--text);
}
.eye-toggle {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    font-size: 14px;
    color: var(--muted);
    user-select: none;
}
button {
    display:block;
    width:100%;
    padding: 14px;
    border-radius: 10px;
    border: none;
    background: var(--accent);
    color: #000;
    font-weight: 600;
    cursor: pointer;
    margin-top: 6px;
}
.back-link {
    display:block;
    margin-top:16px;
    text-align:center;
    color:var(--muted);
    font-size:13px;
}
.back-link a { color:var(--text); text-decoration:none; font-weight:500; }
@media (max-width: 900px) {
    .container { grid-template-columns:1fr; text-align:center; padding:12px; }
    .brand { padding:0; }
    .card { padding:24px; }
}
</style>
</head>
<body>
<div class="container">
    <div class="brand">
        <h1>Ukay Shop</h1>
        <div class="tagline">Wear More • Spend Less</div>
    </div>

    <div class="card">
        <div class="toggle-theme" onclick="toggleTheme()">🌓</div>

        <h2>Create New Password</h2>
        <div class="subtext">Choose a strong password to secure your account</div>

        <?php if (!empty($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <div class="field">
                <label for="new_password">New Password</label>
                <input id="new_password" type="password" name="new_password" required placeholder="At least 7 chars, 1 uppercase, 1 number">
                <div class="eye-toggle" onclick="toggleField('new_password')" title="Show/hide password">
                    <!-- Minimalist SVG Eye Icon -->
                    👁
                </div>
            </div>

            <div class="field">
                <label for="confirm_password">Confirm Password</label>
                <input id="confirm_password" type="password" name="confirm_password" required placeholder="Retype your password">
                <div class="eye-toggle" onclick="toggleField('confirm_password')" title="Show/hide password">
                    👁
                </div>
            </div>

            <button type="submit">Save Password</button>

            <div class="back-link">
                <a href="login.php">Back to Login</a>
            </div>
        </form>
    </div>
</div>

<script>
function toggleTheme(){
    document.body.classList.toggle('dark');
}
function toggleField(id){
    const el=document.getElementById(id);
    if(el) el.type = el.type==='password'?'text':'password';
}
</script>
</body>
</html>

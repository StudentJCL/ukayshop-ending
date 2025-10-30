<?php
// register.php
require_once 'config.php';
require_once 'send_email.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';

// STEP 1: Send Code
if (isset($_POST['send_code'])) {
    $email = trim($_POST['email']);

    // ✅ Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);

    if ($stmt->rowCount() > 0) {
        $error = "Email already exists, please use another email.";
    } else {
        // generate and store code temporarily in session
        $code = rand(100000, 999999);
        $_SESSION['pending_email'] = $email;
        $_SESSION['pending_code'] = $code;

        sendVerificationEmail($email, $code);
        $_SESSION['code_sent'] = true;
    }
}

// STEP 2: After user enters code + name & password, create account
if (isset($_POST['register'])) {
    $name  = trim($_POST['name']);
    $email = $_SESSION['pending_email'] ?? '';
    $pass  = $_POST['password'];
    $input_code = trim($_POST['verification_code']);

    // ✅ Password checks
    if (strlen($pass) < 7) {
        $error = "Password must be at least 7 characters long.";
    } elseif (!preg_match('/[A-Z]/', $pass)) {
        $error = "Password must contain at least one uppercase letter.";
    } elseif (!preg_match('/[0-9]/', $pass)) {
        $error = "Password must contain at least one number.";
    } elseif ($email && $input_code == ($_SESSION['pending_code'] ?? '')) {

        // insert into DB
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, is_verified) VALUES (?, ?, ?, 1)");
        $stmt->execute([$name, $email, $pass]);

        // clear after success
        unset($_SESSION['pending_email'], $_SESSION['pending_code'], $_SESSION['code_sent']);
        header('Location: login.php');
        exit;
    } else {
        $error = 'Invalid or expired verification code';
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register</title>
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
            margin: 0;
            background: var(--bg);
            color: var(--text);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            padding: 20px;
            transition: 0.25s ease;
        }

        .container {
            display: grid;
            grid-template-columns: 1fr 420px;
            gap: 40px;
            max-width: 1000px;
            width: 100%;
        }

        .brand {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding-left: 20px;
        }
        .brand h1 {
            margin: 0;
            font-size: 38px;
            font-weight: 600;
        }
        .tagline {
            margin-top: 8px;
            font-size: 15px;
            color: var(--muted);
        }

        .card {
            background: var(--card);
            padding: 28px;
            border-radius: var(--radius);
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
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
            margin-top: 0;
            font-size: 22px;
            margin-bottom: 15px;
        }

        label {
            font-size: 14px;
            color: var(--muted);
            margin-bottom: 6px;
            display:block;
        }

        input[type="email"],
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--input-border);
            border-radius: 8px;
            font-size: 14px;
            background: none;
            color: var(--text);
            margin-bottom: 15px;
        }

        button, .link-button {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            background: var(--accent);
            color: #000;
            font-weight: 600;
            cursor: pointer;
        }
        .link-button {
            display: inline-block;
            text-align:center;
            text-decoration: none;
            margin-top: 10px;
        }
        .register-text {
            text-align:center;
            font-size:14px;
            color:var(--muted);
        }
        .register-text a {
            color:var(--text);
            text-decoration:none;
            font-weight:500;
        }
        .error {
            color: red;
            margin-bottom: 12px;
        }

        @media (max-width:850px) {
            .container {
                grid-template-columns: 1fr;
                text-align:center;
            }
            .brand { padding:0; }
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

        <h2>Create an Account</h2>

        <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>

        <?php if (!isset($_SESSION['code_sent'])): ?>
            <form method="POST">
    <label>Email</label>
    <input type="email" name="email" required placeholder="you@example.com">
    <button type="submit" name="send_code">Send Code</button>
    <p class="register-text">Already have an account? <a href="login.php">Login here</a></p>
</form>
        <?php else: ?>
            <form method="POST">
    <label>Verification Code</label>
    <input type="text" name="verification_code" required placeholder="6-digit code">

    <label>Name</label>
    <input type="text" name="name" required placeholder="Your name">

    <label>Password</label>
    <input type="password" name="password" required placeholder="Create a password">

    <button type="submit" name="register">Register</button>
    <p class="register-text">Already have an account? <a href="login.php">Login here</a></p>
</form>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleTheme() {
    document.body.classList.toggle('dark');
}
</script>
</body>
</html>

<?php
// forgot_password.php
require_once 'config.php';
require_once 'send_email.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    // Check if email exists and is verified
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_verified = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Generate 6-digit reset code
        $reset_code = rand(100000, 999999);

        // Store reset code in database
        $stmt = $pdo->prepare("UPDATE users SET reset_code = ? WHERE email = ?");
        $stmt->execute([$reset_code, $email]);

        // Send email
        if (sendVerificationEmail($email, $reset_code)) {
            $_SESSION['reset_email'] = $email;
            header('Location: reset_verify.php');
            exit;
        } else {
            $error = "Failed to send reset code. Please try again.";
        }

    } else {
        $error = "No verified account found with that email.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password</title>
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
            margin-top: 5px;
            font-size: 22px;
            margin-bottom: 5px;
        }

        .subtext {
            font-size: 14px;
            color: var(--muted);
            margin-bottom: 20px;
        }

        label {
            font-size: 14px;
            color: var(--muted);
            margin-bottom: 6px;
            display:block;
        }

        input[type="email"] {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--input-border);
            border-radius: 8px;
            font-size: 14px;
            background: none;
            color: var(--text);
            margin-bottom: 15px;
        }

        button {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            background: var(--accent);
            color: #000;
            font-weight: 600;
            cursor: pointer;
        }

        .register-text {
            text-align:center;
            font-size:14px;
            color:var(--muted);
            margin-top:14px;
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

        <h2>Forgot Password</h2>
        <div class="subtext">Enter your email to reset your password</div>

        <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>

        <form method="POST">
            <label>Email Address</label>
            <input type="email" name="email" required placeholder="you@example.com">

            <button type="submit">Send Reset Code</button>

            <p class="register-text">
                Remembered your password? <a href="login.php">Login here</a>
            </p>
        </form>
    </div>
</div>

<script>
function toggleTheme() {
    document.body.classList.toggle('dark');
}
</script>
</body>
</html>

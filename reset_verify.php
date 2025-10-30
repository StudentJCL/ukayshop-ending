<?php
// reset_verify.php
require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// if no pending reset email, user must restart
if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit;
}

$email = $_SESSION['reset_email'];
$error = "";

// If user submitted code
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input_code = trim($_POST['verification_code']);

    // Check if code matches user
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND reset_code = ?");
    $stmt->execute([$email, $input_code]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $_SESSION['allow_password_reset'] = true;
        header("Location: new_password.php");
        exit;
    } else {
        $error = "Invalid or expired code.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Enter Verification Code</title>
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

        input[type="text"] {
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

        <h2>Enter Verification Code</h2>
        <div class="subtext">Please enter the reset code to continue</div>

        <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>

        <form method="POST">
            <label>Verification Code</label>
            <input type="text" name="verification_code" required placeholder="6-digit code">

            <button type="submit">Verify</button>

            <p class="register-text">
                Entered the wrong email? <a href="forgot_password.php">Go back</a>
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

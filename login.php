<?php
// login.php
require_once 'config.php';
require_once 'vendor/autoload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$client = new Google_Client();
$client->setClientId($googleClientID);
$client->setClientSecret($googleClientSecret);
$client->setRedirectUri($googleRedirectURI);
$client->addScope('email');
$client->addScope('profile');

$login_url = $client->createAuthUrl();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_verified = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && $password === $user['password']) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['role'] = $user['role'];
        header('Location: home.php');
        exit;
    } else {
        $error = 'Invalid credentials or email not verified';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login — Ukay Shop</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
            padding: 32px;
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
            margin-bottom: 25px;
            font-size: 22px;
        }
        label {
            font-size: 14px;
            color: var(--muted);
            margin-bottom: 6px;
            display:block;
        }
        .field-row {
            position: relative;
        }
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 14px 42px 14px 14px;
            border: 1px solid var(--input-border);
            border-radius: 10px;
            font-size: 14px;
            background: none;
            color: var(--text);
            margin-bottom: 20px;
        }
        .show-pass {
            position:absolute;
            top:50%;
            right:12px;
            transform:translateY(-50%);
            cursor:pointer;
            font-size:13px;
            color:var(--muted);
            user-select:none;
        }
        .forgot {
            display:block;
            text-align:right;
            font-size: 13px;
            color: var(--muted);
            margin-top: -10px;
            margin-bottom: 22px;
            text-decoration:none;
        }
        button {
            width:100%;
            padding:14px;
            border:none;
            border-radius:10px;
            background: var(--accent);
            color:#000;
            font-weight:600;
            cursor:pointer;
            margin-bottom: 25px;
        }
        .google-btn {
            width:100%;
            border:1px solid #dcdcdc;
            background:#ffffff;
            padding:12px;
            border-radius:10px;
            display:flex;
            justify-content:center;
            align-items:center;
            gap:8px;
            cursor:pointer;
            text-decoration:none;
            color:#000;
            font-weight:500;
            margin-bottom:25px;
        }
        .google-btn img {
            width:20px;
            height:20px;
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
            margin-bottom: 15px;
        }
        @media(max-width:850px){
            .container { grid-template-columns:1fr; text-align:center; }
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

        <h2>Welcome Back</h2>

        <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>

        <form method="POST">
            <label>Email</label>
            <div class="field-row">
                <input type="email" name="email" required placeholder="you@example.com">
            </div>

            <label>Password</label>
            <div class="field-row">
                <input type="password" id="password" name="password" required placeholder="Your password">
                <div class="show-pass" onclick="togglePassword()">👁</div>
            </div>

            <a href="forgot_password.php" class="forgot">Forgot Password?</a>

            <button type="submit">Login</button>
        </form>

        <a href="<?php echo $login_url; ?>" class="google-btn">
            <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg">
            Sign in with Google
        </a>

        <div class="register-text">
            Don't have an account? <a href="register.php">Register here</a>
        </div>
    </div>
</div>

<script>
function toggleTheme() {
    document.body.classList.toggle('dark');
}
function togglePassword() {
    const input = document.getElementById('password');
    input.type = input.type === 'password' ? 'text' : 'password';
}
</script>

</body>
</html>

<?php
require 'db.php';
$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['register'])) {
        $first = trim($_POST['first_name']);
        $last = trim($_POST['last_name']);
        $mobile = trim($_POST['mobile']);
        $email = trim($_POST['email']);
        $pass = $_POST['password'];
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = "Email already registered.";
        } else {
            $hashed = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, mobile, email, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $first, $last, $mobile, $email, $hashed);
            if ($stmt->execute()) {
                $_SESSION['user_id'] = $conn->insert_id;
                $_SESSION['user_name'] = $first . ' ' . $last;
                header("Location: index.php"); exit;
            } else $error = "Registration failed.";
        }
    }
    if (isset($_POST['login'])) {
        $email = trim($_POST['email']);
        $pass = $_POST['password'];
        $stmt = $conn->prepare("SELECT id, first_name, last_name, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if ($user && password_verify($pass, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            header("Location: index.php"); exit;
        } else $error = "Invalid credentials.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login / Register - AURELUX</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        body { min-height: 100vh; display: flex; flex-direction: column; }
        header { background: white; }
        .auth-wrapper { flex: 1; }
    </style>
</head>
<body>
<header><div class="top-bar"><div class="logo"><a href="index.php">AURELUX</a></div><div class="user-actions"><a href="index.php">Back to Shop</a></div></div></header>
<div class="auth-wrapper">
    <div class="auth-box">
        <div class="auth-tabs">
            <button class="tab-btn active" onclick="switchTab('login')">Login</button>
            <button class="tab-btn" onclick="switchTab('register')">Register</button>
        </div>
        <?php if($error): ?><div style="background:#ffe0e0; padding:12px; border-radius:60px; margin-bottom:20px; color:#b05e3a; text-align:center;"><?php echo $error; ?></div><?php endif; ?>
        <form id="login" class="auth-form active" method="POST">
            <h2>Welcome Back</h2>
            <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
            <div class="form-group"><label>Password</label><input type="password" name="password" required><div style="text-align:right; margin-top:5px;"><a href="forgot_password.php" style="color:var(--gold);">Forgot password?</a></div></div>
            <button type="submit" name="login" class="btn-save">Login</button>
            <p class="switch-text">New here? <a href="#" onclick="switchTab('register')">Create account</a></p>
        </form>
        <form id="register" class="auth-form" method="POST">
            <h2>Create Account</h2>
            <div style="display:flex; gap:12px;"><div class="form-group" style="flex:1"><label>First name</label><input type="text" name="first_name" required></div><div class="form-group" style="flex:1"><label>Last name</label><input type="text" name="last_name" required></div></div>
            <div class="form-group"><label>Mobile</label><input type="tel" name="mobile" required></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
            <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
            <button type="submit" name="register" class="btn-save">Register</button>
            <p class="switch-text">Existing user? <a href="#" onclick="switchTab('login')">Log in</a></p>
        </form>
    </div>
</div>
<script>
function switchTab(tab) {
    document.getElementById('login').classList.remove('active');
    document.getElementById('register').classList.remove('active');
    document.getElementById(tab).classList.add('active');
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    if(tab === 'login') document.querySelector('.tab-btn:first-child').classList.add('active');
    else document.querySelector('.tab-btn:last-child').classList.add('active');
}
</script>
</body>
</html>
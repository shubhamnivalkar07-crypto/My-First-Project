<?php
require 'db.php';
$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $token = bin2hex(random_bytes(32));
        $expiry = date("Y-m-d H:i:s", strtotime('+1 hour'));
        $update = $conn->prepare("UPDATE users SET reset_token = ?, reset_expiry = ? WHERE email = ?");
        $update->bind_param("sss", $token, $expiry, $email);
        $update->execute();
        $msg = "<div class='success-msg'>If the email exists, a reset link has been sent.</div>";
    } else {
        $msg = "<div class='success-msg'>If the email exists, a reset link has been sent.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Forgot Password - AURELUX</title><link rel="stylesheet" href="style.css"></head>
<body><div class="auth-wrapper"><div class="auth-box"><h2>Reset Password</h2><p>Enter your email to receive a reset link.</p><?php echo $msg; ?><form method="POST"><div class="form-group"><input type="email" name="email" placeholder="Your email" required></div><button type="submit" class="btn-save" style="background:#c9a03d;">Send Reset Link</button></form><p style="text-align:center; margin-top:15px;"><a href="register.php">Back to Login</a></p></div></div></body>
</html>
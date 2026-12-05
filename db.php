<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Try different connection settings based on your environment
$host = "localhost";  // Try "127.0.0.1" instead of "localhost"
$user = "root";
$pass = "";           // Leave empty for XAMPP/default, or use your password
$db   = "cloth_db";   // Make sure this database exists

// Alternative: If using port different than 3306
// $host = "127.0.0.1:3307";  // For some Android setups

$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Rest of your functions...
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: register.php");
        exit;
    }
}

function get_cart_count($conn) {
    if (isset($_SESSION['user_id'])) {
        $user_id = (int)$_SESSION['user_id'];
        $res = $conn->query("SELECT SUM(quantity) as total FROM cart WHERE user_id = $user_id");
        $row = $res->fetch_assoc();
        return $row['total'] ?? 0;
    }
    return 0;
}

function get_wishlist_count($conn) {
    if (isset($_SESSION['user_id'])) {
        $user_id = (int)$_SESSION['user_id'];
        $res = @$conn->query("SELECT COUNT(id) as total FROM wishlist WHERE user_id = $user_id");
        if ($res) {
            $row = $res->fetch_assoc();
            return $row['total'] ?? 0;
        }
    }
    return 0;
}
?>
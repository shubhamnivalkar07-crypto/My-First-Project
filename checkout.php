<?php
require 'db.php';
require_login();
$user_id = $_SESSION['user_id'];
$order_placed = false;
$display_order_id = "";
$display_txn_id = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $payment_method = $_POST['payment_method'];
    $display_order_id = "ORD-" . strtoupper(bin2hex(random_bytes(3)));
    $display_txn_id = ($payment_method === "COD") ? "N/A" : "TXN-" . strtoupper(bin2hex(random_bytes(4)));
    $cartQuery = "SELECT c.quantity, p.id as product_id, p.title, p.price, p.image FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?";
    $stmt = $conn->prepare($cartQuery);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $cartItems = $stmt->get_result();
    if ($cartItems->num_rows > 0) {
        $conn->begin_transaction();
        try {
            $insertOrder = $conn->prepare("INSERT INTO orders (user_id, order_id_ref, product_title, product_image, price, payment_method, transaction_id, status, delivery_date) VALUES (?, ?, ?, ?, ?, ?, ?, 'Processing', ?)");
            $updateStock = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
            $delivery_date = date('d M Y', strtotime('+4 days'));
            while ($item = $cartItems->fetch_assoc()) {
                $line_price = $item['price'] * $item['quantity'];
                $insertOrder->bind_param("isssssss", $user_id, $display_order_id, $item['title'], $item['image'], $line_price, $payment_method, $display_txn_id, $delivery_date);
                $insertOrder->execute();
                $updateStock->bind_param("ii", $item['quantity'], $item['product_id']);
                $updateStock->execute();
            }
            $conn->query("DELETE FROM cart WHERE user_id = $user_id");
            $conn->commit();
            $order_placed = true;
        } catch (Exception $e) { $conn->rollback(); die("Order Error: " . $e->getMessage()); }
    }
}
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
$cartData = $conn->query("SELECT c.quantity, p.title, p.price, p.image FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = $user_id");
$items = $cartData->fetch_all(MYSQLI_ASSOC);
$total_amount = 0;
if (empty($items) && !$order_placed) { header("Location: cart.php"); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout - AURELUX</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>.checkout-container{max-width:1100px;margin:20px auto;display:flex;gap:20px;padding:0 15px;}.card{background:#fff;border-radius:28px;border:1px solid #f0e6d6;margin-bottom:15px;}.card-header{background:#c9a03d;color:#fff;padding:12px 20px;border-radius:28px 28px 0 0;}.pay-option{border:1px solid #e0e0e0;margin-bottom:10px;border-radius:20px;}.pay-option label{display:flex;align-items:center;gap:15px;padding:15px;cursor:pointer;}.conf-container{text-align:center;padding:60px 20px;background:#fff;border-radius:28px;}</style>
</head>
<body style="background:#fef9e8;">
<header><div class="top-bar"><div class="logo"><a href="index.php">AURELUX</a></div></div></header>
<div class="checkout-container">
    <?php if($order_placed): ?>
    <div class="conf-container"><i class="fas fa-check-circle" style="font-size:80px; color:#26a541;"></i><h1>Order Placed Successfully!</h1><p>Your order #<?php echo $display_order_id; ?> is confirmed.</p><a href="orders.php" class="btn-save">Track Order</a> <a href="index.php" style="margin-left:20px;">Continue Shopping</a></div>
    <?php else: ?>
    <div class="checkout-main"><div class="card"><div class="card-header">1. Delivery Address</div><div class="card-body"><p><strong><?php echo $user['first_name']." ".$user['last_name']; ?></strong><br><?php echo htmlspecialchars($user['address']); ?><br>Phone: <?php echo $user['mobile']; ?></p></div></div><div class="card"><div class="card-header">2. Payment Options</div><div class="card-body"><form method="POST"><div class="pay-option"><label><input type="radio" name="payment_method" value="UPI" required> <i class="fas fa-mobile-alt"></i> UPI</label></div><div class="pay-option"><label><input type="radio" name="payment_method" value="Wallets"> <i class="fas fa-wallet"></i> Wallets</label></div><div class="pay-option"><label><input type="radio" name="payment_method" value="Card"> <i class="fas fa-credit-card"></i> Card</label></div><div class="pay-option"><label><input type="radio" name="payment_method" value="NetBanking"> <i class="fas fa-university"></i> Net Banking</label></div><div class="pay-option"><label><input type="radio" name="payment_method" value="COD"> <i class="fas fa-hand-holding-usd"></i> Cash on Delivery</label></div><button type="submit" name="place_order" class="btn-save" style="background:#c9a03d;">CONFIRM ORDER</button></form></div></div></div>
    <div class="checkout-side"><div class="card"><div style="padding:15px; border-bottom:1px solid #f0e6d6; font-weight:bold;">PRICE DETAILS</div><div class="card-body"><?php foreach($items as $item): $total_amount += ($item['price'] * $item['quantity']); ?><div style="display:flex; justify-content:space-between; font-size:14px; margin-bottom:10px;"><span><?php echo substr($item['title'],0,20); ?> (x<?php echo $item['quantity']; ?>)</span><span>₹<?php echo number_format($item['price']*$item['quantity'],2); ?></span></div><?php endforeach; ?><hr><div style="display:flex; justify-content:space-between; font-size:18px; font-weight:bold;"><span>Total Payable</span><span>₹<?php echo number_format($total_amount,2); ?></span></div></div></div></div>
    <?php endif; ?>
</div>
</body>
</html>
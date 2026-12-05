<?php
require 'db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    if (!isset($_SESSION['user_id'])) { echo json_encode(['status' => 'not_logged_in']); exit; }
    $user_id = (int)$_SESSION['user_id'];
    $product_id = (int)$_POST['product_id'];
    $check = $conn->prepare("SELECT id FROM cart WHERE user_id = ? AND product_id = ?");
    $check->bind_param("ii", $user_id, $product_id);
    $check->execute();
    $res = $check->get_result();
    if ($res->num_rows > 0) {
        $stmt = $conn->prepare("UPDATE cart SET quantity = quantity + 1 WHERE user_id = ? AND product_id = ?");
    } else {
        $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)");
    }
    $stmt->bind_param("ii", $user_id, $product_id);
    echo ($stmt->execute()) ? json_encode(['status' => 'success']) : json_encode(['status' => 'error']);
    exit;
}
require_login();
$user_id = $_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $product_id = (int)$_POST['product_id'];
    if ($_POST['action'] === 'update') {
        $change = ($_POST['type'] === 'plus') ? 1 : -1;
        $stmt = $conn->prepare("UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ? AND (quantity > 1 OR ? = 1)");
        $stmt->bind_param("iiii", $change, $user_id, $product_id, $change);
        $stmt->execute();
    } elseif ($_POST['action'] === 'delete') {
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
    }
    header("Location: cart.php");
    exit;
}
$query = "SELECT c.quantity, p.id, p.title, p.price, p.image FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cartItems = $stmt->get_result();
$total_amount = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Cart - AURELUX</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
<header><div class="top-bar"><div class="logo"><a href="index.php">AURELUX</a></div><div class="user-actions"><a href="index.php" style="color:white;">Back to Shop</a></div></div></header>
<div class="page-container" style="display: flex; gap: 20px; align-items: flex-start;">
    <div style="flex:1;"><div class="main-content" style="background:white; padding:20px; border:1px solid #f0e6d6; border-radius:28px;"><h2>My Cart (<?php echo $cartItems->num_rows; ?>)</h2>
        <?php if($cartItems->num_rows>0): while($item=$cartItems->fetch_assoc()): $subtotal=$item['price']*$item['quantity']; $total_amount+=$subtotal; ?>
        <div class="order-item" style="display:flex; gap:20px; padding:20px 0; border-bottom:1px solid #f0e6d6;">
            <img src="<?php echo $item['image']; ?>" style="width:120px; height:120px; object-fit:contain;">
            <div style="flex:1;"><h4><?php echo htmlspecialchars($item['title']); ?></h4><div style="font-size:18px; font-weight:bold; margin:10px 0;">₹<?php echo number_format($item['price'],2); ?></div>
                <div style="display:flex; gap:15px;"><div style="display:flex; align-items:center; border:1px solid #ddd; border-radius:4px;"><form method="POST" style="margin:0;"><input type="hidden" name="product_id" value="<?php echo $item['id']; ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="type" value="minus"><button type="submit" style="padding:5px 10px;">-</button></form><span style="padding:0 10px;"><?php echo $item['quantity']; ?></span><form method="POST" style="margin:0;"><input type="hidden" name="product_id" value="<?php echo $item['id']; ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="type" value="plus"><button type="submit" style="padding:5px 10px;">+</button></form></div><form method="POST"><input type="hidden" name="product_id" value="<?php echo $item['id']; ?>"><input type="hidden" name="action" value="delete"><button type="submit" style="background:none; border:none; color:#b05e3a;">REMOVE</button></form></div>
            </div>
            <div style="text-align:right; min-width:150px;"><div style="color:#8a7a62;">Subtotal</div><div style="font-weight:bold;">₹<?php echo number_format($subtotal,2); ?></div></div>
        </div>
        <?php endwhile; else: ?><div style="text-align:center; padding:50px;"><i class="fas fa-shopping-cart" style="font-size:60px; color:#ddd;"></i><h3>Your cart is empty!</h3><a href="index.php" class="btn-save" style="display:inline-block; margin-top:20px;">Shop Now</a></div><?php endif; ?>
    </div></div>
    <?php if($total_amount>0): ?>
    <div style="width:380px; position:sticky; top:80px;"><div style="background:white; border:1px solid #f0e6d6; border-radius:28px; padding:20px;"><h3>PRICE DETAILS</h3><div style="display:flex; justify-content:space-between; margin-bottom:15px;"><span>Price (<?php echo $cartItems->num_rows; ?> items)</span><span>₹<?php echo number_format($total_amount,2); ?></span></div><div style="display:flex; justify-content:space-between; margin-bottom:15px; color:#26a541;"><span>Delivery Charges</span><span>FREE</span></div><div style="display:flex; justify-content:space-between; margin-top:20px; padding-top:15px; border-top:1px dashed #e0e0e0; font-weight:bold; font-size:20px;"><span>Total Amount</span><span>₹<?php echo number_format($total_amount,2); ?></span></div><a href="checkout.php"><button class="btn-save" style="width:100%; margin-top:25px; background:#c9a03d;">PLACE ORDER</button></a></div></div>
    <?php endif; ?>
</div>
</body>
</html>
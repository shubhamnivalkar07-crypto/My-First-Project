<?php
require 'db.php';
require_login();
$user_id = $_SESSION['user_id'];

$result = $conn->query("SELECT * FROM orders WHERE user_id=$user_id ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Orders - AURELUX</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
<header>
    <div class="top-bar">
        <div class="logo"><a href="index.php">AURELUX</a></div>
        <div class="user-actions">
            <a href="index.php">Back to Shop</a>
            <div class="dropdown">
                <a href="javascript:void(0)" class="dropbtn"><?php echo htmlspecialchars($_SESSION['user_name']); ?> <i class="fas fa-chevron-down"></i></a>
                <div id="myDropdown" class="dropdown-content">
                    <a href="profile.php">My Profile</a>
                    <a href="orders.php">Orders</a>
                    <a href="wishlist.php">Wishlist</a>
                    <a href="register.php?action=logout">Logout</a>
                </div>
            </div>
        </div>
    </div>
</header>

<div class="page-container">
    <div class="sidebar">
        <div class="user-hello">
            <div class="avatar"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?></div>
            <div><div style="font-size:13px; color:var(--light-text);">Hello,</div><div><strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong></div></div>
        </div>
        <div class="menu-links">
            <a href="orders.php" class="menu-item active"><i class="fas fa-box"></i> My Orders</a>
            <a href="profile.php?view=info" class="menu-item"><i class="fas fa-user"></i> Profile Information</a>
            <a href="profile.php?view=address" class="menu-item"><i class="fas fa-map-marker-alt"></i> Manage Addresses</a>
            <a href="wishlist.php" class="menu-item"><i class="fas fa-heart"></i> Wishlist</a>
            <a href="register.php?action=logout" class="menu-item"><i class="fas fa-power-off"></i> Logout</a>
        </div>
    </div>
    <div class="main-content">
        <h2 style="margin-bottom: 24px;">My Orders</h2>
        <?php if($result && $result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
            <div class="order-item">
                <img src="<?php echo $row['product_image'] ?: 'https://placehold.co/100x100?text=Product'; ?>" class="order-img">
                <div class="order-details">
                    <h4><?php echo htmlspecialchars($row['product_title']); ?></h4>
                    <p style="font-size: 13px; color: var(--light-text); margin: 5px 0;">Expected Delivery: <?php echo $row['delivery_date'] ?: date('d M Y', strtotime('+7 days')); ?></p>
                    <div class="track-stepper">
                        <div class="step <?php echo in_array($row['status'], ['Processing','Shipped','Delivered']) ? 'active' : ''; ?>">
                            <div class="dot"></div> Placed
                        </div>
                        <div class="step <?php echo in_array($row['status'], ['Shipped','Delivered']) ? 'active' : ''; ?>">
                            <div class="dot"></div> Shipped
                        </div>
                        <div class="step <?php echo $row['status'] == 'Delivered' ? 'active' : ''; ?>">
                            <div class="dot"></div> Delivered
                        </div>
                    </div>
                    <?php if($row['status'] == 'Delivered'): ?>
                        <div class="no-action-badge"><i class="fas fa-check-circle"></i> Delivered</div>
                    <?php elseif($row['status'] == 'Cancelled'): ?>
                        <div class="no-action-badge" style="background:#ffe0e0; color:#b05e3a;"><i class="fas fa-times-circle"></i> Cancelled</div>
                    <?php elseif($row['status'] == 'Returned'): ?>
                        <div class="no-action-badge" style="background:#fff0e0; color:#e67e22;"><i class="fas fa-undo-alt"></i> Returned</div>
                    <?php else: ?>
                        <div class="no-action-badge" style="background:#fff8e1; color:#f57f17;"><i class="fas fa-clock"></i> <?php echo $row['status']; ?></div>
                    <?php endif; ?>
                </div>
                <div class="order-price">$<?php echo number_format($row['price'], 2); ?></div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="text-align: center; padding: 60px;">
                <i class="fas fa-shopping-bag" style="font-size: 60px; color: #ddd;"></i>
                <h3>No orders yet</h3>
                <p style="margin: 15px 0;">Start shopping to see your orders here.</p>
                <a href="index.php" class="btn-save" style="display: inline-block;">Shop Now</a>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
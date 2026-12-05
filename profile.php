<?php
require 'db.php';
require_login();

$user_id = $_SESSION['user_id'];
$success = "";
$error = "";
$view = isset($_GET['view']) && $_GET['view'] === 'address' ? 'address' : 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update Personal Info
    if (isset($_POST['update_profile'])) {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $mobile = trim($_POST['mobile']);
        
        if (empty($first_name) || empty($last_name) || empty($mobile)) {
            $error = "All fields are required.";
        } else {
            $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, mobile=? WHERE id=?");
            $stmt->bind_param("sssi", $first_name, $last_name, $mobile, $user_id);
            if ($stmt->execute()) {
                $success = "✨ Profile updated successfully!";
                $_SESSION['user_name'] = $first_name . ' ' . $last_name;
            } else {
                $error = "Update failed. Please try again.";
            }
        }
    }
    
    // Update Address
    if (isset($_POST['update_address'])) {
        $address = trim($_POST['address']);
        if (empty($address)) {
            $error = "Address cannot be empty.";
        } else {
            $stmt = $conn->prepare("UPDATE users SET address=? WHERE id=?");
            $stmt->bind_param("si", $address, $user_id);
            if ($stmt->execute()) {
                $success = "📍 Address saved successfully!";
            } else {
                $error = "Update failed. Please try again.";
            }
        }
    }
    
    // Update Password
    if (isset($_POST['update_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Get current password from database
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if (password_verify($current_password, $user['password'])) {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 6) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $update_stmt->bind_param("si", $hashed_password, $user_id);
                    if ($update_stmt->execute()) {
                        $success = "🔒 Password changed successfully!";
                    } else {
                        $error = "Failed to update password.";
                    }
                } else {
                    $error = "New password must be at least 6 characters.";
                }
            } else {
                $error = "New passwords do not match.";
            }
        } else {
            $error = "Current password is incorrect.";
        }
    }
}

// Fetch user data
$stmt = $conn->prepare("SELECT first_name, last_name, email, mobile, address FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch user order stats
$order_stats = $conn->prepare("SELECT COUNT(id) as total_orders, SUM(price) as total_spent FROM orders WHERE user_id = ? AND status NOT IN ('Cancelled', 'Returned')");
$order_stats->bind_param("i", $user_id);
$order_stats->execute();
$stats = $order_stats->get_result()->fetch_assoc();
$total_orders = $stats['total_orders'] ?? 0;
$total_spent = $stats['total_spent'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - AURELUX</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Profile page additional styles */
        .stats-card {
            background: linear-gradient(135deg, rgba(201,160,61,0.1) 0%, rgba(255,255,245,0.9) 100%);
            border-radius: 24px;
            padding: 20px;
            text-align: center;
            border: 1px solid var(--glass-border);
        }
        .stats-card h3 {
            font-size: 28px;
            font-weight: 800;
            color: var(--gold);
            margin-bottom: 5px;
        }
        .stats-card p {
            font-size: 13px;
            color: var(--light-text);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .profile-tabs {
            display: flex;
            gap: 12px;
            margin-bottom: 30px;
            border-bottom: 1px solid var(--glass-border);
            padding-bottom: 15px;
        }
        .profile-tab {
            padding: 10px 24px;
            background: transparent;
            border: none;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            color: var(--light-text);
        }
        .profile-tab.active {
            background: var(--gold);
            color: white;
        }
        .profile-tab:hover:not(.active) {
            background: #f0ede8;
            color: var(--gold);
        }
        .profile-section {
            display: none;
            animation: fadeIn 0.3s ease;
        }
        .profile-section.active {
            display: block;
        }
        .info-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid var(--glass-border);
        }
        .info-label {
            width: 120px;
            font-weight: 600;
            color: var(--dark-text);
        }
        .info-value {
            flex: 1;
            color: var(--light-text);
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
<header>
    <div class="top-bar">
        <div class="logo"><a href="index.php">AURELUX</a></div>
        <div class="user-actions">
            <a href="index.php"><i class="fas fa-store"></i> Back to Shop</a>
            <div class="dropdown">
                <a href="javascript:void(0)" class="dropbtn" onclick="toggleDropdown(event)">
                    <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?> <i class="fas fa-chevron-down"></i>
                </a>
                <div id="myDropdown" class="dropdown-content">
                    <a href="profile.php"><i class="fas fa-id-card"></i> My Profile</a>
                    <a href="orders.php"><i class="fas fa-box"></i> My Orders</a>
                    <a href="wishlist.php"><i class="fas fa-heart"></i> Wishlist</a>
                    <hr style="margin: 5px 0;">
                    <a href="register.php?action=logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        </div>
    </div>
    <div class="nav-bar">
        <a href="index.php">Home</a>
        <a href="category.php?category=New Arrivals">New Arrivals</a>
        <a href="category.php?category=Dresses">Dresses</a>
        <a href="category.php?category=Pants">Pants</a>
        <a href="category.php?category=Shirts">Shirts</a>
        <a href="category.php?category=Blazers">Blazers</a>
        <a href="category.php?category=Accessories">Accessories</a>
    </div>
</header>

<div class="page-container">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="user-hello">
            <div class="avatar"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?></div>
            <div>
                <div style="font-size:13px; color:var(--light-text);">Welcome back,</div>
                <div><strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong></div>
            </div>
        </div>
        
        <!-- Stats Summary -->
        <div style="margin-bottom: 20px;">
            <div class="stats-card" style="margin-bottom: 12px;">
                <h3><?php echo $total_orders; ?></h3>
                <p>Total Orders</p>
            </div>
            <div class="stats-card">
                <h3>₹<?php echo number_format($total_spent, 2); ?></h3>
                <p>Total Spent</p>
            </div>
        </div>
        
        <div class="menu-links">
            <a href="profile.php?view=info" class="menu-item <?php echo $view === 'info' ? 'active' : ''; ?>">
                <i class="fas fa-user"></i> Profile Information
            </a>
            <a href="profile.php?view=address" class="menu-item <?php echo $view === 'address' ? 'active' : ''; ?>">
                <i class="fas fa-map-marker-alt"></i> Manage Address
            </a>
            <a href="orders.php" class="menu-item">
                <i class="fas fa-box"></i> My Orders
            </a>
            <a href="wishlist.php" class="menu-item">
                <i class="fas fa-heart"></i> Wishlist
            </a>
            <a href="register.php?action=logout" class="menu-item" style="color: #b05e3a;">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <?php if($success): ?>
            <div style="background:#e8f5e9; color:#2e7d32; padding:14px 20px; border-radius:60px; margin-bottom:25px; display:flex; align-items:center; gap:10px;">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div style="background:#ffebee; color:#c62828; padding:14px 20px; border-radius:60px; margin-bottom:25px; display:flex; align-items:center; gap:10px;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- Profile Tabs -->
        <div class="profile-tabs">
            <button class="profile-tab <?php echo $view === 'info' ? 'active' : ''; ?>" onclick="switchProfileTab('info')">
                <i class="fas fa-user"></i> Personal Info
            </button>
            <button class="profile-tab <?php echo $view === 'address' ? 'active' : ''; ?>" onclick="switchProfileTab('address')">
                <i class="fas fa-map-marker-alt"></i> Address
            </button>
            <button class="profile-tab" onclick="switchProfileTab('password')">
                <i class="fas fa-lock"></i> Security
            </button>
        </div>
        
        <!-- Personal Info Section -->
        <div id="info-section" class="profile-section <?php echo $view === 'info' ? 'active' : ''; ?>">
            <h2 style="margin-bottom: 24px;">Personal Information</h2>
            <form method="POST">
                <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                    <div class="form-group" style="flex: 1;">
                        <label><i class="fas fa-user"></i> First Name</label>
                        <input type="text" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label><i class="fas fa-user"></i> Last Name</label>
                        <input type="text" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email Address</label>
                    <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled style="background:#f5f0e6; cursor:not-allowed;">
                    <small style="color: var(--light-text);">Email cannot be changed</small>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-phone"></i> Mobile Number</label>
                    <input type="tel" name="mobile" value="<?php echo htmlspecialchars($user['mobile']); ?>" required>
                </div>
                <button type="submit" name="update_profile" class="btn-save">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </form>
        </div>
        
        <!-- Address Section -->
        <div id="address-section" class="profile-section <?php echo $view === 'address' ? 'active' : ''; ?>">
            <h2 style="margin-bottom: 24px;">Delivery Address</h2>
            <form method="POST">
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Complete Address</label>
                    <textarea name="address" rows="5" placeholder="House/Flat No., Street, City, State, PIN Code"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    <small style="color: var(--light-text);">This address will be used for all your deliveries</small>
                </div>
                <button type="submit" name="update_address" class="btn-save">
                    <i class="fas fa-save"></i> Save Address
                </button>
            </form>
        </div>
        
        <!-- Security / Password Section -->
        <div id="password-section" class="profile-section">
            <h2 style="margin-bottom: 24px;">Change Password</h2>
            <form method="POST">
                <div class="form-group">
                    <label><i class="fas fa-key"></i> Current Password</label>
                    <input type="password" name="current_password" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> New Password</label>
                    <input type="password" name="new_password" required>
                    <small style="color: var(--light-text);">Minimum 6 characters</small>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-check-circle"></i> Confirm New Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" name="update_password" class="btn-save">
                    <i class="fas fa-key"></i> Update Password
                </button>
            </form>
        </div>
    </div>
</div>

<footer>
    <div class="footer-links">
        <div><a href="#">About Us</a><a href="#">Contact</a></div>
        <div><a href="#">Shipping Policy</a><a href="#">Privacy Policy</a></div>
        <div><a href="#">Terms & Conditions</a><a href="#">Returns</a></div>
    </div>
    <div class="social-icons">
        <i class="fab fa-facebook"></i>
        <i class="fab fa-twitter"></i>
        <i class="fab fa-instagram"></i>
        <i class="fab fa-youtube"></i>
    </div>
</footer>

<script>
    // Dropdown toggle
    function toggleDropdown(event) {
        event.stopPropagation();
        document.getElementById("myDropdown").classList.toggle("show");
    }
    
    // Close dropdown when clicking outside
    window.onclick = function(event) {
        if (!event.target.closest('.dropbtn')) {
            var dropdowns = document.getElementsByClassName("dropdown-content");
            for (var i = 0; i < dropdowns.length; i++) {
                if (dropdowns[i].classList.contains('show')) {
                    dropdowns[i].classList.remove('show');
                }
            }
        }
    }
    
    // Switch between profile tabs
    function switchProfileTab(tab) {
        // Hide all sections
        document.getElementById('info-section').classList.remove('active');
        document.getElementById('address-section').classList.remove('active');
        document.getElementById('password-section').classList.remove('active');
        
        // Show selected section
        document.getElementById(tab + '-section').classList.add('active');
        
        // Update URL without reload
        const url = new URL(window.location.href);
        if (tab === 'info') {
            url.searchParams.set('view', 'info');
        } else if (tab === 'address') {
            url.searchParams.set('view', 'address');
        } else {
            url.searchParams.delete('view');
        }
        window.history.pushState({}, '', url);
        
        // Update tab buttons
        document.querySelectorAll('.profile-tab').forEach(btn => btn.classList.remove('active'));
        if (tab === 'info') {
            document.querySelector('.profile-tab:first-child').classList.add('active');
        } else if (tab === 'address') {
            document.querySelector('.profile-tab:nth-child(2)').classList.add('active');
        } else {
            document.querySelector('.profile-tab:nth-child(3)').classList.add('active');
        }
    }
    
    // Show toast message if any
    <?php if(isset($_SESSION['msg'])): ?>
        function showToast(msg) {
            let toast = document.getElementById('toast');
            if(!toast) {
                toast = document.createElement('div');
                toast.id = 'toast';
                document.body.appendChild(toast);
            }
            toast.innerText = msg;
            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 3000);
        }
        showToast("<?php echo $_SESSION['msg']; ?>");
        <?php unset($_SESSION['msg']); ?>
    <?php endif; ?>
</script>
</body>
</html>
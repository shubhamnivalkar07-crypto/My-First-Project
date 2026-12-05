<?php
require 'db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_wishlist') {
    if (!isset($_SESSION['user_id'])) { echo json_encode(['status'=>'not_logged_in']); exit; }
    $user_id = (int)$_SESSION['user_id'];
    $product_id = (int)$_POST['product_id'];
    $check = $conn->prepare("SELECT id FROM wishlist WHERE user_id=? AND product_id=?");
    $check->bind_param("ii", $user_id, $product_id);
    $check->execute();
    if ($check->get_result()->num_rows > 0) { echo json_encode(['status'=>'exists']); exit; }
    $stmt = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $product_id);
    echo ($stmt->execute()) ? json_encode(['status'=>'success']) : json_encode(['status'=>'error']);
    exit;
}
require_login();
$user_id = $_SESSION['user_id'];
if (isset($_GET['remove'])) {
    $remove_id = (int)$_GET['remove'];
    $stmt = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $remove_id);
    $stmt->execute();
    header("Location: wishlist.php?removed=1"); exit;
}
$query = "SELECT w.product_id, p.title, p.price, p.image FROM wishlist w JOIN products p ON w.product_id = p.id WHERE w.user_id = ? ORDER BY w.added_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$wishlistItems = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>My Wishlist - AURELUX</title><link rel="stylesheet" href="style.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"></head>
<body><div id="toast"></div><header><div class="top-bar"><div class="logo"><a href="index.php">AURELUX</a></div><div class="user-actions"><a href="index.php">Back to Shop</a><a href="profile.php">My Profile</a></div></div></header>
<div class="page-container" style="max-width:1000px; margin:40px auto;"><div class="main-content" style="background:white; border-radius:28px; padding:30px;"><h2>My Wishlist (<?php echo $wishlistItems->num_rows; ?>)</h2>
<?php if($wishlistItems->num_rows>0): ?><div class="product-grid" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr));"><?php while($item=$wishlistItems->fetch_assoc()): ?><div class="product-card" style="position:relative;"><a href="wishlist.php?remove=<?php echo $item['product_id']; ?>" style="position:absolute; top:10px; right:10px; background:white; color:#b05e3a; width:32px; height:32px; border-radius:50%; display:flex; align-items:center; justify-content:center;"><i class="fas fa-trash-alt"></i></a><img src="<?php echo $item['image']; ?>"><h4><?php echo htmlspecialchars($item['title']); ?></h4><div class="price">₹<?php echo number_format($item['price'],2); ?></div><div style="display:flex; gap:8px;"><a href="product.php?id=<?php echo $item['product_id']; ?>" class="btn-small" style="background:#c9a03d;">Details</a><button onclick="addToCartFromWishlist(<?php echo $item['product_id']; ?>, this)" class="btn-small" style="background:#c9a03d;">Add to Cart</button></div></div><?php endwhile; ?></div><?php else: ?><div style="text-align:center; padding:50px;"><i class="far fa-heart" style="font-size:60px; color:#ddd;"></i><h3>Your wishlist is empty</h3><a href="index.php" class="btn-save">Explore Products</a></div><?php endif; ?></div></div>
<script>function showToast(msg){ const t=document.getElementById('toast'); t.innerText=msg; t.classList.add('show'); setTimeout(()=>t.classList.remove('show'),3000); }
function addToCartFromWishlist(pid,btn){ const fd=new FormData(); fd.append('action','add'); fd.append('product_id',pid); fetch('Cart.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{ if(d.status==='success'){ btn.innerHTML='Added'; btn.style.background='#26a541'; showToast('Added to Cart!'); setTimeout(()=>{ btn.innerHTML='Add to Cart'; btn.style.background='#c9a03d'; },2000); } else window.location.href='register.php'; }); }
if(window.location.search.includes('removed')) showToast('Item removed from wishlist');</script>
</body>
</html>
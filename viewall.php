<?php
require 'db.php';
$catResult = $conn->query("SELECT * FROM categories ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>All Categories - AURELUX</title><link rel="stylesheet" href="style.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"><style>.category-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:20px;padding:20px;}</style></head>
<body><header><div class="top-bar"><div class="logo"><a href="index.php">AURELUX</a></div><div class="user-actions"><a href="index.php">Back to Shop</a></div></div></header>
<div class="page-container" style="max-width:1200px; margin:40px auto;"><div class="main-content" style="background:white; border-radius:28px; padding:30px;"><h2>All Categories</h2><div class="category-grid"><?php if($catResult && $catResult->num_rows>0): while($row=$catResult->fetch_assoc()): ?><a href="category.php?category=<?php echo urlencode($row['name']); ?>" class="cat-box"><img src="<?php echo $row['image']; ?>"><p><?php echo $row['name']; ?></p></a><?php endwhile; else: ?><p>No categories found.</p><?php endif; ?></div></div></div>
</body>
</html>
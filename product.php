<?php
require 'db.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$product_id = (int)$_GET['id'];
$isLoggedIn = isset($_SESSION['user_id']);
$user_id = $isLoggedIn ? $_SESSION['user_id'] : 0;

// Fetch main product
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    die("Product not found.");
}

// Check if user is a verified buyer (has delivered order of this product)
$verified_buyer = false;
if ($isLoggedIn) {
    $check = $conn->prepare("SELECT id FROM orders WHERE user_id = ? AND product_title = ? AND status = 'Delivered' LIMIT 1");
    $check->bind_param("is", $user_id, $product['title']);
    $check->execute();
    $verified_buyer = $check->get_result()->num_rows > 0;
}

// Handle review submission (any logged-in user can post, but verified badge only if purchased)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review']) && $isLoggedIn) {
    $rating = (int)$_POST['rating'];
    $review_text = trim($_POST['review_text']);
    
    if ($rating >= 1 && $rating <= 5 && !empty($review_text)) {
        // Prevent duplicate reviews from same user
        $dup = $conn->prepare("SELECT id FROM reviews WHERE product_id = ? AND user_id = ?");
        $dup->bind_param("ii", $product_id, $user_id);
        $dup->execute();
        if ($dup->get_result()->num_rows == 0) {
            $insert = $conn->prepare("INSERT INTO reviews (product_id, user_id, rating, review_text) VALUES (?, ?, ?, ?)");
            $insert->bind_param("iiis", $product_id, $user_id, $rating, $review_text);
            $insert->execute();
            $_SESSION['review_success'] = "Thank you for your review!";
        } else {
            $_SESSION['review_error'] = "You have already reviewed this product.";
        }
    } else {
        $_SESSION['review_error'] = "Please provide a rating and review text.";
    }
    header("Location: product.php?id=" . $product_id);
    exit;
}

// Fetch all reviews with user details and purchase verification
$reviews = $conn->prepare("
    SELECT r.*, u.first_name, u.last_name, 
           (SELECT COUNT(*) FROM orders WHERE user_id = r.user_id AND product_title = ? AND status = 'Delivered') as is_verified
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.product_id = ? 
    ORDER BY r.created_at DESC
");
$product_title = $product['title'];
$reviews->bind_param("si", $product_title, $product_id);
$reviews->execute();
$review_result = $reviews->get_result();

$total_reviews = $review_result->num_rows;
$avg_rating = 0;
$rating_counts = [1=>0,2=>0,3=>0,4=>0,5=>0];
$all_reviews = [];
$sum = 0;
while ($row = $review_result->fetch_assoc()) {
    $sum += $row['rating'];
    $rating_counts[$row['rating']]++;
    $all_reviews[] = $row;
}
if ($total_reviews > 0) $avg_rating = round($sum / $total_reviews, 1);

// Fetch related products (same category, exclude current)
$related = $conn->prepare("SELECT * FROM products WHERE category = ? AND id != ? LIMIT 4");
$related->bind_param("si", $product['category'], $product_id);
$related->execute();
$related_products = $related->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($product['title']); ?> - AURELUX</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .product-page-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
            display: flex;
            gap: 40px;
        }
        .product-image-section {
            flex: 1;
            background: white;
            padding: 30px;
            border-radius: 28px;
            border: 1px solid var(--border-light);
            text-align: center;
            position: sticky;
            top: 100px;
            height: fit-content;
        }
        .product-image-section img {
            max-width: 100%;
            max-height: 450px;
            object-fit: contain;
        }
        .product-details-section {
            flex: 1;
        }
        .rating-summary {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        .avg-rating {
            background: var(--gold);
            color: white;
            padding: 6px 12px;
            border-radius: 40px;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .spec-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        .spec-table td {
            padding: 12px;
            border-bottom: 1px solid var(--border-light);
        }
        .spec-table td:first-child {
            color: var(--light-text);
            width: 30%;
        }
        .reviews-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 30px;
            background: var(--glass-bg);
            backdrop-filter: blur(2px);
            border-radius: 32px;
            border: 1px solid var(--glass-border);
        }
        .review-card {
            padding: 20px 0;
            border-bottom: 1px solid var(--border-light);
        }
        .review-stars {
            color: #ff9f00;
            font-size: 14px;
            margin-bottom: 8px;
        }
        .verified-badge {
            color: #26a541;
            font-size: 12px;
            margin-left: 8px;
        }
        .star-rating-input {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 15px;
        }
        .star-rating-input input { display: none; }
        .star-rating-input label {
            font-size: 28px;
            color: #ddd;
            cursor: pointer;
            transition: 0.2s;
        }
        .star-rating-input input:checked ~ label,
        .star-rating-input label:hover,
        .star-rating-input label:hover ~ label {
            color: #ff9f00;
        }
        .related-products {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }
        .related-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid var(--border-light);
            transition: 0.2s;
            cursor: pointer;
            text-align: center;
            padding: 15px;
        }
        .related-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
        }
        .related-card img {
            width: 100%;
            height: 160px;
            object-fit: contain;
        }
        .related-card h4 {
            font-size: 14px;
            margin: 10px 0;
        }
        .toast-msg {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            background: #2c2418;
            color: #c9a03d;
            padding: 12px 24px;
            border-radius: 60px;
            z-index: 9999;
            font-size: 14px;
            opacity: 0;
            transition: 0.3s;
            pointer-events: none;
        }
        .toast-msg.show { opacity: 1; }
        @media (max-width: 768px) {
            .product-page-container { flex-direction: column; }
            .product-image-section { position: static; }
        }
    </style>
</head>
<body>
<div id="toast" class="toast-msg"></div>
<header>
    <div class="top-bar">
        <div class="logo"><a href="index.php">AURELUX</a></div>
        <div class="user-actions"><a href="index.php"><i class="fas fa-arrow-left"></i> Back to Shop</a></div>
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

<div class="product-page-container">
    <!-- Left: Image -->
    <div class="product-image-section">
        <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['title']); ?>">
    </div>

    <!-- Right: Details -->
    <div class="product-details-section">
        <h1 style="font-size: 28px; margin-bottom: 10px;"><?php echo htmlspecialchars($product['title']); ?></h1>
        
        <div class="rating-summary">
            <?php if($total_reviews > 0): ?>
                <div class="avg-rating"><?php echo $avg_rating; ?> <i class="fas fa-star"></i></div>
                <span style="color: var(--light-text);"><?php echo $total_reviews; ?> ratings & reviews</span>
            <?php else: ?>
                <span style="color: var(--light-text);">No reviews yet</span>
            <?php endif; ?>
        </div>

        <div class="price" style="font-size: 32px; margin: 15px 0;">₹<?php echo number_format($product['price'], 2); ?></div>
        
        <p style="line-height: 1.6; color: #555;"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>

        <table class="spec-table">
            <?php if(!empty($product['brand'])): ?><tr><td>Brand</td><td><strong><?php echo htmlspecialchars($product['brand']); ?></strong></td></tr><?php endif; ?>
            <?php if(!empty($product['ram'])): ?><tr><td>Size</td><td><strong><?php echo htmlspecialchars($product['ram']); ?></strong></td></tr><?php endif; ?>
            <?php if(!empty($product['storage'])): ?><tr><td>Color</td><td><strong><?php echo htmlspecialchars($product['storage']); ?></strong></td></tr><?php endif; ?>
            <?php if(!empty($product['processor'])): ?><tr><td>Material</td><td><strong><?php echo htmlspecialchars($product['processor']); ?></strong></td></tr><?php endif; ?>
        </table>

        <div style="display: flex; gap: 15px; margin-top: 20px;">
            <?php if($product['stock_quantity'] > 0): ?>
                <button id="add-to-cart-btn" class="btn-save" style="flex: 2; background: #c9a03d; padding: 14px;">
                    <i class="fas fa-shopping-cart"></i> ADD TO CART
                </button>
            <?php else: ?>
                <button class="btn-save" style="flex: 2; background: #ccc; cursor: not-allowed;" disabled>OUT OF STOCK</button>
            <?php endif; ?>
            <button id="wishlist-btn" class="btn-save" style="flex: 1; background: white; color: #ff3366; border: 1px solid #ff3366;">
                <i class="far fa-heart"></i> WISHLIST
            </button>
        </div>
    </div>
</div>

<!-- Reviews Section -->
<div class="reviews-container">
    <h2 style="margin-bottom: 20px;">Customer Reviews</h2>
    
    <!-- Write Review Form (shown to all logged-in users) -->
    <div style="background: white; border-radius: 28px; padding: 25px; margin-bottom: 30px;">
        <?php if(!$isLoggedIn): ?>
            <p><i class="fas fa-lock"></i> Please <a href="register.php" style="color: var(--gold);">login</a> to write a review.</p>
        <?php else: ?>
            <h3 style="margin-bottom: 15px;">Write a Review</h3>
            <form method="POST" id="reviewForm">
                <div class="star-rating-input">
                    <input type="radio" name="rating" value="5" id="star5"><label for="star5">★</label>
                    <input type="radio" name="rating" value="4" id="star4"><label for="star4">★</label>
                    <input type="radio" name="rating" value="3" id="star3"><label for="star3">★</label>
                    <input type="radio" name="rating" value="2" id="star2"><label for="star2">★</label>
                    <input type="radio" name="rating" value="1" id="star1"><label for="star1">★</label>
                </div>
                <textarea name="review_text" rows="4" placeholder="Share your experience with this product..." style="width: 100%; border-radius: 20px; border: 1px solid var(--border-light); padding: 15px; margin-bottom: 15px;"></textarea>
                <button type="submit" name="submit_review" class="btn-save">Submit Review</button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Display Reviews -->
    <?php if($total_reviews > 0): ?>
        <?php foreach($all_reviews as $rev): ?>
        <div class="review-card">
            <div class="review-stars">
                <?php for($i=1;$i<=5;$i++): ?>
                    <?php echo $i <= $rev['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>'; ?>
                <?php endfor; ?>
            </div>
            <p style="margin: 10px 0;"><?php echo nl2br(htmlspecialchars($rev['review_text'])); ?></p>
            <div style="font-size: 12px; color: var(--light-text);">
                <strong><?php echo htmlspecialchars($rev['first_name'] . ' ' . $rev['last_name']); ?></strong>
                <?php if($rev['is_verified'] > 0): ?>
                    <span class="verified-badge"><i class="fas fa-check-circle"></i> Verified Buyer</span>
                <?php endif; ?>
                <span style="margin-left: 10px;"><?php echo date('d M Y', strtotime($rev['created_at'])); ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="text-align: center; padding: 20px;">No reviews yet. Be the first to review this product!</p>
    <?php endif; ?>
</div>

<!-- Related Products Section (Flipkart style) -->
<?php if($related_products->num_rows > 0): ?>
<div class="related-products">
    <h3 style="font-family: 'Playfair Display', serif; font-size: 24px;">You May Also Like</h3>
    <div class="related-grid">
        <?php while($rel = $related_products->fetch_assoc()): ?>
        <div class="related-card" onclick="window.location.href='product.php?id=<?php echo $rel['id']; ?>'">
            <img src="<?php echo htmlspecialchars($rel['image']); ?>" alt="">
            <h4><?php echo htmlspecialchars($rel['title']); ?></h4>
            <div class="price" style="font-size: 16px;">₹<?php echo number_format($rel['price'], 2); ?></div>
        </div>
        <?php endwhile; ?>
    </div>
</div>
<?php endif; ?>

<script>
    function showToast(msg) {
        const toast = document.getElementById('toast');
        toast.innerText = msg;
        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 3000);
    }

    // Add to cart
    document.getElementById('add-to-cart-btn')?.addEventListener('click', function() {
        const fd = new FormData();
        fd.append('action', 'add');
        fd.append('product_id', <?php echo $product_id; ?>);
        fetch('Cart.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(d => {
                if (d.status === 'success') {
                    this.innerHTML = '<i class="fas fa-check"></i> ADDED';
                    this.style.background = '#26a541';
                    showToast('Added to cart!');
                    const badge = document.getElementById('cart-badge');
                    if(badge) badge.innerText = parseInt(badge.innerText || 0) + 1;
                    setTimeout(() => {
                        this.innerHTML = '<i class="fas fa-shopping-cart"></i> ADD TO CART';
                        this.style.background = '#c9a03d';
                    }, 2000);
                } else {
                    window.location.href = 'register.php';
                }
            });
    });

    // Wishlist
    document.getElementById('wishlist-btn')?.addEventListener('click', function() {
        const fd = new FormData();
        fd.append('action', 'add_wishlist');
        fd.append('product_id', <?php echo $product_id; ?>);
        fetch('wishlist.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(d => {
                if (d.status === 'success') {
                    this.innerHTML = '<i class="fas fa-heart"></i> ADDED';
                    this.style.background = '#fff0f3';
                    showToast('Added to wishlist!');
                    const badge = document.getElementById('wishlist-badge');
                    if(badge) badge.innerText = parseInt(badge.innerText || 0) + 1;
                } else if (d.status === 'exists') {
                    showToast('Already in wishlist');
                } else {
                    window.location.href = 'register.php';
                }
            });
    });

    // Show any session messages
    <?php if(isset($_SESSION['review_success'])): ?>
        showToast("<?php echo $_SESSION['review_success']; ?>");
        <?php unset($_SESSION['review_success']); ?>
    <?php endif; ?>
    <?php if(isset($_SESSION['review_error'])): ?>
        showToast("<?php echo $_SESSION['review_error']; ?>");
        <?php unset($_SESSION['review_error']); ?>
    <?php endif; ?>
</script>
</body>
</html>
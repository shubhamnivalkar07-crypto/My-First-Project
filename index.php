<?php
require 'db.php';

// Live search handler
if (isset($_GET['ajax_search'])) {
    $query = trim($_GET['q'] ?? '');
    if ($query !== '') {
        $search = "%$query%";
        $stmt = $conn->prepare("SELECT id, title, image, price FROM products WHERE title LIKE ? OR brand LIKE ? OR category LIKE ? LIMIT 5");
        $stmt->bind_param("sss", $search, $search, $search);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<div class='search-item' onclick='window.location=\"index.php?q=" . urlencode($row['title']) . "\"'>
                        <img src='{$row['image']}' style='width:40px;height:40px;object-fit:contain;border-radius:8px;'>
                        <div>
                            <strong>{$row['title']}</strong>
                            <div style='font-size:12px;color:#c9a03d;'>₹" . number_format($row['price'],2) . "</div>
                        </div>
                      </div>";
            }
        } else {
            echo "<div style='padding:15px;text-align:center;color:#888;'>No results found</div>";
        }
    }
    exit;
}

$query_term = isset($_GET['q']) ? trim($_GET['q']) : '';
$slidesResult = $conn->query("SELECT * FROM slides");
$productsResult = $conn->query("SELECT p.*, IFNULL(AVG(r.rating),0) as avg_rating, COUNT(r.id) as review_count FROM products p LEFT JOIN reviews r ON p.id=r.product_id WHERE p.is_featured=1 GROUP BY p.id");
$hotDealsResult = $conn->query("SELECT p.*, IFNULL(AVG(r.rating),0) as avg_rating, COUNT(r.id) as review_count FROM products p LEFT JOIN reviews r ON p.id=r.product_id WHERE p.is_hot_deal=1 GROUP BY p.id");
$homeCategories = $conn->query("SELECT * FROM categories ORDER BY id ASC LIMIT 5");
$isLoggedIn = isset($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AURELUX – Effortless Elegance</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .live-search-box {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid var(--border-light);
            border-radius: 20px;
            z-index: 1001;
            display: none;
            box-shadow: var(--shadow);
            margin-top: 5px;
            overflow: hidden;
        }
        .search-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            cursor: pointer;
            border-bottom: 1px solid var(--border-light);
            transition: background 0.2s;
        }
        .search-item:hover {
            background: #fef9e8;
        }
        .chat-opt {
            background: white;
            border: 1px solid var(--gold);
            color: var(--gold);
            padding: 8px 16px;
            border-radius: 40px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 500;
            transition: 0.2s;
        }
        .chat-opt:hover {
            background: var(--gold);
            color: white;
        }
        .msg-user {
            background: var(--gold);
            color: white;
            padding: 10px 16px;
            border-radius: 20px 20px 5px 20px;
            align-self: flex-end;
            max-width: 80%;
        }
        .msg-bot {
            background: white;
            color: var(--dark-text);
            padding: 10px 16px;
            border-radius: 20px 20px 20px 5px;
            align-self: flex-start;
            max-width: 80%;
            box-shadow: var(--shadow);
        }
    </style>
</head>
<body>
<div id="toast"></div>
<header>
    <div class="top-bar">
        <div class="logo"><a href="index.php">AURELUX</a></div>
        <form action="index.php" method="GET" class="search-bar" style="position:relative;">
            <input type="text" id="liveSearchInput" name="q" placeholder="Search for products..." value="<?php echo htmlspecialchars($query_term); ?>" autocomplete="off">
            <button type="submit"><i class="fas fa-search"></i></button>
            <div id="liveSearchResult" class="live-search-box"></div>
        </form>
        <div class="user-actions">
            <?php if ($isLoggedIn): ?>
                <div class="dropdown">
                    <a href="javascript:void(0)" class="dropbtn" onclick="toggleDropdown(event)"><i class="far fa-user"></i> My Account <i class="fas fa-chevron-down"></i></a>
                    <div id="myDropdown" class="dropdown-content">
                        <a href="profile.php">My Profile</a>
                        <a href="orders.php">Orders</a>
                        <a href="wishlist.php">Wishlist</a>
                        <a href="register.php?action=logout">Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="register.php"><i class="far fa-user"></i> Login / Register</a>
            <?php endif; ?>
            <a href="wishlist.php" class="cart"><i class="fas fa-heart"></i><span class="badge" id="wishlist-badge"><?php echo get_wishlist_count($conn); ?></span></a>
            <a href="cart.php" class="cart"><i class="fas fa-shopping-cart"></i><span class="badge" id="cart-badge"><?php echo get_cart_count($conn); ?></span></a>
        </div>
    </div>
    <div class="nav-bar">
        <a href="index.php" class="active">Home</a>
        <a href="category.php?category=New Arrivals">New Arrivals</a>
        <a href="category.php?category=Dresses">Dresses</a>
        <a href="category.php?category=Pants">Pants</a>
        <a href="category.php?category=Shirts">Shirts</a>
        <a href="category.php?category=Blazers">Blazers</a>
        <a href="category.php?category=Accessories">Accessories</a>
        <a href="javascript:void(0)" onclick="openSupport()">Support</a>
    </div>
</header>

<?php if ($query_term !== ''): ?>
    <section class="products">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h3>Search results for "<?php echo htmlspecialchars($query_term); ?>"</h3>
            <a href="index.php" style="color:var(--gold);">Clear search</a>
        </div>
        <div class="product-grid">
            <?php
            $search_stmt = $conn->prepare("SELECT * FROM products WHERE title LIKE ? OR brand LIKE ? OR category LIKE ?");
            $like = "%$query_term%";
            $search_stmt->bind_param("sss", $like, $like, $like);
            $search_stmt->execute();
            $search_res = $search_stmt->get_result();
            if ($search_res->num_rows > 0):
                while ($p = $search_res->fetch_assoc()):
            ?>
            <div class="product-card" onclick="openModal(this)"
                 data-id="<?php echo $p['id']; ?>"
                 data-title="<?php echo htmlspecialchars($p['title']); ?>"
                 data-price="<?php echo $p['price']; ?>"
                 data-img="<?php echo htmlspecialchars($p['image']); ?>"
                 data-desc="<?php echo htmlspecialchars($p['description']); ?>"
                 data-brand="<?php echo htmlspecialchars($p['brand']); ?>"
                 data-size="<?php echo htmlspecialchars($p['ram']); ?>"
                 data-color="<?php echo htmlspecialchars($p['storage']); ?>"
                 data-material="<?php echo htmlspecialchars($p['processor']); ?>"
                 data-stock="<?php echo $p['stock_quantity']; ?>">
                <?php if($p['stock_quantity'] <= 0): ?><div class="out-of-stock-overlay">OUT OF STOCK</div><?php endif; ?>
                <img src="<?php echo $p['image']; ?>" alt="">
                <h4><?php echo htmlspecialchars($p['title']); ?></h4>
                <p class="price">₹<?php echo number_format($p['price'],2); ?></p>
                <button class="btn-block">View Details</button>
            </div>
            <?php endwhile; else: ?>
                <div style="grid-column:1/-1; text-align:center; padding:60px;"><i class="fas fa-search-minus" style="font-size:48px; color:#ddd;"></i><h3>No products found</h3></div>
            <?php endif; ?>
        </div>
    </section>
<?php else: ?>
    <section class="hero">
        <div class="slider-container">
            <button class="slider-btn prev-btn"><i class="fas fa-chevron-left"></i></button>
            <button class="slider-btn next-btn"><i class="fas fa-chevron-right"></i></button>
            <div class="slider-track">
                <?php
                $slides = $slidesResult->fetch_all(MYSQLI_ASSOC);
                if (count($slides) > 0):
                    $firstSlide = $slides[0];
                    $lastSlide = end($slides);
                ?>
                <div class="slide" id="last-clone">
                    <div class="hero-content">
                        <h1><?php echo htmlspecialchars($lastSlide['title']); ?></h1>
                        <p><?php echo htmlspecialchars($lastSlide['subtitle']); ?></p>
                        <a href="product.php?id=<?php echo $lastSlide['product_id']; ?>" class="btn-primary"><?php echo htmlspecialchars($lastSlide['cta'] ?: 'Shop Now'); ?></a>
                    </div>
                    <div class="hero-image"><img src="<?php echo htmlspecialchars($lastSlide['image']); ?>" alt=""></div>
                </div>
                <?php foreach($slides as $s): ?>
                <div class="slide">
                    <div class="hero-content">
                        <h1><?php echo htmlspecialchars($s['title']); ?></h1>
                        <p><?php echo htmlspecialchars($s['subtitle']); ?></p>
                        <a href="product.php?id=<?php echo $s['product_id']; ?>" class="btn-primary"><?php echo htmlspecialchars($s['cta'] ?: 'Shop Now'); ?></a>
                    </div>
                    <div class="hero-image"><img src="<?php echo htmlspecialchars($s['image']); ?>" alt=""></div>
                </div>
                <?php endforeach; ?>
                <div class="slide" id="first-clone">
                    <div class="hero-content">
                        <h1><?php echo htmlspecialchars($firstSlide['title']); ?></h1>
                        <p><?php echo htmlspecialchars($firstSlide['subtitle']); ?></p>
                        <a href="product.php?id=<?php echo $firstSlide['product_id']; ?>" class="btn-primary"><?php echo htmlspecialchars($firstSlide['cta'] ?: 'Shop Now'); ?></a>
                    </div>
                    <div class="hero-image"><img src="<?php echo htmlspecialchars($firstSlide['image']); ?>" alt=""></div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="info-strip">
        <div class="info-container">
            <div class="info-item"><i class="fas fa-shipping-fast"></i><div><h4>Free Shipping</h4><p>On orders over ₹500</p></div></div>
            <div class="info-item"><i class="fas fa-headset"></i><div><h4>24/7 Support</h4><p>Real quick help</p></div></div>
            <div class="info-item"><i class="fas fa-undo"></i><div><h4>30-Day Returns</h4><p>No questions asked</p></div></div>
        </div>
    </section>

    <section class="products">
        <h3>Featured Collection</h3>
        <div class="product-grid">
            <?php while($p = $productsResult->fetch_assoc()): ?>
            <div class="product-card" onclick="openModal(this)"
                 data-id="<?php echo $p['id']; ?>"
                 data-title="<?php echo htmlspecialchars($p['title']); ?>"
                 data-price="<?php echo $p['price']; ?>"
                 data-img="<?php echo htmlspecialchars($p['image']); ?>"
                 data-desc="<?php echo htmlspecialchars($p['description']); ?>"
                 data-brand="<?php echo htmlspecialchars($p['brand']); ?>"
                 data-size="<?php echo htmlspecialchars($p['ram']); ?>"
                 data-color="<?php echo htmlspecialchars($p['storage']); ?>"
                 data-material="<?php echo htmlspecialchars($p['processor']); ?>"
                 data-stock="<?php echo $p['stock_quantity']; ?>">
                <?php if($p['stock_quantity'] <= 0): ?><div class="out-of-stock-overlay">OUT OF STOCK</div><?php endif; ?>
                <img src="<?php echo $p['image']; ?>" alt="">
                <h4><?php echo htmlspecialchars($p['title']); ?></h4>
                <?php if($p['review_count'] > 0): ?>
                    <div class="rating-badge"><?php echo number_format($p['avg_rating'],1); ?> <i class="fas fa-star"></i> (<?php echo $p['review_count']; ?>)</div>
                <?php endif; ?>
                <p class="price">₹<?php echo number_format($p['price'],2); ?></p>
                <button class="btn-block">Shop the Collection</button>
            </div>
            <?php endwhile; ?>
        </div>
    </section>

    <section class="categories">
        <h3 style="font-family:'Playfair Display'; font-size:32px; margin-bottom:30px;">Shop by Category</h3>
        <div class="category-grid">
            <?php $cats = $conn->query("SELECT * FROM categories ORDER BY FIELD(name, 'New Arrivals', 'Dresses', 'Pants', 'Shirts', 'Blazers', 'Accessories')"); ?>
            <?php while($c = $cats->fetch_assoc()): ?>
                <a href="category.php?category=<?php echo urlencode($c['name']); ?>" class="cat-box">
                    <img src="<?php echo htmlspecialchars($c['image']); ?>" alt="">
                    <p><?php echo htmlspecialchars($c['name']); ?></p>
                </a>
            <?php endwhile; ?>
            <a href="viewall.php" class="cat-box view-all">
                <div><i class="fas fa-chevron-right"></i></div>
                <p>View All</p>
            </a>
        </div>
    </section>

    <section class="hot-deals">
        <h3>Hot Deals</h3>
        <div class="deals-grid">
            <?php while($d = $hotDealsResult->fetch_assoc()): ?>
            <div class="deal-card" onclick="openModal(this)"
                 data-id="<?php echo $d['id']; ?>"
                 data-title="<?php echo htmlspecialchars($d['title']); ?>"
                 data-price="<?php echo $d['price']; ?>"
                 data-img="<?php echo htmlspecialchars($d['image']); ?>"
                 data-desc="<?php echo htmlspecialchars($d['description']); ?>"
                 data-brand="<?php echo htmlspecialchars($d['brand']); ?>"
                 data-size="<?php echo htmlspecialchars($d['ram']); ?>"
                 data-color="<?php echo htmlspecialchars($d['storage']); ?>"
                 data-material="<?php echo htmlspecialchars($d['processor']); ?>"
                 data-stock="<?php echo $d['stock_quantity']; ?>">
                <?php if($d['stock_quantity'] <= 0): ?><div class="out-of-stock-overlay">OUT OF STOCK</div><?php endif; ?>
                <div class="deal-content">
                    <img src="<?php echo $d['image']; ?>" alt="">
                    <div class="deal-text">
                        <h4><?php echo htmlspecialchars($d['title']); ?></h4>
                        <?php if($d['review_count'] > 0): ?>
                            <div class="rating-badge" style="margin:0 0 8px 0;"><?php echo number_format($d['avg_rating'],1); ?> <i class="fas fa-star"></i> (<?php echo $d['review_count']; ?>)</div>
                        <?php endif; ?>
                        <p class="price">₹<?php echo number_format($d['price'],2); ?></p>
                        <button class="btn-small">Shop Now</button>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </section>
<?php endif; ?>

<!-- Product Modal (same across all pages) -->
<div id="productModal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModal()">&times;</span>
        <div class="modal-left"><img id="m-img" src=""></div>
        <div class="modal-right">
            <h2 id="m-title"></h2>
            <div id="m-price" class="price" style="font-size:28px;"></div>
            <p id="m-desc" style="margin:15px 0; color:#555;"></p>
            <table style="width:100%; margin-bottom:20px;">
                <tr id="row-brand"><td style="color:#8a7a62;">Brand</td><td id="m-brand" style="font-weight:600;"></td></tr>
                <tr id="row-size"><td style="color:#8a7a62;">Size</td><td id="m-size" style="font-weight:600;"></td></tr>
                <tr id="row-color"><td style="color:#8a7a62;">Color</td><td id="m-color" style="font-weight:600;"></td></tr>
                <tr id="row-material"><td style="color:#8a7a62;">Material</td><td id="m-material" style="font-weight:600;"></td></tr>
            </table>
            <div style="display:flex; gap:12px;">
                <button id="modal-add-btn" class="btn-save" style="flex:2;">Add to Cart</button>
                <button id="modal-wishlist-btn" class="btn-save" style="flex:1; background:white; color:#ff3366; border:1px solid #ff3366;"><i class="far fa-heart"></i></button>
            </div>
            <a id="modal-details-link" href="#" style="display:block; text-align:center; margin-top:15px; color:var(--gold);">Read & Post Reviews</a>
        </div>
    </div>
</div>

<!-- Support Chat Modal -->
<div id="supportModal" class="modal">
    <div class="modal-content" style="max-width:450px; flex-direction:column;">
        <div style="background:var(--gold); color:white; padding:15px 20px; display:flex; justify-content:space-between;">
            <span><i class="fas fa-robot"></i> AURELUX Assistant</span>
            <span class="close-btn" onclick="closeSupport()" style="color:white; position:static;">&times;</span>
        </div>
        <div id="chatBox" style="height:350px; padding:20px; overflow-y:auto; background:#fef9e8; display:flex; flex-direction:column; gap:12px;">
            <div class="msg-bot">Hello! How can we help you today?</div>
            <div id="chatOptions" style="display:flex; flex-wrap:wrap; gap:10px; margin-top:5px;">
                <button class="chat-opt" onclick="handleOption('Order Status')">Order Status</button>
                <button class="chat-opt" onclick="handleOption('Delivery Info')">Delivery Info</button>
                <button class="chat-opt" onclick="handleOption('Returns')">Returns</button>
                <button class="chat-opt" onclick="handleOption('Size Guide')">Size Guide</button>
            </div>
        </div>
    </div>
</div>

<footer>
    <div class="footer-links">
        <div><a href="#">About Us</a><a href="#">Contact</a></div>
        <div><a href="#">Shipping Policy</a><a href="#">Privacy</a></div>
    </div>
    <div class="social-icons">
        <i class="fab fa-facebook"></i><i class="fab fa-twitter"></i><i class="fab fa-instagram"></i><i class="fab fa-youtube"></i>
    </div>
</footer>

<script>
    // Helper functions
    function showToast(msg) {
        let toast = document.getElementById('toast');
        toast.innerText = msg;
        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 3000);
    }

    // Dropdown
    function toggleDropdown(event) {
        event.stopPropagation();
        document.getElementById("myDropdown").classList.toggle("show");
    }
    window.onclick = function(e) {
        if (!e.target.closest('.dropbtn')) {
            let d = document.getElementById("myDropdown");
            if (d && d.classList.contains('show')) d.classList.remove('show');
        }
        if (e.target == modal) closeModal();
        if (e.target == document.getElementById('supportModal')) closeSupport();
    }

    // Modal functions
    let modal = document.getElementById('productModal');
    function openModal(el) {
        document.getElementById('m-title').innerText = el.dataset.title;
        document.getElementById('m-price').innerText = '₹' + Number(el.dataset.price).toLocaleString();
        document.getElementById('m-img').src = el.dataset.img;
        document.getElementById('m-desc').innerText = el.dataset.desc;
        document.getElementById('m-brand').innerText = el.dataset.brand || '-';
        document.getElementById('m-size').innerText = el.dataset.size || '-';
        document.getElementById('m-color').innerText = el.dataset.color || '-';
        document.getElementById('m-material').innerText = el.dataset.material || '-';
        document.getElementById('modal-add-btn').dataset.productId = el.dataset.id;
        document.getElementById('modal-wishlist-btn').dataset.productId = el.dataset.id;
        document.getElementById('modal-details-link').href = 'product.php?id=' + el.dataset.id;
        modal.style.display = 'flex';
    }
    function closeModal() { modal.style.display = 'none'; }

    // Add to cart
    document.getElementById('modal-add-btn').addEventListener('click', function() {
        const fd = new FormData();
        fd.append('action', 'add');
        fd.append('product_id', this.dataset.productId);
        fetch('Cart.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(d => {
                if (d.status === 'success') {
                    this.innerText = '✓ Added';
                    this.style.background = '#26a541';
                    const badge = document.getElementById('cart-badge');
                    if (badge) badge.innerText = parseInt(badge.innerText || 0) + 1;
                    showToast('Added to cart!');
                    setTimeout(() => { this.innerText = 'Add to Cart'; this.style.background = '#c9a03d'; closeModal(); }, 1000);
                } else {
                    window.location.href = 'register.php';
                }
            });
    });

    // Wishlist
    document.getElementById('modal-wishlist-btn').addEventListener('click', function() {
        const fd = new FormData();
        fd.append('action', 'add_wishlist');
        fd.append('product_id', this.dataset.productId);
        fetch('wishlist.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(d => {
                if (d.status === 'success') {
                    this.innerHTML = '<i class="fas fa-heart"></i>';
                    this.style.background = '#fff0f3';
                    const badge = document.getElementById('wishlist-badge');
                    if (badge) badge.innerText = parseInt(badge.innerText || 0) + 1;
                    showToast('Added to wishlist!');
                } else if (d.status === 'exists') {
                    showToast('Already in wishlist');
                } else {
                    window.location.href = 'register.php';
                }
            });
    });

    // Slider logic
    const track = document.querySelector('.slider-track');
    let slides = Array.from(document.querySelectorAll('.slide'));
    const nextBtn = document.querySelector('.next-btn');
    const prevBtn = document.querySelector('.prev-btn');
    if (slides.length > 0 && track) {
        let currentIndex = 1;
        let isTransitioning = false;
        const intervalTime = 5000;
        function updateSlider(animate = true) {
            track.style.transition = animate ? 'transform 0.5s ease-in-out' : 'none';
            track.style.transform = `translateX(-${currentIndex * 100}%)`;
        }
        track.addEventListener('transitionend', () => {
            isTransitioning = false;
            if (slides[currentIndex].id === 'last-clone') {
                currentIndex = slides.length - 2;
                updateSlider(false);
            } else if (slides[currentIndex].id === 'first-clone') {
                currentIndex = 1;
                updateSlider(false);
            }
        });
        function nextSlide() { if (!isTransitioning) { isTransitioning = true; currentIndex++; updateSlider(); } }
        function prevSlide() { if (!isTransitioning) { isTransitioning = true; currentIndex--; updateSlider(); } }
        if (nextBtn) nextBtn.addEventListener('click', () => { nextSlide(); restartAutoPlay(); });
        if (prevBtn) prevBtn.addEventListener('click', () => { prevSlide(); restartAutoPlay(); });
        let autoPlay = setInterval(nextSlide, intervalTime);
        function restartAutoPlay() { clearInterval(autoPlay); autoPlay = setInterval(nextSlide, intervalTime); }
        updateSlider(false);
    }

    // Live search
    const searchInput = document.getElementById('liveSearchInput');
    const searchBox = document.getElementById('liveSearchResult');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            let q = this.value.trim();
            if (q.length >= 2) {
                fetch(`index.php?ajax_search=1&q=${encodeURIComponent(q)}`)
                    .then(r => r.text())
                    .then(html => { searchBox.innerHTML = html; searchBox.style.display = 'block'; });
            } else {
                searchBox.style.display = 'none';
            }
        });
        document.addEventListener('click', (e) => {
            if (!searchInput.contains(e.target) && !searchBox.contains(e.target)) searchBox.style.display = 'none';
        });
    }

    // Support chat
    function openSupport() { document.getElementById('supportModal').style.display = 'flex'; }
    function closeSupport() { document.getElementById('supportModal').style.display = 'none'; }
    function handleOption(opt) {
        const chatBox = document.getElementById('chatBox');
        chatBox.innerHTML += `<div class="msg-user">${opt}</div>`;
        let reply = '';
        if (opt === 'Order Status') reply = 'You can track your orders in your profile under "Orders".';
        else if (opt === 'Delivery Info') reply = 'Standard delivery takes 3-5 business days. Free shipping on orders over ₹500!';
        else if (opt === 'Returns') reply = 'We offer a 30-day no-questions-asked return policy.';
        else if (opt === 'Size Guide') reply = 'Our size guide: XS (0-2), S (4-6), M (8-10), L (12-14), XL (16-18).';
        setTimeout(() => {
            chatBox.innerHTML += `<div class="msg-bot">${reply}</div>`;
            chatBox.scrollTop = chatBox.scrollHeight;
        }, 300);
    }
</script>
</body>
</html>
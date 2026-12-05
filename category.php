<?php
require 'db.php';

$category = isset($_GET['category']) ? $_GET['category'] : 'Dresses';
$selected_size = isset($_GET['size']) ? (array)$_GET['size'] : [];
$selected_color = isset($_GET['color']) ? (array)$_GET['color'] : [];
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : '';
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : '';

// Build query
$query = "SELECT * FROM products WHERE (category = ? OR ? = 'All')";
$params = [$category, $category];
$types = "ss";

if (!empty($selected_size)) {
    $placeholders = implode(',', array_fill(0, count($selected_size), '?'));
    $query .= " AND ram IN ($placeholders)";
    foreach ($selected_size as $s) { $params[] = $s; $types .= "s"; }
}
if (!empty($selected_color)) {
    $placeholders = implode(',', array_fill(0, count($selected_color), '?'));
    $query .= " AND storage IN ($placeholders)";
    foreach ($selected_color as $c) { $params[] = $c; $types .= "s"; }
}
if ($min_price !== '' && $max_price !== '') {
    $query .= " AND price BETWEEN ? AND ?";
    $params[] = $min_price; $params[] = $max_price;
    $types .= "dd";
}

// Count for filters
$size_counts = [];
$color_counts = [];
$all_products = $conn->query("SELECT ram, storage, price FROM products WHERE category = '$category' OR '$category' = 'All'");
while($row = $all_products->fetch_assoc()) {
    if(!empty($row['ram'])) $size_counts[$row['ram']] = ($size_counts[$row['ram']] ?? 0) + 1;
    if(!empty($row['storage'])) $color_counts[$row['storage']] = ($color_counts[$row['storage']] ?? 0) + 1;
}

// Pagination
$countQuery = str_replace("SELECT *", "SELECT COUNT(*) as total", $query);
$countStmt = $conn->prepare($countQuery);
if(!empty($params)) $countStmt->bind_param($types, ...$params);
$countStmt->execute();
$total_items = $countStmt->get_result()->fetch_assoc()['total'];

$limit = 12;
$total_pages = ceil($total_items / $limit);
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

$query .= " LIMIT ? OFFSET ?";
$params[] = $limit; $params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($category); ?> - AURELUX</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
<div id="toast"></div>
<header>
    <div class="top-bar">
        <div class="logo"><a href="index.php">AURELUX</a></div>
        <form action="category.php" method="GET" class="search-bar">
            <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
            <input type="text" name="q" placeholder="Search products...">
            <button type="submit"><i class="fas fa-search"></i></button>
        </form>
        <div class="user-actions">
            <?php if(isset($_SESSION['user_id'])): ?>
                <div class="dropdown"><a href="javascript:void(0)" class="dropbtn">My Account <i class="fas fa-chevron-down"></i></a><div class="dropdown-content"><a href="profile.php">Profile</a><a href="orders.php">Orders</a><a href="wishlist.php">Wishlist</a><a href="register.php?action=logout">Logout</a></div></div>
            <?php else: ?>
                <a href="register.php">Login / Register</a>
            <?php endif; ?>
            <a href="wishlist.php" class="cart"><i class="fas fa-heart"></i><span class="badge"><?php echo get_wishlist_count($conn); ?></span></a>
            <a href="cart.php" class="cart"><i class="fas fa-shopping-cart"></i><span class="badge"><?php echo get_cart_count($conn); ?></span></a>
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

<div class="breadcrumb" style="padding: 15px 5%; background: transparent;">
    <a href="index.php">Home</a> / <span style="color: var(--gold);"><?php echo htmlspecialchars($category); ?></span>
</div>

<div class="category-container" style="max-width: 1400px; margin: 0 auto; padding: 0 20px;">
    <!-- Modern Horizontal Filter Chips -->
    <div class="filter-container">
        <!-- Size Filter -->
        <div class="filter-group">
            <span class="filter-group-label"><i class="fas fa-ruler-combined"></i> Size</span>
            <div class="filter-chips">
                <?php 
                $size_options = ['XS','S','M','L','XL','XXL'];
                foreach($size_options as $s): 
                    $count = $size_counts[$s] ?? 0;
                ?>
                <span class="filter-chip <?php echo in_array($s, $selected_size) ? 'active' : ''; ?>" onclick="toggleFilter('size', '<?php echo $s; ?>')">
                    <?php echo $s; ?> <span class="count"><?php echo $count; ?></span>
                </span>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Color Filter -->
        <div class="filter-group">
            <span class="filter-group-label"><i class="fas fa-palette"></i> Color</span>
            <div class="filter-chips">
                <?php 
                $color_options = ['Black','White','Navy','Beige','Red','Blue','Green','Emerald','Camel','Tan','Grey'];
                foreach($color_options as $c): 
                    $count = $color_counts[$c] ?? 0;
                    if($count > 0 || in_array($c, $selected_color)):
                ?>
                <span class="filter-chip <?php echo in_array($c, $selected_color) ? 'active' : ''; ?>" onclick="toggleFilter('color', '<?php echo $c; ?>')">
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background: <?php echo strtolower($c) == 'black' ? '#333' : (strtolower($c) == 'white' ? '#ddd' : strtolower($c)); ?>; margin-right: 4px;"></span>
                    <?php echo $c; ?> <span class="count"><?php echo $count; ?></span>
                </span>
                <?php 
                    endif;
                endforeach; 
                ?>
            </div>
        </div>
        
        <!-- Price Filter -->
        <div class="filter-group">
            <span class="filter-group-label"><i class="fas fa-tag"></i> Price</span>
            <div class="price-range-inputs">
                <input type="number" id="min_price" placeholder="Min $" value="<?php echo $min_price; ?>">
                <span>—</span>
                <input type="number" id="max_price" placeholder="Max $" value="<?php echo $max_price; ?>">
                <button onclick="applyPriceFilter()">Apply</button>
            </div>
        </div>
        
        <!-- Clear All Button -->
        <?php if(!empty($selected_size) || !empty($selected_color) || ($min_price && $max_price)): ?>
        <button class="clear-filters-btn" onclick="clearAllFilters()"><i class="fas fa-times"></i> Clear all</button>
        <?php endif; ?>
    </div>
    
    <!-- Results Count -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <p style="color: var(--light-text);"><i class="fas fa-tshirt"></i> <?php echo $total_items; ?> products found</p>
        <div>
            <select id="sortSelect" onchange="sortProducts(this.value)" style="padding: 8px 16px; border-radius: 40px; border: 1px solid #e2d8c8; background: white;">
                <option value="newest">Newest first</option>
                <option value="price_asc">Price: Low to High</option>
                <option value="price_desc">Price: High to Low</option>
            </select>
        </div>
    </div>
    
    <!-- Product Grid -->
    <div class="product-grid" id="productGrid">
        <?php if($result->num_rows > 0): while($row = $result->fetch_assoc()): ?>
        <div class="product-card" onclick="openModal(this)"
             data-id="<?php echo $row['id']; ?>"
             data-title="<?php echo htmlspecialchars($row['title']); ?>"
             data-price="<?php echo $row['price']; ?>"
             data-img="<?php echo htmlspecialchars($row['image']); ?>"
             data-desc="<?php echo htmlspecialchars($row['description']); ?>"
             data-brand="<?php echo htmlspecialchars($row['brand']); ?>"
             data-size="<?php echo htmlspecialchars($row['ram']); ?>"
             data-color="<?php echo htmlspecialchars($row['storage']); ?>"
             data-material="<?php echo htmlspecialchars($row['processor']); ?>"
             data-stock="<?php echo $row['stock_quantity']; ?>">
            <?php if($row['stock_quantity'] <= 0): ?><div class="out-of-stock-overlay">OUT OF STOCK</div><?php endif; ?>
            <img src="<?php echo htmlspecialchars($row['image']); ?>" alt="">
            <h4><?php echo htmlspecialchars($row['title']); ?></h4>
            <div style="font-size: 13px; color: var(--light-text); margin: 5px 0;">
                <?php echo !empty($row['ram']) ? $row['ram'] : ''; ?>
                <?php echo (!empty($row['ram']) && !empty($row['storage'])) ? ' · ' : ''; ?>
                <?php echo !empty($row['storage']) ? $row['storage'] : ''; ?>
            </div>
            <p class="price">$<?php echo number_format($row['price'], 2); ?></p>
            <button class="btn-block">View Details</button>
        </div>
        <?php endwhile; else: ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 60px;">
                <i class="fas fa-search" style="font-size: 48px; color: #ddd;"></i>
                <h3>No products found</h3>
                <p>Try adjusting your filters</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Pagination -->
    <?php if($total_pages > 1): ?>
    <div class="pagination">
        <?php for($i = 1; $i <= $total_pages; $i++): ?>
            <button class="page-btn <?php echo $i == $page ? 'active' : ''; ?>" onclick="goToPage(<?php echo $i; ?>)"><?php echo $i; ?></button>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<script>
// Filter functions
let activeSize = <?php echo json_encode($selected_size); ?>;
let activeColor = <?php echo json_encode($selected_color); ?>;

function toggleFilter(type, value) {
    if(type === 'size') {
        if(activeSize.includes(value)) {
            activeSize = activeSize.filter(v => v !== value);
        } else {
            activeSize.push(value);
        }
    } else if(type === 'color') {
        if(activeColor.includes(value)) {
            activeColor = activeColor.filter(v => v !== value);
        } else {
            activeColor.push(value);
        }
    }
    applyFilters();
}

function applyPriceFilter() {
    const min = document.getElementById('min_price').value;
    const max = document.getElementById('max_price').value;
    const url = new URL(window.location.href);
    if(min) url.searchParams.set('min_price', min);
    if(max) url.searchParams.set('max_price', max);
    window.location.href = url.toString();
}

function applyFilters() {
    const url = new URL(window.location.href);
    url.searchParams.delete('size');
    url.searchParams.delete('color');
    activeSize.forEach(s => url.searchParams.append('size', s));
    activeColor.forEach(c => url.searchParams.append('color', c));
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

function clearAllFilters() {
    window.location.href = window.location.pathname + '?category=<?php echo urlencode($category); ?>';
}

function goToPage(page) {
    const url = new URL(window.location.href);
    url.searchParams.set('page', page);
    window.location.href = url.toString();
}

function sortProducts(value) {
    // Implement sorting logic
    console.log('Sort by:', value);
}

// Modal functions (same as before)
let modal = document.getElementById('productModal');
function openModal(el) {
    document.getElementById('m-title').innerText = el.dataset.title;
    document.getElementById('m-price').innerText = '$' + Number(el.dataset.price).toLocaleString();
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
</script>

<!-- Product Modal -->
<div id="productModal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModal()">&times;</span>
        <div class="modal-left"><img id="m-img" src=""></div>
        <div class="modal-right">
            <h2 id="m-title"></h2>
            <div id="m-price" class="price" style="font-size: 28px;"></div>
            <p id="m-desc" style="margin: 15px 0;"></p>
            <table style="width: 100%; margin-bottom: 20px;">
                <tr id="row-brand"><td>Brand</td><td id="m-brand"></td></tr>
                <tr id="row-size"><td>Size</td><td id="m-size"></td></tr>
                <tr id="row-color"><td>Color</td><td id="m-color"></td></tr>
                <tr id="row-material"><td>Material</td><td id="m-material"></td></tr>
            </table>
            <div style="display: flex; gap: 12px;">
                <button id="modal-add-btn" class="btn-save" style="flex: 2;">Add to Cart</button>
                <button id="modal-wishlist-btn" class="btn-save" style="flex: 1; background: white; color: #ff3366; border: 1px solid #ff3366;"><i class="far fa-heart"></i></button>
            </div>
            <a id="modal-details-link" href="#" style="display: block; text-align: center; margin-top: 15px; color: var(--gold);">Read Reviews</a>
        </div>
    </div>
</div>
</body>
</html>
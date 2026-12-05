<?php
require 'db.php';

// Fix image column
$conn->query("ALTER TABLE products MODIFY COLUMN image TEXT");

// Admin credentials
$ADMIN_EMAIL = "admin@gmail.com";
$ADMIN_PASS  = "admin123";

// Authentication
if (isset($_POST['admin_login'])) {
    if ($_POST['email'] === $ADMIN_EMAIL && $_POST['password'] === $ADMIN_PASS) {
        $_SESSION['admin_access'] = true;
    } else {
        $error = "Access Denied. Invalid Credentials.";
    }
}
if (isset($_GET['logout'])) {
    unset($_SESSION['admin_access']);
    header("Location: admin.php");
    exit;
}

if (!isset($_SESSION['admin_access'])):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AURELUX Admin Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{
            font-family:'Inter',sans-serif;
            background:linear-gradient(135deg,#f5f0e6 0%,#e8e0d0 100%);
            min-height:100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            background-image:url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" opacity="0.08"><path fill="none" stroke="%23c9a03d" stroke-width="1" d="M20 20 L180 20 M20 40 L180 40 M20 60 L180 60 M20 80 L180 80 M20 100 L180 100 M20 120 L180 120 M20 140 L180 140 M20 160 L180 160 M20 180 L180 180 M40 20 L40 180 M60 20 L60 180 M80 20 L80 180 M100 20 L100 180 M120 20 L120 180 M140 20 L140 180 M160 20 L160 180"/></svg>');
            background-repeat:repeat;
        }
        .login-card{
            background:rgba(255,255,245,0.95);
            backdrop-filter:blur(2px);
            border-radius:48px;
            padding:48px;
            width:100%;
            max-width:440px;
            box-shadow:0 25px 45px -12px rgba(0,0,0,0.15);
            border:1px solid rgba(201,160,61,0.3);
        }
        .login-card h1{font-size:32px;font-weight:700;color:#c9a03d;margin-bottom:8px;}
        .login-card .sub{color:#6b5a3e;font-size:14px;margin-bottom:32px;}
        .input-group{margin-bottom:20px;}
        .input-group input{
            width:100%;padding:14px 18px;background:#fffdf9;border:1px solid #e2d8c8;
            border-radius:40px;font-size:14px;color:#2c2418;transition:0.2s;
        }
        .input-group input:focus{outline:none;border-color:#c9a03d;box-shadow:0 0 0 3px rgba(201,160,61,0.2);}
        button{
            width:100%;padding:14px;background:#c9a03d;border:none;border-radius:40px;
            font-weight:600;font-size:15px;color:#fff;cursor:pointer;transition:0.2s;
        }
        button:hover{background:#b0882a;transform:translateY(-2px);}
        .error{background:#fff0f0;border-left:4px solid #dc3545;padding:12px;border-radius:12px;color:#b02a37;margin-bottom:20px;}
    </style>
</head>
<body>
<div class="login-card">
    <h1>AURELUX</h1>
    <div class="sub">Administrator access</div>
    <?php if(isset($error)) echo "<div class='error'>$error</div>"; ?>
    <form method="POST">
        <div class="input-group"><input type="email" name="email" placeholder="Email address" required></div>
        <div class="input-group"><input type="password" name="password" placeholder="Password" required></div>
        <button type="submit" name="admin_login">Secure Login</button>
    </form>
</div>
</body>
</html>
<?php exit; endif;

// POST handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_product'])) {
        $title=$_POST['title']; $price=$_POST['price']; $cat=$_POST['category']; $brand=$_POST['brand'];
        $size=$_POST['ram']; $color=$_POST['storage']; $material=$_POST['processor']; $desc=$_POST['description'];
        $image=$_POST['image_url']; $stock=(int)$_POST['stock_quantity'];
        if(!empty($_FILES['image_file']['name'])){
            $target="uploads/".time()."_".basename($_FILES["image_file"]["name"]);
            move_uploaded_file($_FILES["image_file"]["tmp_name"],$target);
            $image=$target;
        }
        if(!empty($_POST['product_id'])){
            $stmt=$conn->prepare("UPDATE products SET title=?, price=?, category=?, brand=?, image=?, ram=?, storage=?, processor=?, description=?, stock_quantity=? WHERE id=?");
            $stmt->bind_param("sdsssssssii",$title,$price,$cat,$brand,$image,$size,$color,$material,$desc,$stock,$_POST['product_id']);
            $stmt->execute();
            $_SESSION['msg']="✨ Product updated!";
        } else {
            $stmt=$conn->prepare("INSERT INTO products (title,price,category,brand,image,ram,storage,processor,description,stock_quantity) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("sdsssssssi",$title,$price,$cat,$brand,$image,$size,$color,$material,$desc,$stock);
            $stmt->execute();
            $_SESSION['msg']="✨ Product added!";
        }
        header("Location: admin.php"); exit;
    }
    if (isset($_POST['update_single_status'])) {
        $stmt=$conn->prepare("UPDATE orders SET status=? WHERE id=?");
        $stmt->bind_param("si",$_POST['single_status'],$_POST['single_order_id']);
        $stmt->execute();
        $_SESSION['msg']="Order status updated!";
        header("Location: admin.php"); exit;
    }
    if (isset($_POST['update_status'])) {
        $stmt=$conn->prepare("UPDATE orders SET status=? WHERE order_id_ref=?");
        $stmt->bind_param("ss",$_POST['new_status'],$_POST['order_id_ref']);
        $stmt->execute();
        $_SESSION['msg']="All items updated!";
        header("Location: admin.php"); exit;
    }
    if (isset($_POST['update_stock'])) {
        $stmt=$conn->prepare("UPDATE products SET stock_quantity=? WHERE id=?");
        $stmt->bind_param("ii",$_POST['new_stock'],$_POST['product_id']);
        $stmt->execute();
        $_SESSION['msg']="Stock updated!";
        header("Location: admin.php"); exit;
    }
}
if (isset($_GET['del_prod'])) {
    $conn->query("DELETE FROM products WHERE id=".(int)$_GET['del_prod']);
    $_SESSION['msg']="Product deleted.";
    header("Location: admin.php"); exit;
}

// Data fetching
$total_rev = $conn->query("SELECT SUM(price) as total FROM orders WHERE status NOT IN ('Cancelled','Returned')")->fetch_assoc()['total']??0;
$total_users = $conn->query("SELECT COUNT(id) as count FROM users")->fetch_assoc()['count']??0;
$pending_orders = $conn->query("SELECT COUNT(id) as count FROM orders WHERE status IN ('Processing','Shipped')")->fetch_assoc()['count']??0;
$low_stock = $conn->query("SELECT COUNT(id) as count FROM products WHERE stock_quantity<=5")->fetch_assoc()['count']??0;

// Products list
$products = $conn->query("SELECT * FROM products ORDER BY id DESC");
$products_array = [];
while($p=$products->fetch_assoc()) $products_array[]=$p;

// Grouped orders
$orders_query = $conn->query("SELECT o.*, u.first_name, u.last_name, p.image as product_image FROM orders o JOIN users u ON o.user_id=u.id LEFT JOIN products p ON o.product_title=p.title ORDER BY o.order_date DESC");
$grouped_orders=[];
while($o=$orders_query->fetch_assoc()){
    $ref=$o['order_id_ref']?:'N/A';
    if(!isset($grouped_orders[$ref])){
        $grouped_orders[$ref]=['order_id_ref'=>$ref,'customer'=>$o['first_name'].' '.$o['last_name'],'order_date'=>$o['order_date'],'payment_method'=>$o['payment_method'],'total_amount'=>0,'items'=>[]];
    }
    $grouped_orders[$ref]['total_amount']+=$o['price'];
    $grouped_orders[$ref]['items'][]=['id'=>$o['id'],'title'=>$o['product_title'],'price'=>$o['price'],'image'=>$o['product_image']?:'https://placehold.co/40x40','status'=>$o['status']];
}

// Users with order history
$users_list = $conn->query("SELECT u.*, (SELECT COUNT(o.id) FROM orders o WHERE o.user_id=u.id) as total_orders, (SELECT IFNULL(SUM(o.price),0) FROM orders o WHERE o.user_id=u.id AND o.status NOT IN ('Cancelled','Returned')) as total_spent FROM users u ORDER BY u.created_at DESC");
$users_array=[];
while($u=$users_list->fetch_assoc()){
    $orders_for_user = $conn->query("SELECT o.*, p.image as product_image FROM orders o LEFT JOIN products p ON o.product_title=p.title WHERE o.user_id=".$u['id']." ORDER BY o.order_date DESC");
    $u['orders_list']=$orders_for_user->fetch_all(MYSQLI_ASSOC);
    $users_array[]=$u;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AURELUX | Luxe Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Inter',sans-serif;background:#fef9e8;background-image:radial-gradient(circle at 10% 20%, rgba(201,160,61,0.03) 2%, transparent 2.5%);background-size:28px 28px;color:#2c2418;}
        .admin-wrapper{display:flex;min-height:100vh;}
        .sidebar{width:280px;background:#ffffffdd;backdrop-filter:blur(8px);border-right:1px solid #eaddc5;padding:32px 20px;position:fixed;height:100vh;overflow-y:auto;}
        .logo{font-size:26px;font-weight:800;color:#c9a03d;margin-bottom:48px;padding-left:12px;}
        .nav-item{display:flex;align-items:center;gap:14px;padding:14px 20px;margin:8px 0;border-radius:40px;color:#5c4f3a;transition:0.2s;cursor:pointer;font-weight:500;}
        .nav-item i{width:24px;}
        .nav-item.active{background:#c9a03d;color:white;box-shadow:0 4px 10px rgba(201,160,61,0.2);}
        .nav-item:hover:not(.active){background:#f5ede0;color:#c9a03d;}
        .logout{margin-top:auto;border-top:1px solid #eaddc5;padding-top:20px;color:#b05e3a;}
        .main{margin-left:280px;flex:1;padding:32px 40px;}
        .tab-content{display:none;animation:fadeIn 0.3s ease;}
        .tab-content.active{display:block;}
        @keyframes fadeIn{from{opacity:0;transform:translateY(5px);}to{opacity:1;transform:translateY(0);}}
        .stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:24px;margin-bottom:40px;}
        .stat-card{background:white;border-radius:32px;padding:24px;box-shadow:0 8px 20px rgba(0,0,0,0.02);border:1px solid #f0e6d6;transition:0.2s;}
        .stat-card:hover{transform:translateY(-4px);}
        .stat-card h4{font-size:14px;font-weight:500;color:#8a7a62;margin-bottom:12px;}
        .stat-card .value{font-size:36px;font-weight:800;color:#c9a03d;}
        .chart-card{background:white;border-radius:32px;padding:24px;border:1px solid #f0e6d6;margin-top:20px;}
        canvas{max-height:320px;width:100%;}
        .card{background:white;border-radius:32px;padding:28px;margin-bottom:32px;border:1px solid #f0e6d6;}
        .card h2{font-size:20px;font-weight:600;margin-bottom:24px;color:#c9a03d;display:flex;align-items:center;gap:10px;}
        .form-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:20px;margin-bottom:24px;}
        input,select,textarea{background:#fffdf9;border:1px solid #e2d8c8;border-radius:20px;padding:12px 16px;font-size:14px;width:100%;outline:none;}
        input:focus,select:focus,textarea:focus{border-color:#c9a03d;box-shadow:0 0 0 2px rgba(201,160,61,0.2);}
        button{background:#c9a03d;border:none;padding:12px 28px;border-radius:40px;font-weight:600;color:white;cursor:pointer;transition:0.2s;}
        button:hover{background:#b0882a;transform:translateY(-1px);}
        .btn-secondary{background:#eaddc5;color:#5c4f3a;}
        .product-selector{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:16px;max-height:500px;overflow-y:auto;}
        .ps-card{background:#fffdf9;border:1px solid #f0e6d6;border-radius:24px;padding:16px;text-align:center;cursor:pointer;transition:0.2s;}
        .ps-card:hover{border-color:#c9a03d;transform:translateY(-3px);}
        .ps-card img{width:100%;height:100px;object-fit:contain;margin-bottom:10px;}
        .order-group{background:#fffdf9;border-radius:24px;margin-bottom:24px;padding:20px;border:1px solid #f0e6d6;}
        #toast{position:fixed;bottom:30px;right:30px;background:#2c2418;color:#c9a03d;padding:12px 24px;border-radius:40px;z-index:2000;opacity:0;transition:opacity 0.3s;}
        #toast.show{opacity:1;}
        @media(max-width:768px){
            .sidebar{width:80px;padding:20px 10px;}
            .sidebar .logo{font-size:0;}
            .sidebar .logo:before{content:"A";font-size:24px;display:block;text-align:center;}
            .nav-item span{display:none;}
            .main{margin-left:80px;padding:20px;}
            .stats-grid{grid-template-columns:1fr 1fr;gap:12px;}
        }
    </style>
</head>
<body>
<div class="admin-wrapper">
    <div class="sidebar">
        <div class="logo">AURELUX</div>
        <div class="nav-item active" onclick="showTab('dashboard')"><i class="fas fa-chart-line"></i><span>Dashboard</span></div>
        <div class="nav-item" onclick="showTab('products')"><i class="fas fa-tshirt"></i><span>Products</span></div>
        <div class="nav-item" onclick="showTab('orders')"><i class="fas fa-shopping-bag"></i><span>Orders</span></div>
        <div class="nav-item" onclick="showTab('users')"><i class="fas fa-users"></i><span>Users</span></div>
        <div class="nav-item logout" onclick="window.location.href='admin.php?logout=1'"><i class="fas fa-sign-out-alt"></i><span>Exit</span></div>
    </div>
    <div class="main">
        <!-- Dashboard Tab -->
        <div id="dashboard" class="tab-content active">
            <div class="stats-grid">
                <div class="stat-card"><h4>Total Revenue</h4><div class="value">$<?php echo number_format($total_rev,2); ?></div></div>
                <div class="stat-card"><h4>Customers</h4><div class="value"><?php echo $total_users; ?></div></div>
                <div class="stat-card"><h4>Pending Orders</h4><div class="value"><?php echo $pending_orders; ?></div></div>
                <div class="stat-card"><h4>Low Stock</h4><div class="value"><?php echo $low_stock; ?></div></div>
            </div>
            <div class="chart-card">
                <h2 style="margin-bottom:20px;">📊 Last 7 Days Sales</h2>
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
        
        <!-- Products Tab -->
        <div id="products" class="tab-content">
            <div class="card"><h2><i class="fas fa-plus-circle"></i> Add / Edit Product</h2>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="product_id" id="p_id">
                    <div class="form-grid">
                        <input type="text" name="title" id="p_title" placeholder="Product name" required>
                        <input type="number" step="0.01" name="price" id="p_price" placeholder="Price ($)" required>
                        <input type="text" name="category" id="p_cat" placeholder="Category">
                        <input type="text" name="brand" id="p_brand" placeholder="Brand">
                        <input type="text" name="ram" id="p_ram" placeholder="Size (S/M/L)">
                        <input type="text" name="storage" id="p_storage" placeholder="Color">
                        <input type="text" name="processor" id="p_proc" placeholder="Material">
                        <input type="number" name="stock_quantity" id="p_stock" placeholder="Stock" required>
                    </div>
                    <textarea name="description" id="p_desc" rows="3" placeholder="Description"></textarea>
                    <div style="display:flex; gap:15px; margin:20px 0;">
                        <input type="text" name="image_url" id="p_img" placeholder="Image URL">
                        <input type="file" name="image_file" style="background:transparent;">
                    </div>
                    <button type="submit" name="save_product">Save Product</button>
                    <button type="button" onclick="clearProductForm()" class="btn-secondary">Clear</button>
                </form>
            </div>
            <div class="card"><h2><i class="fas fa-boxes"></i> All Products</h2>
                <div class="product-selector" id="productGrid">
                    <?php foreach($products_array as $p): ?>
                    <div class="ps-card" onclick='editProduct(<?php echo htmlspecialchars(json_encode($p), ENT_QUOTES); ?>)'>
                        <img src="<?php echo htmlspecialchars($p['image']); ?>">
                        <strong><?php echo htmlspecialchars($p['title']); ?></strong>
                        <div>$<?php echo $p['price']; ?></div>
                        <div style="margin-top:8px;"><button type="button" onclick="event.stopPropagation(); window.location.href='admin.php?del_prod=<?php echo $p['id']; ?>'" style="background:#b05e3a; padding:4px 12px;">Delete</button></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Orders Tab -->
        <div id="orders" class="tab-content">
            <div class="card"><h2><i class="fas fa-truck"></i> Order Management</h2>
                <?php if(count($grouped_orders)>0): foreach($grouped_orders as $ref=>$order): ?>
                <div class="order-group">
                    <div style="display:flex; justify-content:space-between; margin-bottom:15px;">
                        <div><strong>Order #<?php echo $ref; ?></strong><br><small><?php echo date('d M Y, H:i',strtotime($order['order_date'])); ?></small></div>
                        <div><span style="background:#f0ede8; padding:4px 12px; border-radius:40px;"><?php echo $order['payment_method']; ?></span></div>
                    </div>
                    <?php foreach($order['items'] as $item): ?>
                    <div style="display:flex; align-items:center; gap:15px; padding:12px 0; border-bottom:1px solid #f0e6d6;">
                        <img src="<?php echo $item['image']; ?>" style="width:50px; height:50px; object-fit:contain;">
                        <div style="flex:1"><?php echo htmlspecialchars($item['title']); ?></div>
                        <div>$<?php echo number_format($item['price'],2); ?></div>
                        <div><form method="POST" style="display:flex; gap:8px;"><input type="hidden" name="single_order_id" value="<?php echo $item['id']; ?>"><select name="single_status" style="width:130px;"><option value="Processing" <?php echo $item['status']=='Processing'?'selected':''; ?>>Processing</option><option value="Shipped" <?php echo $item['status']=='Shipped'?'selected':''; ?>>Shipped</option><option value="Delivered" <?php echo $item['status']=='Delivered'?'selected':''; ?>>Delivered</option><option value="Cancelled" <?php echo $item['status']=='Cancelled'?'selected':''; ?>>Cancelled</option></select><button type="submit" name="update_single_status">Update</button></form></div>
                    </div>
                    <?php endforeach; ?>
                    <div style="margin-top:15px; text-align:right; font-weight:bold;">Total: $<?php echo number_format($order['total_amount'],2); ?></div>
                    <form method="POST" style="margin-top:15px; display:flex; gap:10px; justify-content:flex-end;"><input type="hidden" name="order_id_ref" value="<?php echo $ref; ?>"><select name="new_status"><option value="Processing">Processing</option><option value="Shipped">Shipped</option><option value="Delivered">Delivered</option><option value="Cancelled">Cancelled</option></select><button type="submit" name="update_status">Update All Items</button></form>
                </div>
                <?php endforeach; else: echo "<p>No orders yet.</p>"; endif; ?>
            </div>
        </div>
        
        <!-- Users Tab -->
              <div id="users" class="tab-content">
            <div class="card"><h2><i class="fas fa-id-card"></i> Customer Directory</h2>
                <?php foreach($users_array as $u): ?>
                <div style="background:#fffdf9; border-radius:24px; padding:20px; margin-bottom:20px; border:1px solid #f0e6d6;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <div><strong style="font-size:18px;"><?php echo htmlspecialchars($u['first_name'].' '.$u['last_name']); ?></strong><br><?php echo $u['email']; ?> | <?php echo $u['mobile']; ?></div>
                        <div><span style="background:#f0ede8; padding:4px 12px; border-radius:40px;"><?php echo $u['total_orders']; ?> orders</span> | $<?php echo number_format($u['total_spent'],2); ?></div>
                    </div>
                    <?php if(!empty($u['orders_list'])): ?>
                    <details style="margin-top:15px;"><summary style="cursor:pointer; color:#c9a03d;">📦 View order history</summary><div style="margin-top:12px;"><?php foreach($u['orders_list'] as $ord): ?><div style="display:flex; gap:10px; padding:8px 0; border-bottom:1px solid #f0e6d6;"><img src="<?php echo $ord['product_image']?:'https://placehold.co/40x40'; ?>" style="width:40px; height:40px; object-fit:contain;"><div style="flex:1"><?php echo htmlspecialchars($ord['product_title']); ?></div><div>$<?php echo number_format($ord['price'],2); ?></div><div><?php echo $ord['status']; ?></div></div><?php endforeach; ?></div></details>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<div id="toast"></div>

<script>
    // Tab switching
    function showTab(tabName){
        document.querySelectorAll('.tab-content').forEach(t=>t.classList.remove('active'));
        document.querySelectorAll('.nav-item').forEach(n=>n.classList.remove('active'));
        document.getElementById(tabName).classList.add('active');
        event.currentTarget.classList.add('active');
        localStorage.setItem('adminTab',tabName);
    }
    const savedTab=localStorage.getItem('adminTab');
    if(savedTab && document.getElementById(savedTab)){
        document.querySelectorAll('.tab-content').forEach(t=>t.classList.remove('active'));
        document.querySelectorAll('.nav-item').forEach(n=>n.classList.remove('active'));
        document.getElementById(savedTab).classList.add('active');
        document.querySelector(`.nav-item[onclick="showTab('${savedTab}')"]`).classList.add('active');
    }
    
    // Live Chart with Auto-Refresh
    let revenueChart;
    
    function loadChartData() {
        fetch('admin_data.php')
            .then(response => response.json())
            .then(data => {
                if(revenueChart) {
                    revenueChart.data.labels = data.dates;
                    revenueChart.data.datasets[0].data = data.totals;
                    revenueChart.update();
                } else {
                    const ctx = document.getElementById('revenueChart').getContext('2d');
                    revenueChart = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: data.dates,
                            datasets: [{
                                label: 'Sales ($)',
                                data: data.totals,
                                borderColor: '#c9a03d',
                                backgroundColor: 'rgba(201,160,61,0.05)',
                                borderWidth: 3,
                                pointBackgroundColor: '#c9a03d',
                                pointRadius: 4,
                                fill: true,
                                tension: 0.3
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: true,
                            plugins: { legend: { labels: { color: '#5c4f3a' } } },
                            scales: { 
                                y: { grid: { color: '#f0e6d6' }, ticks: { color: '#5c4f3a' } },
                                x: { ticks: { color: '#5c4f3a' } }
                            }
                        }
                    });
                }
            })
            .catch(error => console.error('Error loading chart data:', error));
    }
    
    // Initial load
    loadChartData();
    // Refresh every 30 seconds
    setInterval(loadChartData, 30000);
    
    // Product form helpers
    function editProduct(p){
        showTab('products');
        document.getElementById('p_id').value=p.id;
        document.getElementById('p_title').value=p.title;
        document.getElementById('p_price').value=p.price;
        document.getElementById('p_cat').value=p.category;
        document.getElementById('p_brand').value=p.brand;
        document.getElementById('p_ram').value=p.ram;
        document.getElementById('p_storage').value=p.storage;
        document.getElementById('p_proc').value=p.processor;
        document.getElementById('p_stock').value=p.stock_quantity;
        document.getElementById('p_img').value=p.image;
        document.getElementById('p_desc').value=p.description;
        window.scrollTo({top:0,behavior:'smooth'});
    }
    function clearProductForm(){
        document.getElementById('p_id').value='';
        document.getElementById('p_title').value='';
        document.getElementById('p_price').value='';
        document.getElementById('p_cat').value='';
        document.getElementById('p_brand').value='';
        document.getElementById('p_ram').value='';
        document.getElementById('p_storage').value='';
        document.getElementById('p_proc').value='';
        document.getElementById('p_stock').value='';
        document.getElementById('p_img').value='';
        document.getElementById('p_desc').value='';
    }
    function showToast(msg){
        const toast=document.getElementById('toast');
        toast.innerText=msg;
        toast.classList.add('show');
        setTimeout(()=>toast.classList.remove('show'),3000);
    }
    <?php if(isset($_SESSION['msg'])): ?>
        showToast("<?php echo $_SESSION['msg']; ?>");
        <?php unset($_SESSION['msg']); ?>
    <?php endif; ?>
</script>
</body>
</html>
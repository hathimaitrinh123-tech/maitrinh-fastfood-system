<?php
require 'config/db.php';

// Xử lý thêm vào giỏ hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $pid = (int)$_POST['product_id'];
    $qty = max(1, (int)$_POST['quantity']);
    
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    if (isset($_SESSION['cart'][$pid])) {
        $_SESSION['cart'][$pid] += $qty;
    } else {
        $_SESSION['cart'][$pid] = $qty;
    }
    header("Location: index.php?added=1");
    exit;
}

// Lấy danh mục
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

// Lọc sản phẩm theo danh mục & từ khóa tìm kiếm
$cat_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$sql = "SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE 1=1";
$params = [];

if ($cat_id > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $cat_id;
}
if ($search !== '') {
    $sql .= " AND p.name LIKE ?";
    $params[] = "%$search%";
}
$sql .= " ORDER BY p.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$cart_count = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MaiTrinh - Hệ Thống Đặt Đồ Ăn Nhanh</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 text-gray-800">

    <!-- Navbar -->
    <nav class="bg-red-600 text-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 py-3 flex flex-wrap justify-between items-center gap-3">
            <a href="index.php" class="text-2xl font-extrabold tracking-wide flex items-center gap-2">
                <i class="fa-solid fa-burger text-yellow-300"></i> MaiTrinh
            </a>
            <div class="flex flex-wrap items-center gap-4 md:gap-5 text-sm md:text-base font-medium">
                <a href="index.php" class="hover:text-yellow-300 whitespace-nowrap">Thực đơn</a>
                <a href="track_order.php" class="hover:text-yellow-300 whitespace-nowrap"><i class="fa-solid fa-truck-fast"></i> Theo dõi đơn</a>
                <?php if (!empty($_SESSION['customer_id'])): ?>
                    <span class="text-yellow-200 text-sm whitespace-nowrap">
                        <i class="fa-solid fa-user-check mr-1"></i>
                        Xin chào, <strong><?= htmlspecialchars($_SESSION['customer_name'] ?? 'Khách hàng') ?></strong>
                    </span>
                    <a href="logout.php" class="text-red-100 hover:text-yellow-300 text-sm whitespace-nowrap">
                        <i class="fa-solid fa-right-from-bracket"></i> Đăng xuất
                    </a>
                <?php else: ?>
                    <a href="login.php" class="hover:text-yellow-300 whitespace-nowrap">
                        <i class="fa-solid fa-right-to-bracket"></i> Đăng nhập
                    </a>
                    <a href="register.php" class="bg-white/15 hover:bg-white/25 text-white px-3 py-1.5 rounded-lg text-sm whitespace-nowrap transition">
                        Đăng ký
                    </a>
                <?php endif; ?>
                <a href="cart.php" class="bg-yellow-400 text-red-900 px-4 py-2 rounded-full font-bold hover:bg-yellow-300 transition flex items-center gap-2 whitespace-nowrap">
                    <i class="fa-solid fa-cart-shopping"></i> Giỏ hàng 
                    <span class="bg-red-600 text-white text-xs px-2 py-0.5 rounded-full"><?= $cart_count ?></span>
                </a>
                <a href="admin/login.php" class="text-red-200 hover:text-white text-sm whitespace-nowrap"><i class="fa-solid fa-user-shield"></i> Quản trị</a>
            </div>
        </div>
    </nav>

    <!-- Banner Giới thiệu -->
    <header class="bg-gradient-to-r from-red-700 via-red-600 to-orange-500 text-white py-12 px-4">
        <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-between gap-8">
            <div class="md:w-1/2 space-y-4">
                <span class="bg-yellow-400 text-red-900 text-xs font-bold px-3 py-1 rounded-full uppercase">Giao siêu tốc 30 phút</span>
                <h1 class="text-4xl md:text-5xl font-extrabold leading-tight">Ngon Giòn Từng Miếng, Nóng Hổi Tận Tay!</h1>
                <p class="text-red-100 text-lg">Thưởng thức Burger bò nướng, Pizza phô mai ngập tràn và Gà rán giòn rụm chuẩn vị ngay tại nhà.</p>
                <a href="#menu" class="inline-block bg-yellow-400 text-red-900 font-bold px-6 py-3 rounded-lg shadow-md hover:bg-yellow-300 transition">Đặt món ngay</a>
            </div>
            <div class="md:w-5/12">
                <img src="https://images.unsplash.com/photo-1550547660-d9450f859349?w=700" alt="FastFood Banner" class="rounded-2xl shadow-2xl border-4 border-white/20">
            </div>
        </div>
    </header>

    <!-- Thông báo thêm giỏ hàng -->
    <?php if (isset($_GET['added'])): ?>
        <div class="max-w-7xl mx-auto mt-4 px-4">
            <div class="bg-green-100 border border-green-400 text-green-800 px-4 py-3 rounded-lg flex justify-between items-center">
                <span><i class="fa-solid fa-circle-check mr-2"></i> Đã thêm món ăn vào giỏ hàng thành công!</span>
                <a href="cart.php" class="font-bold underline">Xem giỏ hàng &rarr;</a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Khu vực Thực đơn -->
    <main id="menu" class="max-w-7xl mx-auto px-4 py-10">
        <!-- Tìm kiếm & Bộ lọc danh mục -->
        <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-8">
            <div class="flex flex-wrap gap-2">
                <a href="index.php" class="px-4 py-2 rounded-full font-semibold text-sm <?= $cat_id == 0 ? 'bg-red-600 text-white' : 'bg-white text-gray-700 border hover:bg-gray-100' ?>">Tất cả</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="index.php?category=<?= $cat['id'] ?>" class="px-4 py-2 rounded-full font-semibold text-sm <?= $cat_id == $cat['id'] ? 'bg-red-600 text-white' : 'bg-white text-gray-700 border hover:bg-gray-100' ?>">
                        <?= htmlspecialchars($cat['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <form method="GET" class="flex w-full md:w-80">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Tìm kiếm món ăn..." class="w-full px-4 py-2 border rounded-l-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-r-lg hover:bg-red-700"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>
        </div>

        <!-- Danh sách món ăn -->
        <?php if (empty($products)): ?>
            <p class="text-center text-gray-500 py-12 text-lg">Không tìm thấy món ăn nào phù hợp.</p>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($products as $p): ?>
                    <div class="bg-white rounded-xl shadow-md overflow-hidden hover:shadow-xl transition flex flex-col">
                        <a href="product_detail.php?id=<?= $p['id'] ?>" class="block relative h-52 overflow-hidden">
                            <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" class="w-full h-full object-cover hover:scale-105 transition duration-300">
                            <span class="absolute top-3 left-3 bg-black/70 text-white text-xs px-2.5 py-1 rounded-md"><?= htmlspecialchars($p['category_name']) ?></span>
                        </a>
                        <div class="p-5 flex-1 flex flex-col justify-between">
                            <div>
                                <a href="product_detail.php?id=<?= $p['id'] ?>" class="text-lg font-bold text-gray-900 hover:text-red-600"><?= htmlspecialchars($p['name']) ?></a>
                                <p class="text-gray-500 text-sm mt-1 line-clamp-2"><?= htmlspecialchars($p['description']) ?></p>
                            </div>
                            <div class="mt-4 pt-4 border-t flex items-center justify-between">
                                <div>
                                    <span class="text-xl font-extrabold text-red-600"><?= formatVND($p['price']) ?></span>
                                    <p class="text-xs text-gray-400">Còn lại: <?= $p['stock'] ?> phần</p>
                                </div>
                                <?php if ($p['stock'] > 0): ?>
                                    <form method="POST">
                                        <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" name="add_to_cart" class="bg-red-600 text-white px-4 py-2 rounded-lg font-semibold text-sm hover:bg-red-700 transition">
                                            <i class="fa-solid fa-plus mr-1"></i> Thêm
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-xs font-bold text-gray-400 bg-gray-100 px-3 py-2 rounded">Hết hàng</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <footer class="bg-gray-900 text-gray-400 text-center py-6 mt-12">
        <p>&copy; 2026 Hệ Thống Quản Lý Bán Hàng & Giao Đồ Ăn Nhanh MaiTrinh.</p>
    </footer>
</body>
</html>
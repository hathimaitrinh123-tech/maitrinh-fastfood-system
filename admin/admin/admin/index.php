<?php
require '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

// Thống kê tổng quan
$total_revenue = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status = 'Giao hàng thành công'")->fetchColumn();
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_customers = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();

// Dữ liệu biểu đồ doanh thu theo ngày
$chart_stmt = $pdo->query("SELECT DATE(created_at) as order_date, SUM(total_amount) as revenue 
                           FROM orders WHERE status != 'Đã hủy' 
                           GROUP BY DATE(created_at) ORDER BY order_date ASC LIMIT 7");
$dates = [];
$revenues = [];
foreach ($chart_stmt->fetchAll() as $row) {
    $dates[] = date('d/m', strtotime($row['order_date']));
    $revenues[] = (int)$row['revenue'];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - MaiTrinh</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 flex min-h-screen">
    <!-- Sidebar -->
    <aside class="w-64 bg-gray-900 text-white flex flex-col">
        <div class="p-5 text-xl font-extrabold text-yellow-400 border-b border-gray-800">MaiTrinh ADMIN</div>
        <nav class="flex-1 p-4 space-y-2 text-sm">
            <a href="index.php" class="block px-4 py-2.5 rounded bg-red-600 font-bold"><i class="fa-solid fa-chart-line mr-2"></i> Dashboard</a>
            <a href="orders.php" class="block px-4 py-2.5 rounded hover:bg-gray-800"><i class="fa-solid fa-receipt mr-2"></i> Quản lý Đơn hàng</a>
            <a href="products.php" class="block px-4 py-2.5 rounded hover:bg-gray-800"><i class="fa-solid fa-burger mr-2"></i> Quản lý Món ăn</a>
            <a href="categories.php" class="block px-4 py-2.5 rounded hover:bg-gray-800"><i class="fa-solid fa-list mr-2"></i> Quản lý Danh mục</a>
            <a href="shippers.php" class="block px-4 py-2.5 rounded hover:bg-gray-800"><i class="fa-solid fa-motorcycle mr-2"></i> Quản lý Shipper</a>
            <a href="customers.php" class="block px-4 py-2.5 rounded hover:bg-gray-800"><i class="fa-solid fa-users mr-2"></i> Quản lý Khách hàng</a>
        </nav>
        <div class="p-4 border-t border-gray-800">
            <a href="logout.php" class="text-red-400 hover:text-red-300 text-sm"><i class="fa-solid fa-right-from-bracket mr-1"></i> Đăng xuất</a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-8">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-2xl font-bold text-gray-800">Tổng quan hoạt động kinh doanh</h1>
            <a href="../index.php" target="_blank" class="text-sm bg-white px-4 py-2 rounded shadow hover:bg-gray-50">Xem trang khách hàng &rarr;</a>
        </div>

        <!-- Thẻ thống kê -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white p-6 rounded-xl shadow border-l-4 border-green-500">
                <p class="text-sm text-gray-500">Doanh thu thành công</p>
                <p class="text-2xl font-extrabold text-gray-900 mt-1"><?= formatVND($total_revenue) ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow border-l-4 border-blue-500">
                <p class="text-sm text-gray-500">Tổng số đơn hàng</p>
                <p class="text-2xl font-extrabold text-gray-900 mt-1"><?= $total_orders ?> đơn</p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow border-l-4 border-yellow-500">
                <p class="text-sm text-gray-500">Món ăn đang bán</p>
                <p class="text-2xl font-extrabold text-gray-900 mt-1"><?= $total_products ?> món</p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow border-l-4 border-purple-500">
                <p class="text-sm text-gray-500">Khách hàng</p>
                <p class="text-2xl font-extrabold text-gray-900 mt-1"><?= $total_customers ?> người</p>
            </div>
        </div>

        <!-- Biểu đồ doanh thu -->
        <div class="bg-white p-6 rounded-xl shadow">
            <h2 class="text-lg font-bold mb-4">Biểu đồ doanh thu theo ngày (VNĐ)</h2>
            <canvas id="revenueChart" height="100"></canvas>
        </div>
    </main>

    <script>
        const ctx = document.getElementById('revenueChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($dates) ?>,
                datasets: [{
                    label: 'Doanh thu (VNĐ)',
                    data: <?= json_encode($revenues) ?>,
                    backgroundColor: 'rgba(220, 38, 38, 0.8)',
                    borderRadius: 6
                }]
            }
        });
    </script>
</body>
</html>
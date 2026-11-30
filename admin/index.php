<?php
require '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

// Khoảng ngày lọc (mặc định 30 ngày gần nhất đến hôm nay)
$from_date = (isset($_GET['from_date']) && $_GET['from_date'] !== '')
    ? $_GET['from_date']
    : date('Y-m-d', strtotime('-30 days'));

$to_date = (isset($_GET['to_date']) && $_GET['to_date'] !== '')
    ? $_GET['to_date']
    : date('Y-m-d');

// Đảm bảo from_date <= to_date nếu người dùng chọn ngược
if ($from_date > $to_date) {
    $temp = $from_date;
    $from_date = $to_date;
    $to_date = $temp;
}

// Doanh thu thành công theo khoảng ngày
$stmt_rev = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) 
                         FROM orders 
                         WHERE status = 'Giao hàng thành công' 
                           AND DATE(created_at) BETWEEN ? AND ?");
$stmt_rev->execute([$from_date, $to_date]);
$total_revenue = (float)$stmt_rev->fetchColumn();

// Tổng số đơn hàng theo khoảng ngày
$stmt_ord = $pdo->prepare("SELECT COUNT(*) 
                         FROM orders 
                         WHERE DATE(created_at) BETWEEN ? AND ?");
$stmt_ord->execute([$from_date, $to_date]);
$total_orders = (int)$stmt_ord->fetchColumn();

// Tổng món ăn & tổng khách hàng hiện tại
$total_products = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_customers = (int)$pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();

// Dữ liệu biểu đồ doanh thu theo ngày (loại trừ đơn đã hủy)
$chart_stmt = $pdo->prepare("SELECT DATE(created_at) AS order_date, SUM(total_amount) AS revenue 
                             FROM orders 
                             WHERE status != 'Đã hủy' 
                               AND DATE(created_at) BETWEEN ? AND ? 
                             GROUP BY DATE(created_at) 
                             ORDER BY order_date ASC");
$chart_stmt->execute([$from_date, $to_date]);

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MaiTrinh</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 flex min-h-screen">
    <!-- Sidebar -->
    <aside class="w-64 bg-gray-900 text-white flex flex-col shrink-0">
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
    <main class="flex-1 p-6 md:p-8">
        <div class="flex flex-wrap justify-between items-center gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Tổng quan hoạt động kinh doanh</h1>
                <p class="text-xs text-gray-500 mt-1">
                    Đang hiển thị số liệu từ <strong><?= date('d/m/Y', strtotime($from_date)) ?></strong> đến <strong><?= date('d/m/Y', strtotime($to_date)) ?></strong>
                </p>
            </div>
            <a href="../index.php" target="_blank" class="text-sm bg-white px-4 py-2 rounded shadow hover:bg-gray-50">Xem trang khách hàng &rarr;</a>
        </div>

        <!-- Form lọc khoảng ngày -->
        <form method="GET" class="bg-white p-4 rounded-xl shadow mb-6 flex flex-wrap items-end gap-4">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Từ ngày</label>
                <input type="date" name="from_date" value="<?= htmlspecialchars($from_date) ?>" class="border rounded-lg px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Đến ngày</label>
                <input type="date" name="to_date" value="<?= htmlspecialchars($to_date) ?>" class="border rounded-lg px-3 py-1.5 text-sm">
            </div>
            <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-red-700 transition">
                <i class="fa-solid fa-filter mr-1"></i> Lọc thống kê
            </button>
            <a href="index.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gray-300 transition">
                Đặt lại
            </a>
        </form>

        <!-- Thẻ thống kê -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white p-6 rounded-xl shadow border-l-4 border-green-500">
                <p class="text-sm text-gray-500">Doanh thu thành công</p>
                <p class="text-2xl font-extrabold text-gray-900 mt-1"><?= formatVND($total_revenue) ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow border-l-4 border-blue-500">
                <p class="text-sm text-gray-500">Số đơn hàng (trong khoảng ngày)</p>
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
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>
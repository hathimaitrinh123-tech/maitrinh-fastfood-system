<?php
require '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

$customers = $pdo->query("SELECT c.*, COUNT(o.id) AS total_orders, COALESCE(SUM(o.total_amount),0) AS total_spent 
                          FROM customers c LEFT JOIN orders o ON c.id = o.customer_id 
                          GROUP BY c.id ORDER BY total_spent DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head><meta charset="UTF-8"><title>Quản lý Khách hàng</title><script src="https://cdn.tailwindcss.com"></script></head>
<body class="bg-gray-100 p-8">
    <div class="max-w-5xl mx-auto">
        <div class="flex justify-between mb-6"><h1 class="text-2xl font-bold">Danh sách Khách hàng</h1><a href="index.php" class="bg-gray-800 text-white px-4 py-2 rounded">&larr; Dashboard</a></div>
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-800 text-white"><tr><th class="p-3">Họ tên</th><th class="p-3">Số điện thoại</th><th class="p-3">Địa chỉ</th><th class="p-3">Số đơn đã đặt</th><th class="p-3">Tổng chi tiêu</th></tr></thead>
                <tbody class="divide-y">
                    <?php foreach ($customers as $c): ?>
                        <tr>
                            <td class="p-3 font-bold"><?= htmlspecialchars($c['full_name']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($c['phone']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($c['address']) ?></td>
                            <td class="p-3"><?= $c['total_orders'] ?> đơn</td>
                            <td class="p-3 font-bold text-red-600"><?= formatVND($c['total_spent']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
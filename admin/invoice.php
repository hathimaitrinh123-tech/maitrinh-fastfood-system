<?php
require '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Lấy thông tin đơn hàng và shipper (nếu đã phân công)
$stmt = $pdo->prepare("SELECT o.*, s.full_name AS shipper_name, s.phone AS shipper_phone, s.license_plate 
                       FROM orders o 
                       LEFT JOIN shippers s ON o.shipper_id = s.id 
                       WHERE o.id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    die("Không tìm thấy đơn hàng.");
}

// Lấy danh sách món ăn chi tiết của đơn hàng
$stmt_items = $pdo->prepare("SELECT od.*, p.name AS product_name 
                           FROM order_details od 
                           JOIN products p ON od.product_id = p.id 
                           WHERE od.order_id = ?");
$stmt_items->execute([$order_id]);
$items = $stmt_items->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hóa đơn <?= htmlspecialchars($order['order_code']) ?> - MaiTrinh</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; }
            .invoice-box { box-shadow: none !important; border: none !important; }
        }
    </style>
</head>
<body class="bg-gray-100 p-4 md:p-8 text-gray-800">
    <div class="invoice-box max-w-3xl mx-auto bg-white p-6 md:p-10 rounded-2xl shadow border border-gray-200">
        <!-- Thanh thao tác (ẩn khi in) -->
        <div class="flex flex-wrap justify-between items-center gap-3 border-b pb-4 mb-6 no-print">
            <a href="orders.php" class="text-red-600 font-semibold hover:underline">&larr; Quay lại danh sách đơn hàng</a>
            <button onclick="window.print()" class="bg-blue-600 text-white px-5 py-2 rounded-lg font-bold hover:bg-blue-700 transition">
                In hóa đơn / Lưu PDF
            </button>
        </div>

        <!-- Phần đầu hóa đơn -->
        <div class="flex flex-col sm:flex-row justify-between items-start gap-4 border-b pb-6 mb-6">
            <div>
                <h1 class="text-2xl font-extrabold text-red-600 tracking-wide">MaiTrinh FASTFOOD</h1>
                <p class="text-sm text-gray-500 mt-1">Hóa đơn bán hàng & giao đồ ăn nhanh</p>
            </div>
            <div class="sm:text-right text-sm">
                <p>Mã đơn hàng: <strong class="text-lg text-gray-900"><?= htmlspecialchars($order['order_code']) ?></strong></p>
                <p class="text-gray-500">Ngày đặt: <?= htmlspecialchars($order['created_at']) ?></p>
                <p class="mt-1.5">
                    <span class="px-3 py-1 rounded-full bg-yellow-100 text-yellow-900 font-bold text-xs">
                        <?= htmlspecialchars($order['status']) ?>
                    </span>
                </p>
            </div>
        </div>

        <!-- Thông tin khách hàng & giao hàng -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm mb-6 bg-gray-50 p-4 rounded-xl border border-gray-100">
            <div>
                <p class="font-bold text-gray-900 mb-1.5">Thông tin khách hàng</p>
                <p>Họ tên: <strong><?= htmlspecialchars($order['customer_name']) ?></strong></p>
                <p>Số điện thoại: <?= htmlspecialchars($order['customer_phone']) ?></p>
                <p>Địa chỉ nhận: <?= htmlspecialchars($order['shipping_address']) ?></p>
                <p>Thanh toán: <strong><?= htmlspecialchars($order['payment_method']) ?></strong></p>
            </div>
            <div>
                <p class="font-bold text-gray-900 mb-1.5">Thông tin nhân viên giao hàng</p>
                <?php if (!empty($order['shipper_name'])): ?>
                    <p>Shipper: <strong><?= htmlspecialchars($order['shipper_name']) ?></strong></p>
                    <p>Điện thoại: <?= htmlspecialchars($order['shipper_phone']) ?></p>
                    <p>Biển số xe: <?= htmlspecialchars($order['license_plate']) ?></p>
                <?php else: ?>
                    <p class="text-gray-500 italic">Chưa phân công nhân viên giao hàng</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bảng chi tiết món ăn -->
        <div class="overflow-x-auto mb-6">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b-2 border-gray-800 text-gray-900">
                        <th class="py-2.5">Món ăn</th>
                        <th class="py-2.5 text-center">Số lượng</th>
                        <th class="py-2.5 text-right">Đơn giá</th>
                        <th class="py-2.5 text-right">Thành tiền</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="4" class="py-4 text-center text-gray-500">Không có dữ liệu chi tiết món ăn cho đơn này.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td class="py-3 font-semibold text-gray-900"><?= htmlspecialchars($it['product_name']) ?></td>
                                <td class="py-3 text-center"><?= (int)$it['quantity'] ?></td>
                                <td class="py-3 text-right"><?= formatVND($it['price']) ?></td>
                                <td class="py-3 text-right font-bold"><?= formatVND($it['price'] * $it['quantity']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Tổng cộng -->
        <div class="flex justify-end border-t-2 border-gray-800 pt-4">
            <div class="text-right">
                <span class="text-gray-600 font-semibold mr-3">Tổng thanh toán:</span>
                <span class="text-2xl font-extrabold text-red-600"><?= formatVND($order['total_amount']) ?></span>
            </div>
        </div>

        <p class="text-center text-xs text-gray-400 mt-8">Cảm ơn quý khách đã đặt hàng tại MaiTrinh!</p>
    </div>
</body>
</html>
<?php
require 'config/db.php';

$keyword = isset($_GET['code']) ? trim($_GET['code']) : '';
$orders = [];

if ($keyword !== '') {
    $stmt = $pdo->prepare("SELECT o.*, s.full_name AS shipper_name, s.phone AS shipper_phone, s.license_plate 
                           FROM orders o 
                           LEFT JOIN shippers s ON o.shipper_id = s.id 
                           WHERE o.order_code = ? OR o.customer_phone = ? 
                           ORDER BY o.created_at DESC");
    $stmt->execute([$keyword, $keyword]);
    $orders = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Theo dõi đơn hàng - MaiTrinh</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 py-10">
        <a href="index.php" class="text-red-600 font-semibold hover:underline mb-6 inline-block">&larr; Về trang chủ</a>
        <div class="bg-white p-6 rounded-2xl shadow mb-8">
            <h1 class="text-2xl font-bold mb-4">Tra cứu & Theo dõi trạng thái đơn hàng</h1>
            <form method="GET" class="flex gap-3">
                <input type="text" name="code" value="<?= htmlspecialchars($keyword) ?>" required placeholder="Nhập Mã đơn hàng (VD: DH202601) hoặc Số điện thoại..." class="flex-1 border rounded-lg px-4 py-2.5">
                <button type="submit" class="bg-red-600 text-white px-6 py-2.5 rounded-lg font-bold hover:bg-red-700">Tra cứu</button>
            </form>
        </div>

        <?php if ($keyword !== '' && empty($orders)): ?>
            <p class="text-center text-gray-500">Không tìm thấy đơn hàng nào khớp với thông tin vừa nhập.</p>
        <?php endif; ?>

        <?php foreach ($orders as $o): ?>
            <div class="bg-white p-6 rounded-2xl shadow mb-6 border-l-4 border-red-600">
                <div class="flex flex-wrap justify-between items-center border-b pb-3 mb-4">
                    <div>
                        <span class="text-sm text-gray-500">Mã đơn:</span>
                        <strong class="text-lg text-red-600"><?= htmlspecialchars($o['order_code']) ?></strong>
                        <span class="text-xs text-gray-400 ml-2">(<?= $o['created_at'] ?>)</span>
                    </div>
                    <span class="px-3 py-1 rounded-full text-sm font-bold bg-yellow-100 text-yellow-800">
                        <?= htmlspecialchars($o['status']) ?>
                    </span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div>
                        <p><strong>Người nhận:</strong> <?= htmlspecialchars($o['customer_name']) ?> - <?= htmlspecialchars($o['customer_phone']) ?></p>
                        <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($o['shipping_address']) ?></p>
                        <p><strong>Thanh toán:</strong> <?= htmlspecialchars($o['payment_method']) ?> (<strong><?= formatVND($o['total_amount']) ?></strong>)</p>
                    </div>
                    <div class="bg-gray-50 p-3 rounded-lg">
                        <p class="font-bold text-gray-700 mb-1">Thông tin nhân viên giao hàng:</p>
                        <?php if ($o['shipper_name']): ?>
                            <p>Shipper: <strong><?= htmlspecialchars($o['shipper_name']) ?></strong></p>
                            <p>SĐT: <?= htmlspecialchars($o['shipper_phone']) ?> | Biển số: <?= htmlspecialchars($o['license_plate']) ?></p>
                        <?php else: ?>
                            <p class="text-gray-500 italic">Đang chờ điều phối nhân viên giao hàng...</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
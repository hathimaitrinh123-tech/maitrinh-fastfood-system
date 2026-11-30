<?php
require '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }
// Xóa đơn hàng theo ID
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$del_id]);
    header("Location: orders.php?deleted=1");
    exit;
}
// Cập nhật trạng thái đơn hàng & Phân công Shipper
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    $order_id = (int)$_POST['order_id'];
    $status = $_POST['status'];
    $shipper_id = !empty($_POST['shipper_id']) ? (int)$_POST['shipper_id'] : null;

    $stmt = $pdo->prepare("UPDATE orders SET status = ?, shipper_id = ? WHERE id = ?");
    $stmt->execute([$status, $shipper_id, $order_id]);

    // Cập nhật trạng thái shipper tự động
    if ($shipper_id) {
        $shipper_status = ($status === 'Đang giao hàng') ? 'Đang giao hàng' : 'Sẵn sàng';
        $pdo->prepare("UPDATE shippers SET status = ? WHERE id = ?")->execute([$shipper_status, $shipper_id]);
    }
    header("Location: orders.php?updated=1");
    exit;
}

$orders = $pdo->query("SELECT o.*, s.full_name AS shipper_name FROM orders o LEFT JOIN shippers s ON o.shipper_id = s.id ORDER BY o.created_at DESC")->fetchAll();
$shippers = $pdo->query("SELECT * FROM shippers")->fetchAll();
$statuses = ['Chờ xác nhận', 'Đã xác nhận', 'Đang chuẩn bị', 'Đang giao hàng', 'Giao hàng thành công', 'Đã hủy'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Đơn hàng & Giao hàng</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8">
    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Quản lý Đơn hàng & Điều phối Giao hàng</h1>
            <a href="index.php" class="bg-gray-800 text-white px-4 py-2 rounded">&larr; Dashboard</a>
        </div>

        <div class="bg-white rounded-xl shadow overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead class="bg-gray-800 text-white">
                    <tr>
                        <th class="p-3">Mã ĐH</th>
                        <th class="p-3">Khách hàng & Địa chỉ</th>
                        <th class="p-3">Tổng tiền / TT</th>
                        <th class="p-3">Phân công Shipper</th>
                        <th class="p-3">Trạng thái giao hàng</th>
                        <th class="p-3">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($orders as $o): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="p-3 font-bold text-red-600"><?= $o['order_code'] ?><br><span class="text-xs text-gray-400 font-normal"><?= $o['created_at'] ?></span></td>
                            <td class="p-3">
                                <strong><?= htmlspecialchars($o['customer_name']) ?></strong> (<?= htmlspecialchars($o['customer_phone']) ?>)<br>
                                <span class="text-gray-600 text-xs"><?= htmlspecialchars($o['shipping_address']) ?></span>
                            </td>
                            <td class="p-3">
                                <strong class="text-gray-900"><?= formatVND($o['total_amount']) ?></strong><br>
                                <span class="text-xs text-blue-600"><?= $o['payment_method'] ?></span>
                            </td>
                            <form method="POST">
                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                <td class="p-3">
                                    <select name="shipper_id" class="border rounded px-2 py-1 text-xs w-44">
                                        <option value="">-- Chọn Shipper --</option>
                                        <?php foreach ($shippers as $s): ?>
                                            <option value="<?= $s['id'] ?>" <?= $o['shipper_id'] == $s['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($s['full_name']) ?> (<?= $s['status'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="p-3">
                                    <select name="status" class="border rounded px-2 py-1 text-xs font-semibold">
                                        <?php foreach ($statuses as $st): ?>
                                            <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                               <td class="p-3 whitespace-nowrap">
    <button type="submit" name="update_order" class="bg-green-600 text-white px-3 py-1 rounded text-xs font-bold hover:bg-green-700">Lưu</button>
    <a href="invoice.php?id=<?= $o['id'] ?>" target="_blank" class="bg-blue-600 text-white px-3 py-1 rounded text-xs font-bold hover:bg-blue-700 ml-1 inline-block">In hóa đơn</a>
    <a href="orders.php?delete=<?= $o['id'] ?>" onclick="return confirm('Bạn có chắc muốn xóa đơn hàng <?= htmlspecialchars($o['order_code']) ?> không?')" class="bg-red-600 text-white px-3 py-1 rounded text-xs font-bold hover:bg-red-700 ml-1 inline-block">Xóa</a>
</td>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
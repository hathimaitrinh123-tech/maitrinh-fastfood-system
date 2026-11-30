<?php
require '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM shippers WHERE id = ?")->execute([(int)$_GET['delete']]);
    header("Location: shippers.php"); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare("INSERT INTO shippers (full_name, phone, license_plate, status) VALUES (?, ?, ?, ?)")
        ->execute([$_POST['full_name'], $_POST['phone'], $_POST['license_plate'], $_POST['status']]);
    header("Location: shippers.php"); exit;
}
$shippers = $pdo->query("SELECT * FROM shippers")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head><meta charset="UTF-8"><title>Quản lý Shipper</title><script src="https://cdn.tailwindcss.com"></script></head>
<body class="bg-gray-100 p-8">
    <div class="max-w-5xl mx-auto">
        <div class="flex justify-between mb-6"><h1 class="text-2xl font-bold">Quản lý Nhân viên giao hàng (Shipper)</h1><a href="index.php" class="bg-gray-800 text-white px-4 py-2 rounded">&larr; Dashboard</a></div>
        <form method="POST" class="bg-white p-4 rounded-xl shadow mb-6 grid grid-cols-1 md:grid-cols-4 gap-3">
            <input type="text" name="full_name" required placeholder="Họ tên Shipper" class="border rounded px-3 py-2">
            <input type="text" name="phone" required placeholder="Số điện thoại" class="border rounded px-3 py-2">
            <input type="text" name="license_plate" required placeholder="Biển số xe" class="border rounded px-3 py-2">
            <div class="flex gap-2">
                <select name="status" class="border rounded px-2 py-2 flex-1">
                    <option value="Sẵn sàng">Sẵn sàng</option>
                    <option value="Đang giao hàng">Đang giao hàng</option>
                    <option value="Nghỉ">Nghỉ</option>
                </select>
                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded font-bold">Thêm</button>
            </div>
        </form>
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-800 text-white"><tr><th class="p-3">Họ tên</th><th class="p-3">SĐT</th><th class="p-3">Biển số xe</th><th class="p-3">Trạng thái</th><th class="p-3">Thao tác</th></tr></thead>
                <tbody class="divide-y">
                    <?php foreach ($shippers as $s): ?>
                        <tr>
                            <td class="p-3 font-bold"><?= htmlspecialchars($s['full_name']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($s['phone']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($s['license_plate']) ?></td>
                            <td class="p-3"><span class="px-2 py-1 rounded bg-green-100 text-green-800 text-xs font-bold"><?= $s['status'] ?></span></td>
                            <td class="p-3"><a href="?delete=<?= $s['id'] ?>" onclick="return confirm('Xóa shipper này?')" class="text-red-600">Xóa</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
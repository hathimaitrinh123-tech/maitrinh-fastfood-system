<?php
require '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([(int)$_GET['delete']]);
    header("Location: categories.php"); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)")->execute([$_POST['name'], $_POST['description']]);
    header("Location: categories.php"); exit;
}
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head><meta charset="UTF-8"><title>Quản lý Danh mục</title><script src="https://cdn.tailwindcss.com"></script></head>
<body class="bg-gray-100 p-8">
    <div class="max-w-4xl mx-auto">
        <div class="flex justify-between mb-6"><h1 class="text-2xl font-bold">Quản lý Danh mục</h1><a href="index.php" class="bg-gray-800 text-white px-4 py-2 rounded">&larr; Dashboard</a></div>
        <form method="POST" class="bg-white p-4 rounded-xl shadow mb-6 flex gap-3">
            <input type="text" name="name" required placeholder="Tên danh mục" class="border rounded px-3 py-2 flex-1">
            <input type="text" name="description" placeholder="Mô tả" class="border rounded px-3 py-2 flex-1">
            <button type="submit" class="bg-red-600 text-white px-5 py-2 rounded font-bold">Thêm</button>
        </form>
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-800 text-white"><tr><th class="p-3">ID</th><th class="p-3">Tên danh mục</th><th class="p-3">Mô tả</th><th class="p-3">Xóa</th></tr></thead>
                <tbody class="divide-y">
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td class="p-3"><?= $c['id'] ?></td>
                            <td class="p-3 font-bold"><?= htmlspecialchars($c['name']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($c['description']) ?></td>
                            <td class="p-3"><a href="?delete=<?= $c['id'] ?>" onclick="return confirm('Xóa danh mục này?')" class="text-red-600">Xóa</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
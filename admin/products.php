<?php
require '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

// Xóa sản phẩm (và xóa file ảnh trong uploads nếu là ảnh tải lên)
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $stmt_img = $pdo->prepare("SELECT image FROM products WHERE id = ?");
    $stmt_img->execute([$del_id]);
    $old_img = (string)$stmt_img->fetchColumn();

    if ($old_img !== '' && strpos($old_img, 'uploads/') === 0 && file_exists('../' . $old_img)) {
        @unlink('../' . $old_img);
    }

    $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$del_id]);
    header("Location: products.php");
    exit;
}

// Thêm hoặc Cập nhật sản phẩm (hỗ trợ upload ảnh từ máy tính hoặc link URL)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    $id = (int)$_POST['id'];
    $name = trim($_POST['name']);
    $category_id = (int)$_POST['category_id'];
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    $image = trim($_POST['image']);
    $description = trim($_POST['description']);
    $upload_error = '';

    // Kiểm tra nếu có tải file ảnh lên từ máy tính
    if (!empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        if (!in_array($ext, $allowed)) {
            $upload_error = "Chỉ hỗ trợ file ảnh JPG, JPEG, PNG, WEBP hoặc GIF.";
        } else {
            $upload_dir = '../uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $new_filename = 'food_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $upload_dir . $new_filename)) {
                $image = 'uploads/' . $new_filename;
            } else {
                $upload_error = "Không thể lưu file ảnh vào thư mục uploads/.";
            }
        }
    }

    // Nếu sửa món mà không nhập URL mới và không upload file mới -> giữ ảnh cũ
    if ($id > 0 && $image === '') {
        $stmt_old = $pdo->prepare("SELECT image FROM products WHERE id = ?");
        $stmt_old->execute([$id]);
        $image = (string)$stmt_old->fetchColumn();
    }

    if ($upload_error === '') {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE products SET name=?, category_id=?, price=?, stock=?, image=?, description=? WHERE id=?");
            $stmt->execute([$name, $category_id, $price, $stock, $image, $description, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (name, category_id, price, stock, image, description) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $category_id, $price, $stock, $image, $description]);
        }
        header("Location: products.php?saved=1");
        exit;
    }
}

$edit_product = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_product = $stmt->fetch();
}

$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
$products = $pdo->query("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Sản phẩm - MaiTrinh</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8">
    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Quản lý Món ăn & Tồn kho</h1>
            <a href="index.php" class="bg-gray-800 text-white px-4 py-2 rounded">&larr; Dashboard</a>
        </div>

        <?php if (!empty($upload_error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6 text-sm">
                <?= htmlspecialchars($upload_error) ?>
            </div>
        <?php elseif (isset($_GET['saved'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-800 px-4 py-3 rounded-lg mb-6 text-sm">
                Đã lưu thông tin món ăn thành công!
            </div>
        <?php endif; ?>

        <!-- Form Thêm / Sửa -->
        <div class="bg-white p-6 rounded-xl shadow mb-8">
            <h2 class="font-bold text-lg mb-4"><?= $edit_product ? 'Cập nhật món ăn' : 'Thêm món ăn mới' ?></h2>
            <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <input type="hidden" name="id" value="<?= $edit_product['id'] ?? 0 ?>">

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Tên món ăn *</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($edit_product['name'] ?? '') ?>" required placeholder="Ví dụ: Burger Gà Phô Mai" class="border rounded px-3 py-2 w-full">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Danh mục *</label>
                    <select name="category_id" class="border rounded px-3 py-2 w-full">
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= (isset($edit_product['category_id']) && $edit_product['category_id'] == $c['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Giá bán (VNĐ) *</label>
                    <input type="number" name="price" value="<?= $edit_product['price'] ?? '' ?>" required placeholder="45000" class="border rounded px-3 py-2 w-full">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Số lượng tồn kho *</label>
                    <input type="number" name="stock" value="<?= $edit_product['stock'] ?? 50 ?>" required placeholder="50" class="border rounded px-3 py-2 w-full">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Upload ảnh từ máy tính (JPG, PNG, WEBP)</label>
                    <input type="file" name="image_file" accept="image/*" class="border rounded px-3 py-1.5 w-full text-sm bg-gray-50">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Hoặc dán link URL ảnh</label>
                    <input type="text" name="image" value="<?= htmlspecialchars($edit_product['image'] ?? '') ?>" placeholder="https://... hoặc uploads/..." class="border rounded px-3 py-2 w-full">
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Mô tả món ăn</label>
                    <input type="text" name="description" value="<?= htmlspecialchars($edit_product['description'] ?? '') ?>" placeholder="Mô tả ngắn gọn thành phần, hương vị..." class="border rounded px-3 py-2 w-full">
                </div>

                <div class="md:col-span-3 flex items-center gap-3">
                    <button type="submit" name="save_product" class="bg-red-600 text-white px-6 py-2 rounded font-bold hover:bg-red-700">Lưu sản phẩm</button>
                    <?php if ($edit_product): ?>
                        <a href="products.php" class="bg-gray-300 text-gray-800 px-4 py-2 rounded">Hủy</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Bảng danh sách -->
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-800 text-white">
                    <tr>
                        <th class="p-3">Ảnh</th>
                        <th class="p-3">Tên món</th>
                        <th class="p-3">Danh mục</th>
                        <th class="p-3">Giá bán</th>
                        <th class="p-3">Tồn kho</th>
                        <th class="p-3">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td class="p-3">
                                <?php if (!empty($p['image'])): ?>
                                    <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" class="w-12 h-12 rounded object-cover">
                                <?php else: ?>
                                    <div class="w-12 h-12 rounded bg-gray-200 flex items-center justify-center text-xs text-gray-500">No img</div>
                                <?php endif; ?>
                            </td>
                            <td class="p-3 font-bold"><?= htmlspecialchars($p['name']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($p['category_name']) ?></td>
                            <td class="p-3 text-red-600 font-bold"><?= formatVND($p['price']) ?></td>
                            <td class="p-3"><?= $p['stock'] ?></td>
                            <td class="p-3 space-x-2">
                                <a href="products.php?edit=<?= $p['id'] ?>" class="text-blue-600 hover:underline">Sửa</a>
                                <a href="products.php?delete=<?= $p['id'] ?>" onclick="return confirm('Xóa món này?')" class="text-red-600 hover:underline">Xóa</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
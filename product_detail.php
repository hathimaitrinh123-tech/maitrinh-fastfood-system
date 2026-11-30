<?php
require 'config/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($product['name']) ?> - MaiTrinh</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="max-w-5xl mx-auto px-4 py-10">
        <a href="index.php" class="text-red-600 font-semibold hover:underline mb-6 inline-block">&larr; Quay lại thực đơn</a>
        
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden grid grid-cols-1 md:grid-cols-2">
            <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="w-full h-96 object-cover">
            <div class="p-8 flex flex-col justify-between">
                <div>
                    <span class="bg-red-100 text-red-700 text-xs font-bold px-3 py-1 rounded-full"><?= htmlspecialchars($product['category_name']) ?></span>
                    <h1 class="text-3xl font-extrabold text-gray-900 mt-3"><?= htmlspecialchars($product['name']) ?></h1>
                    <p class="text-3xl font-extrabold text-red-600 mt-4"><?= formatVND($product['price']) ?></p>
                    <p class="text-gray-600 mt-4 leading-relaxed"><?= htmlspecialchars($product['description']) ?></p>
                    <p class="text-sm text-gray-500 mt-4">Tình trạng: <strong class="text-green-600">Còn <?= $product['stock'] ?> sản phẩm</strong></p>
                </div>

                <?php if ($product['stock'] > 0): ?>
                    <form action="index.php" method="POST" class="mt-6 flex items-center gap-4">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>" class="w-20 border rounded-lg px-3 py-2.5 text-center font-bold">
                        <button type="submit" name="add_to_cart" class="flex-1 bg-red-600 text-white py-3 rounded-lg font-bold hover:bg-red-700 transition">
                            <i class="fa-solid fa-cart-plus mr-2"></i> Thêm vào giỏ hàng
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
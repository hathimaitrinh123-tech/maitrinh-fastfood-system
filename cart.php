<?php
require 'config/db.php';

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

// Tăng / Giảm / Xóa sản phẩm
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($_GET['action'] === 'inc' && isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]++;
    } elseif ($_GET['action'] === 'dec' && isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]--;
        if ($_SESSION['cart'][$id] <= 0) unset($_SESSION['cart'][$id]);
    } elseif ($_GET['action'] === 'del') {
        unset($_SESSION['cart'][$id]);
    }
    header("Location: cart.php");
    exit;
}

// Lấy thông tin sản phẩm trong giỏ
$cart_items = [];
$total_amount = 0;

if (!empty($_SESSION['cart'])) {
    $ids = implode(',', array_map('intval', array_keys($_SESSION['cart'])));
    $stmt = $pdo->query("SELECT * FROM products WHERE id IN ($ids)");
    foreach ($stmt->fetchAll() as $row) {
        $qty = $_SESSION['cart'][$row['id']];
        $subtotal = $row['price'] * $qty;
        $total_amount += $subtotal;
        $row['qty'] = $qty;
        $row['subtotal'] = $subtotal;
        $cart_items[] = $row;
    }
}

// Xử lý xác nhận đặt hàng
$order_success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order']) && !empty($cart_items)) {
    $name = trim($_POST['customer_name']);
    $phone = trim($_POST['customer_phone']);
    $address = trim($_POST['shipping_address']);
    $payment = $_POST['payment_method'];

    $pdo->beginTransaction();
    try {
        // Kiểm tra hoặc lưu khách hàng
        $stmt = $pdo->prepare("SELECT id FROM customers WHERE phone = ?");
        $stmt->execute([$phone]);
        $cust = $stmt->fetch();

        if ($cust) {
            $customer_id = $cust['id'];
            $pdo->prepare("UPDATE customers SET full_name = ?, address = ? WHERE id = ?")->execute([$name, $address, $customer_id]);
        } else {
            $pdo->prepare("INSERT INTO customers (full_name, phone, address) VALUES (?, ?, ?)")->execute([$name, $phone, $address]);
            $customer_id = $pdo->lastInsertId();
        }

        // Tạo mã đơn hàng
        $order_code = 'DH' . date('ymd') . rand(100, 999);
        $stmt = $pdo->prepare("INSERT INTO orders (order_code, customer_id, customer_name, customer_phone, shipping_address, payment_method, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$order_code, $customer_id, $name, $phone, $address, $payment, $total_amount]);
        $order_id = $pdo->lastInsertId();

        // Lưu chi tiết đơn hàng & Trừ tồn kho
        $stmt_detail = $pdo->prepare("INSERT INTO order_details (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $stmt_stock = $pdo->prepare("UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?");

        foreach ($cart_items as $item) {
            $stmt_detail->execute([$order_id, $item['id'], $item['qty'], $item['price']]);
            $stmt_stock->execute([$item['qty'], $item['id']]);
        }

        $pdo->commit();
        unset($_SESSION['cart']);
        $order_success = $order_code;
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Lỗi đặt hàng: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Giỏ hàng & Đặt hàng - MaiTrinh</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="max-w-6xl mx-auto px-4 py-10">
        <a href="index.php" class="text-red-600 font-semibold hover:underline mb-6 inline-block">&larr; Tiếp tục chọn món</a>

        <?php if ($order_success): ?>
            <div class="bg-white p-8 rounded-2xl shadow-lg text-center max-w-lg mx-auto">
                <i class="fa-solid fa-circle-check text-green-500 text-6xl mb-4"></i>
                <h2 class="text-2xl font-extrabold text-gray-900">Đặt Hàng Thành Công!</h2>
                <p class="text-gray-600 mt-2">Mã đơn hàng của bạn là: <strong class="text-red-600 text-xl"><?= $order_success ?></strong></p>
                <p class="text-sm text-gray-500 mt-1">Vui lòng lưu lại mã đơn hoặc số điện thoại để theo dõi trạng thái giao hàng.</p>
                <div class="mt-6 flex justify-center gap-4">
                    <a href="track_order.php?code=<?= $order_success ?>" class="bg-red-600 text-white px-5 py-2.5 rounded-lg font-bold">Theo dõi đơn hàng</a>
                    <a href="index.php" class="bg-gray-200 text-gray-800 px-5 py-2.5 rounded-lg font-bold">Về trang chủ</a>
                </div>
            </div>
        <?php elseif (empty($cart_items)): ?>
            <div class="bg-white p-12 rounded-2xl shadow text-center">
                <p class="text-gray-500 text-lg mb-4">Giỏ hàng của bạn đang trống.</p>
                <a href="index.php" class="bg-red-600 text-white px-6 py-3 rounded-lg font-bold">Xem thực đơn ngay</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Danh sách món trong giỏ -->
                <div class="lg:col-span-2 bg-white p-6 rounded-2xl shadow">
                    <h2 class="text-xl font-bold mb-4 border-b pb-3">Giỏ hàng của bạn</h2>
                    <div class="divide-y">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="py-4 flex items-center justify-between gap-4">
                                <div class="flex items-center gap-4">
                                    <img src="<?= htmlspecialchars($item['image']) ?>" class="w-16 h-16 rounded-lg object-cover">
                                    <div>
                                        <h3 class="font-bold text-gray-900"><?= htmlspecialchars($item['name']) ?></h3>
                                        <p class="text-red-600 font-semibold text-sm"><?= formatVND($item['price']) ?></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <a href="cart.php?action=dec&id=<?= $item['id'] ?>" class="w-8 h-8 bg-gray-200 rounded flex items-center justify-center font-bold hover:bg-gray-300">-</a>
                                    <span class="font-bold w-6 text-center"><?= $item['qty'] ?></span>
                                    <a href="cart.php?action=inc&id=<?= $item['id'] ?>" class="w-8 h-8 bg-gray-200 rounded flex items-center justify-center font-bold hover:bg-gray-300">+</a>
                                    <span class="font-bold text-gray-800 w-24 text-right"><?= formatVND($item['subtotal']) ?></span>
                                    <a href="cart.php?action=del&id=<?= $item['id'] ?>" class="text-red-500 hover:text-red-700 ml-2"><i class="fa-solid fa-trash"></i></a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Form thông tin đặt hàng -->
                <div class="bg-white p-6 rounded-2xl shadow h-fit">
                    <h2 class="text-xl font-bold mb-4 border-b pb-3">Thông tin giao hàng</h2>
                    <form method="POST" class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold mb-1">Họ và tên *</label>
                            <input type="text" name="customer_name" required class="w-full border rounded-lg px-3 py-2" placeholder="Nhập họ tên người nhận">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-1">Số điện thoại *</label>
                            <input type="tel" name="customer_phone" required class="w-full border rounded-lg px-3 py-2" placeholder="Nhập số điện thoại">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-1">Địa chỉ giao hàng *</label>
                            <textarea name="shipping_address" required rows="2" class="w-full border rounded-lg px-3 py-2" placeholder="Số nhà, đường, phường/xã..."></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-1">Phương thức thanh toán</label>
                            <select name="payment_method" class="w-full border rounded-lg px-3 py-2">
                                <option value="COD">Thanh toán khi nhận hàng (COD)</option>
                                <option value="Chuyển khoản ngân hàng">Chuyển khoản ngân hàng</option>
                                <option value="Ví MoMo">Ví điện tử MoMo</option>
                            </select>
                        </div>
                        <div class="border-t pt-4 flex justify-between items-center text-lg font-extrabold">
                            <span>Tổng thanh toán:</span>
                            <span class="text-red-600 text-2xl"><?= formatVND($total_amount) ?></span>
                        </div>
                        <button type="submit" name="place_order" class="w-full bg-red-600 text-white py-3 rounded-lg font-bold hover:bg-red-700 transition">
                            XÁC NHẬN ĐẶT HÀNG
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
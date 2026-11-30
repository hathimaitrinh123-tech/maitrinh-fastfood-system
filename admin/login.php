<?php
require '../config/db.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username']);
    $pass = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$user]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($pass, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['full_name'];
        header("Location: index.php");
        exit;
    } else {
        $error = "Tên đăng nhập hoặc mật khẩu không chính xác!";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập Quản trị - MaiTrinh</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 flex items-center justify-center min-h-screen">
    <div class="bg-white p-8 rounded-2xl shadow-xl w-full max-w-md">
        <h2 class="text-2xl font-extrabold text-center text-red-600 mb-6">QUẢN TRỊ HỆ THỐNG</h2>
        <?php if ($error): ?>
            <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-4 text-sm"><?= $error ?></div>
        <?php endif; ?>
        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-semibold mb-1">Tài khoản</label>
                <input type="text" name="username" value="admin" required class="w-full border rounded-lg px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Mật khẩu</label>
                <input type="password" name="password" value="123456" required class="w-full border rounded-lg px-3 py-2">
            </div>
            <button type="submit" class="w-full bg-red-600 text-white py-2.5 rounded-lg font-bold hover:bg-red-700">Đăng nhập</button>
        </form>
        <p class="text-center mt-4 text-sm"><a href="../index.php" class="text-gray-500 hover:underline">&larr; Về trang bán hàng</a></p>
    </div>
</body>
</html>
<?php
require_once 'config/db.php';

// Nếu đã đăng nhập rồi thì chuyển thẳng về trang chủ
if (!empty($_SESSION['customer_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginInput = trim($_POST['login_input'] ?? '');
    $password   = $_POST['password'] ?? '';

    if (empty($loginInput) || empty($password)) {
        $error = 'Vui lòng nhập đầy đủ email/số điện thoại và mật khẩu.';
    } else {
        try {
            // Tìm khách hàng theo email hoặc số điện thoại trong bảng customers
            $stmt = $pdo->prepare("SELECT * FROM customers WHERE email = ? OR phone = ? LIMIT 1");
            $stmt->execute([$loginInput, $loginInput]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($customer && !empty($customer['password']) && password_verify($password, $customer['password'])) {
                // Lưu thông tin phiên đăng nhập vào SESSION
                $_SESSION['customer_id']      = $customer['id'];
                $_SESSION['customer_name']    = $customer['full_name'];
                $_SESSION['customer_email']   = $customer['email'];
                $_SESSION['customer_phone']   = $customer['phone'];
                $_SESSION['customer_address'] = $customer['address'];

                header("Location: index.php");
                exit;
            } else {
                $error = 'Email/số điện thoại hoặc mật khẩu không chính xác.';
            }
        } catch (PDOException $e) {
            $error = 'Lỗi hệ thống: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập khách hàng - MaiTrinh Fastfood</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f8f9fa; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; padding: 16px; }
        .box { background: #fff; padding: 28px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
        h2 { text-align: center; color: #e63946; margin-top: 0; margin-bottom: 18px; }
        .form-group { margin-bottom: 14px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 14px; }
        input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; font-size: 14px; }
        .btn { width: 100%; padding: 11px; background: #e63946; color: #fff; border: none; border-radius: 5px; font-size: 15px; font-weight: bold; cursor: pointer; }
        .btn:hover { background: #d62828; }
        .alert-error { background: #ffe5e5; color: #c92a2a; padding: 10px; border-radius: 5px; margin-bottom: 14px; font-size: 13.5px; }
        .links { text-align: center; margin-top: 16px; font-size: 13.5px; }
        .links a { color: #e63946; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
<div class="box">
    <h2>Đăng Nhập Tài Khoản</h2>

    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <div class="form-group">
            <label>Email hoặc Số điện thoại *</label>
            <input type="text" name="login_input" required placeholder="Nhập email hoặc số điện thoại" value="<?= htmlspecialchars($_POST['login_input'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Mật khẩu *</label>
            <input type="password" name="password" required placeholder="Nhập mật khẩu">
        </div>
        <button type="submit" class="btn">Đăng nhập</button>
    </form>

    <div class="links">
        Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a> | <a href="index.php">Trang chủ</a>
    </div>
</div>
</body>
</html>
<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once 'config/db.php';
require_once 'PHPMailer/src/Exception.php';
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';

// Đặt false khi gửi thật để ẩn hộp mã test; đặt true nếu muốn hiện thêm mã dự phòng trên màn hình
define('OTP_DEMO_MODE', false);

// Cấu hình Gmail tổng đài gửi OTP tới bất kỳ email nào người dùng nhập
define('SMTP_SENDER_EMAIL', 'hathimaitrinh123@gmail.com');
define('SMTP_APP_PASSWORD', '');
define('SMTP_SENDER_NAME',  'MaiTrinh Fastfood');

$error = '';
$success = '';
$demoOtpNotice = '';

$pendingId = (int)($_GET['verify_id'] ?? ($_POST['verify_id'] ?? 0));
$step = ($pendingId > 0) ? 'verify' : 'form';

function generateOtpCode(): string {
    return (string)random_int(100000, 999999);
}

function dispatchOtp(string $channel, string $target, string $otp): array {
    if ($channel === 'email') {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_SENDER_EMAIL;
            $mail->Password   = str_replace(' ', '', SMTP_APP_PASSWORD);
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom(SMTP_SENDER_EMAIL, SMTP_SENDER_NAME);
            $mail->addAddress($target); // Gửi tới bất kỳ email nào người dùng nhập trên form

            $mail->isHTML(true);
            $mail->Subject = 'Mã xác thực đăng ký tài khoản - MaiTrinh Fastfood';
            $mail->Body    = "
                <div style='font-family:Arial,sans-serif;line-height:1.6;color:#222;'>
                    <h2 style='color:#e63946;margin-bottom:8px;'>MaiTrinh Fastfood</h2>
                    <p>Xin chào,</p>
                    <p>Mã xác thực OTP đăng ký tài khoản của bạn là:</p>
                    <div style='font-size:28px;font-weight:bold;letter-spacing:6px;color:#e63946;padding:10px 0;'>{$otp}</div>
                    <p>Mã có hiệu lực trong <strong>5 phút</strong>. Vui lòng không chia sẻ mã này cho bất kỳ ai.</p>
                </div>
            ";
            $mail->AltBody = "Ma xac thuc OTP dang ky tai khoan MaiTrinh Fastfood cua ban la: {$otp} (co hieu luc trong 5 phut).";

            $mail->send();
            return [true, "Đã gửi mã OTP tới địa chỉ email: {$target}. Vui lòng kiểm tra hộp thư đến (hoặc mục Spam)."];
        } catch (Exception $e) {
            return [false, "Lỗi gửi email OTP: " . $mail->ErrorInfo];
        }
    }

    // Kênh số điện thoại (SMS)
    return [true, "Đã tạo mã OTP xác thực cho số điện thoại: {$target}"];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'send_otp';

    // BƯỚC 1: Kiểm tra form & gửi mã OTP
    if ($action === 'send_otp') {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = preg_replace('/\s+/', '', trim($_POST['phone'] ?? ''));
        $address = trim($_POST['address'] ?? '');
        $channel = (($_POST['channel'] ?? 'email') === 'phone') ? 'phone' : 'email';
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($fullName) || empty($email) || empty($phone) || empty($address) || empty($password)) {
            $error = 'Vui lòng nhập đầy đủ họ tên, email, số điện thoại, địa chỉ và mật khẩu.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Địa chỉ email không đúng định dạng.';
        } elseif (!preg_match('/^(0|\+84)[0-9]{8,10}$/', $phone)) {
            $error = 'Số điện thoại không hợp lệ (ví dụ: 0912345678).';
        } elseif (strlen($password) < 6) {
            $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Mật khẩu xác nhận không khớp.';
        } else {
            try {
                $check = $pdo->prepare("SELECT id FROM customers WHERE email = ? OR phone = ? LIMIT 1");
                $check->execute([$email, $phone]);

                if ($check->rowCount() > 0) {
                    $error = 'Email hoặc số điện thoại này đã được đăng ký.';
                } else {
                    $otp = generateOtpCode();
                    $target = ($channel === 'email') ? $email : $phone;
                    $expiresAt = date('Y-m-d H:i:s', time() + 300);

                    [$sentOk, $msg] = dispatchOtp($channel, $target, $otp);

                    if ($sentOk) {
                        $payload = json_encode([
                            'full_name' => $fullName,
                            'email' => $email,
                            'phone' => $phone,
                            'address' => $address,
                            'password_hash' => password_hash($password, PASSWORD_DEFAULT)
                        ], JSON_UNESCAPED_UNICODE);

                        $insertOtp = $pdo->prepare("
                            INSERT INTO otp_verifications (contact_value, channel, otp_code, payload_json, expires_at, is_verified)
                            VALUES (?, ?, ?, ?, ?, 0)
                        ");
                        $insertOtp->execute([$target, $channel, $otp, $payload, $expiresAt]);
                        $newId = (int)$pdo->lastInsertId();

                        $demoParam = (OTP_DEMO_MODE || $channel === 'phone') ? ('&demo_otp=' . $otp) : '';
                        header("Location: register.php?verify_id=" . $newId . $demoParam);
                        exit;
                    } else {
                        $error = $msg;
                    }
                }
            } catch (PDOException $e) {
                $error = 'Lỗi hệ thống: ' . $e->getMessage();
            }
        }
    }

    // GỬI LẠI MÃ OTP MỚI
    if ($action === 'resend_otp' && $pendingId > 0) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM otp_verifications WHERE id = ? LIMIT 1");
            $stmt->execute([$pendingId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $error = 'Không tìm thấy phiên xác thực OTP.';
                $step = 'form';
            } else {
                $newOtp = generateOtpCode();
                $newExpires = date('Y-m-d H:i:s', time() + 300);
                [$sentOk, $msg] = dispatchOtp($row['channel'], $row['contact_value'], $newOtp);

                if ($sentOk) {
                    $upd = $pdo->prepare("UPDATE otp_verifications SET otp_code = ?, expires_at = ?, is_verified = 0 WHERE id = ?");
                    $upd->execute([$newOtp, $newExpires, $pendingId]);
                    $success = $msg;
                    if (OTP_DEMO_MODE || $row['channel'] === 'phone') {
                        $demoOtpNotice = "Mã OTP mới (test local): $newOtp";
                    }
                } else {
                    $error = $msg;
                }
                $step = 'verify';
            }
        } catch (PDOException $e) {
            $error = 'Lỗi gửi lại OTP: ' . $e->getMessage();
        }
    }

    // BƯỚC 2: Xác thực OTP & lưu vào bảng customers
    if ($action === 'verify_otp' && $pendingId > 0) {
        $inputOtp = trim($_POST['otp_code'] ?? '');
        try {
            $stmt = $pdo->prepare("SELECT * FROM otp_verifications WHERE id = ? LIMIT 1");
            $stmt->execute([$pendingId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $error = 'Phiên xác thực OTP không tồn tại.';
                $step = 'form';
            } elseif ((int)$row['is_verified'] === 1) {
                $success = 'Tài khoản này đã được xác thực trước đó. Bạn có thể đăng nhập.';
                $step = 'done';
            } elseif (strtotime($row['expires_at']) < time()) {
                $error = 'Mã OTP đã hết hạn (quá 5 phút). Vui lòng bấm "Gửi lại mã OTP mới".';
                $step = 'verify';
            } elseif (!hash_equals($row['otp_code'], $inputOtp)) {
                $error = 'Mã OTP không chính xác. Vui lòng kiểm tra lại.';
                $step = 'verify';
            } else {
                $data = json_decode($row['payload_json'], true);

                $check = $pdo->prepare("SELECT id FROM customers WHERE email = ? OR phone = ? LIMIT 1");
                $check->execute([$data['email'], $data['phone']]);

                if ($check->rowCount() > 0) {
                    $error = 'Email hoặc số điện thoại đã tồn tại trong hệ thống.';
                    $step = 'form';
                } else {
                    $pdo->beginTransaction();

                    $insertCustomer = $pdo->prepare("
                        INSERT INTO customers (full_name, email, phone, address, password)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $insertCustomer->execute([
                        $data['full_name'],
                        $data['email'],
                        $data['phone'],
                        $data['address'],
                        $data['password_hash']
                    ]);

                    $markVerified = $pdo->prepare("UPDATE otp_verifications SET is_verified = 1 WHERE id = ?");
                    $markVerified->execute([$pendingId]);

                    $pdo->commit();

                    $success = 'Xác thực thành công! Tài khoản khách hàng đã được tạo.';
                    $step = 'done';
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Lỗi lưu tài khoản: ' . $e->getMessage();
            $step = 'verify';
        }
    }
}

$otpInfo = null;
if ($step === 'verify' && $pendingId > 0) {
    $stmt = $pdo->prepare("SELECT contact_value, channel, otp_code, expires_at FROM otp_verifications WHERE id = ? LIMIT 1");
    $stmt->execute([$pendingId]);
    $otpInfo = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$otpInfo) {
        $step = 'form';
    } elseif ((OTP_DEMO_MODE || $otpInfo['channel'] === 'phone') && empty($demoOtpNotice)) {
        $queryOtp = preg_replace('/[^0-9]/', '', $_GET['demo_otp'] ?? '');
        $showOtp = $queryOtp !== '' ? $queryOtp : $otpInfo['otp_code'];
        $demoOtpNotice = "Mã OTP test trên local: $showOtp";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký & Xác thực OTP - MaiTrinh Fastfood</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f8f9fa; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; padding: 16px; }
        .box { background: #fff; padding: 28px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; max-width: 430px; }
        h2 { text-align: center; color: #e63946; margin-top: 0; margin-bottom: 18px; }
        .form-group { margin-bottom: 13px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 14px; }
        input[type="text"], input[type="email"], input[type="password"] {
            width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; font-size: 14px;
        }
        .otp-input { letter-spacing: 6px; font-size: 20px !important; text-align: center; font-weight: bold; }
        .channel-group { display: flex; gap: 12px; margin-top: 6px; }
        .channel-option { flex: 1; border: 1px solid #ddd; padding: 8px 10px; border-radius: 6px; font-size: 13px; cursor: pointer; display: flex; align-items: center; gap: 6px; }
        .btn { width: 100%; padding: 11px; background: #e63946; color: #fff; border: none; border-radius: 5px; font-size: 15px; font-weight: bold; cursor: pointer; }
        .btn:hover { background: #d62828; }
        .btn-secondary { width: 100%; padding: 9px; background: #6c757d; color: #fff; border: none; border-radius: 5px; font-size: 13px; cursor: pointer; margin-top: 8px; }
        .alert-error { background: #ffe5e5; color: #c92a2a; padding: 10px; border-radius: 5px; margin-bottom: 14px; font-size: 13.5px; }
        .alert-success { background: #e6f4ea; color: #1e7e34; padding: 10px; border-radius: 5px; margin-bottom: 14px; font-size: 13.5px; }
        .alert-demo { background: #fff3cd; color: #664d03; border: 1px solid #ffecb5; padding: 10px; border-radius: 5px; margin-bottom: 14px; font-size: 13.5px; }
        .hint { font-size: 13px; color: #555; margin-bottom: 14px; line-height: 1.5; }
        .links { text-align: center; margin-top: 16px; font-size: 13.5px; }
        .links a { color: #e63946; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
<div class="box">
    <h2>Đăng Ký Tài Khoản</h2>

    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($demoOtpNotice && $step === 'verify'): ?>
        <div class="alert-demo"><?= htmlspecialchars($demoOtpNotice) ?></div>
    <?php endif; ?>

    <?php if ($step === 'form'): ?>
        <form method="POST" action="register.php">
            <input type="hidden" name="action" value="send_otp">
            <div class="form-group">
                <label>Họ và tên *</label>
                <input type="text" name="full_name" required placeholder="Nhập họ và tên" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Email nhận mã xác minh *</label>
                <input type="email" name="email" required placeholder="Nhập bất kỳ email nào của bạn" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Số điện thoại *</label>
                <input type="text" name="phone" required placeholder="0912345678" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Địa chỉ giao hàng *</label>
                <input type="text" name="address" required placeholder="Nhập địa chỉ nhận đồ ăn" value="<?= htmlspecialchars($_POST['address'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Nhận mã xác thực OTP qua *</label>
                <div class="channel-group">
                    <label class="channel-option">
                        <input type="radio" name="channel" value="email" <?= (($_POST['channel'] ?? 'email') === 'email') ? 'checked' : '' ?>>
                        Email
                    </label>
                    <label class="channel-option">
                        <input type="radio" name="channel" value="phone" <?= (($_POST['channel'] ?? '') === 'phone') ? 'checked' : '' ?>>
                        Số điện thoại
                    </label>
                </div>
            </div>
            <div class="form-group">
                <label>Mật khẩu *</label>
                <input type="password" name="password" required placeholder="Tối thiểu 6 ký tự">
            </div>
            <div class="form-group">
                <label>Xác nhận mật khẩu *</label>
                <input type="password" name="confirm_password" required placeholder="Nhập lại mật khẩu">
            </div>
            <button type="submit" class="btn">Gửi mã OTP</button>
        </form>
    <?php elseif ($step === 'verify' && $otpInfo): ?>
        <p class="hint">
            Mã OTP 6 số đã được gửi tới <strong><?= $otpInfo['channel'] === 'email' ? 'Email' : 'Số điện thoại' ?></strong>:
            <strong><?= htmlspecialchars($otpInfo['contact_value']) ?></strong>. Mã có hiệu lực trong 5 phút.
        </p>

        <form method="POST" action="register.php?verify_id=<?= $pendingId ?>">
            <input type="hidden" name="action" value="verify_otp">
            <input type="hidden" name="verify_id" value="<?= $pendingId ?>">
            <div class="form-group">
                <label>Nhập mã OTP (6 chữ số)</label>
                <input type="text" name="otp_code" class="otp-input" maxlength="6" pattern="[0-9]{6}" required placeholder="000000" autofocus>
            </div>
            <button type="submit" class="btn">Xác nhận & Tạo tài khoản</button>
        </form>

        <form method="POST" action="register.php?verify_id=<?= $pendingId ?>">
            <input type="hidden" name="action" value="resend_otp">
            <input type="hidden" name="verify_id" value="<?= $pendingId ?>">
            <button type="submit" class="btn-secondary">Gửi lại mã OTP mới</button>
        </form>
    <?php endif; ?>

    <div class="links">
        <a href="login.php">Đăng nhập</a> | <a href="register.php">Đăng ký lại</a> | <a href="index.php">Trang chủ</a>
    </div>
</div>
</body>
</html>
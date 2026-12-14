# Hệ thống Quản lý bán hàng và Giao đồ ăn nhanh MaiTrinh

Đồ án cơ sở ngành - Khoa Công nghệ Thông tin, Trường Đại học Nghệ An.

## Công nghệ sử dụng
- **Backend & Cơ sở dữ liệu:** PHP (PDO, Session), PHPMailer (gửi mã xác thực OTP qua email), MySQL (`fastfood_db` – 8 bảng)
- **Frontend & Thư viện:** HTML5, JavaScript, Tailwind CSS, Chart.js
- **Môi trường triển khai:** XAMPP (Apache & MySQL)

## Hướng dẫn cài đặt trên XAMPP
1. Sao chép thư mục dự án vào `C:\xampp\htdocs\maitrinh-fastfood-system\`.
2. Tạo cơ sở dữ liệu `fastfood_db` trên phpMyAdmin và Import tệp `.sql` của dự án.
3. Truy cập trang khách hàng tại `http://localhost/maitrinh-fastfood-system/`.
4. Truy cập trang quản trị tại `http://localhost/maitrinh-fastfood-system/admin/login.php` (Tài khoản: `admin` / Mật khẩu: `123456`).
```[cite: 23, 27]

-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th12 07, 2026 lúc 04:32 PM
-- Phiên bản máy phục vụ: 10.11.16-MariaDB
-- Phiên bản PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `fastfood_db`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `full_name`) VALUES
(4, 'admin', '$2y$12$5gIMZQ73erIbqhqEpuwUhO17Uy.JerD1arK.237ReybOlLNZnhDka', 'Quản Trị Viên');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Hamburger', 'Bánh mì kẹp thịt bò, gà nướng thơm lừng'),
(2, 'Pizza', 'Pizza đế giòn phủ phô mai béo ngậy'),
(3, 'Gà rán', 'Gà rán giòn rụm đậm vị truyền thống'),
(4, 'Khoai tây chiên', 'Khoai tây chiên giòn tan kèm sốt'),
(5, 'Đồ uống', 'Nước ngọt có gas, trà đào, nước ép giải nhiệt');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `address` text NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `customers`
--

INSERT INTO `customers` (`id`, `full_name`, `email`, `phone`, `password`, `address`, `created_at`) VALUES
(1, 'Phạm Thu Hà', NULL, '0901234567', NULL, 'Số 45 Lê Duẩn, TP. Vinh, Nghệ An', '2026-11-28 17:08:26'),
(2, 'Đặng Quốc Bảo', NULL, '0909876543', NULL, 'Số 12 Nguyễn Văn Cừ, TP. Vinh, Nghệ An', '2026-11-28 17:08:26'),
(3, 'vi văn huỳnh', NULL, '03569025720', NULL, 'dscsc', '2026-11-28 17:27:27'),
(4, 'Vi Văn Huỳnh', 'huynhketli040120@gmail.com', '0383762401', '$2y$12$srxGjREprjKSkcaZF7WMBeb49/6yfN.R0aOWXh.RpgJ3wq7jhT7Jm', '78 Lý Tự Trọng', '2026-12-07 15:19:27');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_code` varchar(20) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `shipping_address` text NOT NULL,
  `payment_method` enum('COD','Chuyển khoản ngân hàng','Ví MoMo') DEFAULT 'COD',
  `total_amount` decimal(10,0) NOT NULL,
  `shipper_id` int(11) DEFAULT NULL,
  `status` enum('Chờ xác nhận','Đã xác nhận','Đang chuẩn bị','Đang giao hàng','Giao hàng thành công','Đã hủy') DEFAULT 'Chờ xác nhận',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `orders`
--

INSERT INTO `orders` (`id`, `order_code`, `customer_id`, `customer_name`, `customer_phone`, `shipping_address`, `payment_method`, `total_amount`, `shipper_id`, `status`, `created_at`) VALUES
(1, 'DH202601', 1, 'Phạm Thu Hà', '0901234567', 'Số 45 Lê Duẩn, TP. Vinh', 'COD', 175000, 1, 'Giao hàng thành công', '2026-11-26 17:08:26'),
(2, 'DH202602', 2, 'Đặng Quốc Bảo', '0909876543', 'Số 12 Nguyễn Văn Cừ, TP. Vinh', 'Ví MoMo', 217000, 2, 'Giao hàng thành công', '2026-11-27 17:08:26'),
(3, 'DH202603', 1, 'Phạm Thu Hà', '0901234567', 'Số 45 Lê Duẩn, TP. Vinh', 'Chuyển khoản ngân hàng', 110000, 3, 'Đang giao hàng', '2026-11-28 17:08:26');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_details`
--

CREATE TABLE `order_details` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,0) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `order_details`
--

INSERT INTO `order_details` (`id`, `order_id`, `product_id`, `quantity`, `price`) VALUES
(1, 1, 1, 2, 55000),
(2, 1, 6, 1, 65000),
(3, 2, 3, 1, 149000),
(4, 2, 5, 1, 68000),
(5, 3, 1, 2, 55000);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `otp_verifications`
--

CREATE TABLE `otp_verifications` (
  `id` int(11) NOT NULL,
  `contact_value` varchar(150) NOT NULL,
  `channel` enum('email','phone') NOT NULL,
  `otp_code` varchar(6) NOT NULL,
  `payload_json` longtext NOT NULL,
  `expires_at` datetime NOT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `otp_verifications`
--

INSERT INTO `otp_verifications` (`id`, `contact_value`, `channel`, `otp_code`, `payload_json`, `expires_at`, `is_verified`, `created_at`) VALUES
(1, 'hathimaitrinh123@gmail.com', 'email', '743434', '{\"full_name\":\"Hà Thị Mai Trinh\",\"email\":\"hathimaitrinh123@gmail.com\",\"phone\":\"0383762401\",\"address\":\"78 Lý Tự Trọng\",\"password_hash\":\"$2y$12$ExA.0f2clnDFRWEKhu1GnuwDWEGsn48cwC9uRrHtqiW7vUoosLVTS\"}', '2026-12-07 16:10:00', 0, '2026-12-07 15:05:01'),
(2, 'huynhketli040120@gmail.com', 'email', '103830', '{\"full_name\":\"Vi Văn Huỳnh\",\"email\":\"huynhketli040120@gmail.com\",\"phone\":\"0383762401\",\"address\":\"78 Lý Tự Trọng\",\"password_hash\":\"$2y$12$srxGjREprjKSkcaZF7WMBeb49\\/6yfN.R0aOWXh.RpgJ3wq7jhT7Jm\"}', '2026-12-07 16:23:57', 1, '2026-12-07 15:19:02');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `price` decimal(10,0) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 50,
  `image` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `products`
--

INSERT INTO `products` (`id`, `category_id`, `name`, `price`, `stock`, `image`, `description`, `created_at`) VALUES
(1, 1, 'Burger Bò Phô Mai Đặc Biệt', 55000, 40, 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=600', 'Thịt bò Úc nướng lửa hồng kèm 2 lớp phô mai Cheddar tan chảy và rau xà lách tươi.', '2026-11-28 17:08:26'),
(2, 1, 'Burger Gà Giòn Cay', 49000, 35, 'https://images.unsplash.com/photo-1615297928064-24977384d0da?w=600', 'Ức gà tẩm bột chiên giòn rụm, sốt cay đặc trưng và dưa chuột muối.', '2026-11-28 17:08:26'),
(3, 2, 'Pizza Hải Sản Nhiệt Đới (Size M)', 149000, 20, 'https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=600', 'Tôm tươi, mực vòng, thanh cua trên nền sốt cà chua và phô mai Mozzarella.', '2026-11-28 17:08:26'),
(4, 2, 'Pizza Xúc Xích Pepperoni (Size M)', 129000, 25, 'https://images.unsplash.com/photo-1628840042765-356cda07504e?w=600', 'Đậm đà hương vị xúc xích Ý nướng giòn kết hợp phô mai kéo sợi.', '2026-11-28 17:08:26'),
(5, 3, 'Combo 2 Miếng Gà Rán Giòn Cay', 68000, 50, 'https://images.unsplash.com/photo-1626645738196-c2a7c87a8f58?w=600', 'Gà tươi tẩm ướp gia vị bí truyền, vỏ giòn tan, thịt bên trong mềm mọng.', '2026-11-28 17:08:26'),
(6, 3, 'Cánh Gà Chiên Nước Mắm (4 Cánh)', 65000, 30, 'https://images.unsplash.com/photo-1527477396000-e27163b481c2?w=600', 'Cánh gà chiên vàng óng áo lớp sốt mắm tỏi ớt thơm nức mũi.', '2026-11-28 17:08:26'),
(7, 4, 'Khoai Tây Chiên Lắc Phô Mai (Lớn)', 35000, 60, 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?w=600', 'Khoai tây cọng lớn chiên giòn rụm phủ bột phô mai Hàn Quốc.', '2026-11-28 17:08:26'),
(8, 5, 'Coca-Cola Tươi (Ly Lớn)', 20000, 100, 'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?w=600', 'Nước ngọt có gas mát lạnh sảng khoái.', '2026-11-28 17:08:26'),
(9, 5, 'Trà Đào Cam Sả', 32000, 44, 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=600', 'Trà đen ủ lạnh thanh mát kết hợp đào miếng giòn và hương sả dịu nhẹ.', '2026-11-28 17:08:26');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `shippers`
--

CREATE TABLE `shippers` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `license_plate` varchar(30) NOT NULL,
  `status` enum('Sẵn sàng','Đang giao hàng','Nghỉ') DEFAULT 'Sẵn sàng'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `shippers`
--

INSERT INTO `shippers` (`id`, `full_name`, `phone`, `license_plate`, `status`) VALUES
(1, 'Nguyễn Văn Hùng', '0987111222', '37B2-123.45', 'Sẵn sàng'),
(2, 'Trần Minh Tuấn', '0912333444', '37B1-678.90', 'Sẵn sàng'),
(3, 'Lê Hoàng Nam', '0975555666', '37M1-456.78', 'Đang giao hàng');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Chỉ mục cho bảng `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `phone` (`phone`);

--
-- Chỉ mục cho bảng `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_code` (`order_code`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `shipper_id` (`shipper_id`);

--
-- Chỉ mục cho bảng `order_details`
--
ALTER TABLE `order_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Chỉ mục cho bảng `otp_verifications`
--
ALTER TABLE `otp_verifications`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Chỉ mục cho bảng `shippers`
--
ALTER TABLE `shippers`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `order_details`
--
ALTER TABLE `order_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT cho bảng `otp_verifications`
--
ALTER TABLE `otp_verifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT cho bảng `shippers`
--
ALTER TABLE `shippers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Ràng buộc đối với các bảng kết xuất
--

--
-- Ràng buộc cho bảng `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`shipper_id`) REFERENCES `shippers` (`id`) ON DELETE SET NULL;

--
-- Ràng buộc cho bảng `order_details`
--
ALTER TABLE `order_details`
  ADD CONSTRAINT `order_details_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_details_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Ràng buộc cho bảng `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

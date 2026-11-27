-- ========================================================
-- Database Schema: serbabed
-- Toko Online Perlengkapan Tidur Nyaman & Elegan
-- PHP 8 & MySQL PDO
-- ========================================================

CREATE DATABASE IF NOT EXISTS `serbabed` 
  DEFAULT CHARACTER SET utf8mb4 
  COLLATE utf8mb4_unicode_ci;

USE `serbabed`;

-- --------------------------------------------------------
-- Table: admins
-- --------------------------------------------------------
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('superadmin', 'admin', 'staff') NOT NULL DEFAULT 'admin',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: users (Customers)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL,
  `role` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: addresses
-- --------------------------------------------------------
DROP TABLE IF EXISTS `addresses`;
CREATE TABLE `addresses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `recipient_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `full_address` TEXT NOT NULL,
  `province` VARCHAR(100) DEFAULT 'DKI Jakarta',
  `city` VARCHAR(100) NOT NULL,
  `district` VARCHAR(100) DEFAULT NULL,
  `postal_code` VARCHAR(10) DEFAULT NULL,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_addr_user` (`user_id`),
  CONSTRAINT `fk_addr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: categories
-- --------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `description` TEXT DEFAULT NULL,
  `icon` VARCHAR(50) DEFAULT 'bi-box-seam',
  `image` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_cat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: products
-- --------------------------------------------------------
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(200) NOT NULL UNIQUE,
  `description` TEXT NOT NULL,
  `details` TEXT DEFAULT NULL,
  `price` DECIMAL(12,2) NOT NULL,
  `discount_price` DECIMAL(12,2) DEFAULT NULL,
  `stock` INT NOT NULL DEFAULT 0,
  `size` VARCHAR(100) DEFAULT NULL,
  `color_motif` VARCHAR(150) DEFAULT NULL,
  `main_image` VARCHAR(255) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_bestseller` TINYINT(1) NOT NULL DEFAULT 0,
  `views_count` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_prod_cat` (`category_id`),
  INDEX `idx_prod_slug` (`slug`),
  INDEX `idx_prod_status` (`is_active`),
  INDEX `idx_prod_bestseller` (`is_bestseller`),
  CONSTRAINT `fk_prod_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: product_images
-- --------------------------------------------------------
DROP TABLE IF EXISTS `product_images`;
CREATE TABLE `product_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `image_url` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_pimg_product` (`product_id`),
  CONSTRAINT `fk_pimg_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: product_variants
-- --------------------------------------------------------
DROP TABLE IF EXISTS `product_variants`;
CREATE TABLE `product_variants` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `size` VARCHAR(100) NOT NULL,
  `color` VARCHAR(50) NOT NULL,
  `motif` VARCHAR(100) DEFAULT NULL,
  `price_modifier` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `stock` INT NOT NULL DEFAULT 10,
  `sku` VARCHAR(100) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_pvar_product` (`product_id`),
  CONSTRAINT `fk_pvar_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: carts
-- --------------------------------------------------------
DROP TABLE IF EXISTS `carts`;
CREATE TABLE `carts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `session_id` VARCHAR(100) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_cart_user` (`user_id`),
  INDEX `idx_cart_sess` (`session_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: cart_items
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cart_items`;
CREATE TABLE `cart_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cart_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `variant_id` INT UNSIGNED DEFAULT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `price` DECIMAL(12,2) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_citem_cart` (`cart_id`),
  INDEX `idx_citem_prod` (`product_id`),
  CONSTRAINT `fk_citem_cart` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_citem_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_citem_var` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: coupons
-- --------------------------------------------------------
DROP TABLE IF EXISTS `coupons`;
CREATE TABLE `coupons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `description` VARCHAR(255) DEFAULT NULL,
  `discount_type` ENUM('percentage', 'fixed') NOT NULL DEFAULT 'percentage',
  `discount_value` DECIMAL(12,2) NOT NULL,
  `min_spend` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `max_discount` DECIMAL(12,2) DEFAULT NULL,
  `usage_limit` INT NOT NULL DEFAULT 100,
  `used_count` INT NOT NULL DEFAULT 0,
  `expires_at` DATE DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_coupon_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: orders
-- --------------------------------------------------------
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(50) NOT NULL UNIQUE,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `customer_name` VARCHAR(100) NOT NULL,
  `customer_email` VARCHAR(150) NOT NULL,
  `customer_phone` VARCHAR(20) NOT NULL,
  `shipping_address` TEXT NOT NULL,
  `province` VARCHAR(100) DEFAULT 'DKI Jakarta',
  `city` VARCHAR(100) NOT NULL,
  `district` VARCHAR(100) DEFAULT NULL,
  `postal_code` VARCHAR(10) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `subtotal` DECIMAL(12,2) NOT NULL,
  `shipping_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `coupon_code` VARCHAR(50) DEFAULT NULL,
  `total_amount` DECIMAL(12,2) NOT NULL,
  `payment_method` VARCHAR(50) NOT NULL,
  `status` ENUM('menunggu pembayaran', 'diproses', 'dikirim', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu pembayaran',
  `tracking_number` VARCHAR(100) DEFAULT NULL,
  `courier_name` VARCHAR(50) DEFAULT 'JNE Regular',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_ord_number` (`order_number`),
  INDEX `idx_ord_user` (`user_id`),
  INDEX `idx_ord_status` (`status`),
  CONSTRAINT `fk_ord_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: order_items
-- --------------------------------------------------------
DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `variant_id` INT UNSIGNED DEFAULT NULL,
  `product_name` VARCHAR(200) NOT NULL,
  `size` VARCHAR(100) DEFAULT NULL,
  `color` VARCHAR(50) DEFAULT NULL,
  `motif` VARCHAR(100) DEFAULT NULL,
  `quantity` INT NOT NULL,
  `price` DECIMAL(12,2) NOT NULL,
  `subtotal` DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_oi_order` (`order_id`),
  CONSTRAINT `fk_oi_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_oi_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: payments
-- --------------------------------------------------------
DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `payment_method` VARCHAR(50) NOT NULL,
  `payment_status` ENUM('pending', 'verified', 'rejected', 'refunded') NOT NULL DEFAULT 'pending',
  `payment_proof` VARCHAR(255) DEFAULT NULL,
  `transaction_id` VARCHAR(100) DEFAULT NULL,
  `bank_name` VARCHAR(50) DEFAULT NULL,
  `sender_name` VARCHAR(100) DEFAULT NULL,
  `sender_bank` VARCHAR(50) DEFAULT NULL,
  `payment_amount` DECIMAL(12,2) NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `paid_at` DATETIME DEFAULT NULL,
  `verified_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_pay_order` (`order_id`),
  CONSTRAINT `fk_pay_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: reviews
-- --------------------------------------------------------
DROP TABLE IF EXISTS `reviews`;
CREATE TABLE `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `order_id` INT UNSIGNED DEFAULT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `is_approved` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_rev_prod` (`product_id`),
  INDEX `idx_rev_user` (`user_id`),
  CONSTRAINT `fk_rev_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rev_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rev_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================
-- DATA AWAL (SEED DATA)
-- ========================================================

-- 1. Admin Akun Default (Password: admin123)
INSERT INTO `admins` (`id`, `username`, `name`, `email`, `password`, `role`) VALUES
(1, 'admin', 'Administrator SerbaBed', 'admin@serbabed.com', '$2y$10$1kM89q5B/aFUuikVxRMLg.77X3PNaSA0.Bm1whLNgvjM3K5XTRELK', 'superadmin');

-- 2. Customer Akun Default (Password: user123)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role`, `is_active`) VALUES
(1, 'Clarissa Wijaya', 'clarissa@example.com', '$2y$10$SRk6dmYkZXDirV24g9QVAOlnn0l7klm6iYrdi33/XKSr2Z0WW9e3q', '081234567890', 'customer', 1);

INSERT INTO `addresses` (`id`, `user_id`, `recipient_name`, `phone`, `full_address`, `province`, `city`, `district`, `postal_code`, `is_default`) VALUES
(1, 1, 'Clarissa Wijaya', '081234567890', 'Jl. Menteng Asri No. 42, RT 03 / RW 05', 'DKI Jakarta', 'Jakarta Selatan', 'Kebayoran Baru', '12150', 1);

-- 3. Kategori Produk
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `icon`, `image`, `is_active`, `sort_order`) VALUES
(1, 'Sprei Single', 'sprei-single', 'Sprei ukuran single 100x200 & 120x200 cm yang pas untuk kamar tidur minimalis atau anak.', 'bi-door-closed', 'cat-single.jpg', 1, 1),
(2, 'Sprei Queen', 'sprei-queen', 'Sprei ukuran queen 160x200 cm bertekstur sejuk dan lembut untuk tidur berpasangan yang nyaman.', 'bi-grid-1x2', 'cat-queen.jpg', 1, 2),
(3, 'Sprei King', 'sprei-king', 'Sprei ukuran king 180x200 & 200x200 cm menghadirkan kemewahan kasur hotel bintang lima di rumah.', 'bi-aspect-ratio', 'cat-king.jpg', 1, 3),
(4, 'Sprei Waterproof', 'sprei-waterproof', 'Perlindungan maksimal anti bocor dan ompol dengan membran breathable yang tetap dingin.', 'bi-droplet-fill', 'cat-waterproof.jpg', 1, 4),
(5, 'Bed Cover', 'bed-cover', 'Selimut bed cover tebal, empuk, dan ringan dengan isian silikon micro-fiber premium.', 'bi-layers', 'cat-bedcover.jpg', 1, 5),
(6, 'Sarung Bantal', 'sarung-bantal', 'Sarung bantal premium dengan resleting tersembunyi dan material ramah di kulit wajah.', 'bi-square', 'cat-bantal.jpg', 1, 6),
(7, 'Sarung Guling', 'sarung-guling', 'Sarung guling serasi berbahan katun lembut dengan tali serut rapi dan kuat.', 'bi-circle', 'cat-guling.jpg', 1, 7),
(8, 'Paket Sprei Set', 'paket-sprei-set', 'Paket hemat komplit: sprei, bed cover, 2 sarung bantal, dan 2 sarung guling bernuansa selaras.', 'bi-gift', 'cat-set.jpg', 1, 8);

-- 4. Kupon Promo
INSERT INTO `coupons` (`id`, `code`, `description`, `discount_type`, `discount_value`, `min_spend`, `max_discount`, `usage_limit`, `used_count`, `expires_at`, `is_active`) VALUES
(1, 'SERBACANTIK', 'Diskon Spesial 15% Member Baru SerbaBed', 'percentage', 15.00, 150000.00, 50000.00, 500, 12, '2027-12-31', 1),
(2, 'TIDURNYAMAN', 'Potongan Langsung Rp 30.000 Belanja Minimal Rp 250.000', 'fixed', 30000.00, 250000.00, 30000.00, 200, 8, '2027-12-31', 1),
(3, 'SAGEGREEN', 'Diskon Spesial Koleksi Sage Green 10%', 'percentage', 10.00, 200000.00, 40000.00, 100, 5, '2027-12-31', 1);

-- 5. Produk
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `description`, `details`, `price`, `discount_price`, `stock`, `size`, `color_motif`, `main_image`, `is_active`, `is_featured`, `is_bestseller`, `views_count`) VALUES
(1, 3, 'Sprei Tencel 60S Luxury - Sage Green Botanical', 'sprei-tencel-60s-luxury-sage-green-botanical', 
'Rasakan sensasi kelembutan sutra organik dengan Sprei Tencel 60S dari SerbaBed. Dibuat dari 100% serat Eucalyptus alami yang super lembut di kulit sensitif, memiliki sirkulasi udara optimal sehingga terasa dingin semalaman di iklim tropis.', 
'Material: 100% Lyocell Tencel 60S Thread Count 350TC\nKaret: Anti geser 4 sudut keliling ekstra kencang tinggi 35cm\nTermasuk: 1 Sprei Fitted, 2 Sarung Bantal frame, 2 Sarung Guling\nInstruksi Cuci: Cuci dingin mesin dengan putaran lembut, hindari pemutih.', 
389000.00, 329000.00, 35, 'King (180x200x35)', 'Sage Green Botanical', 'prod-1.jpg', 1, 1, 1, 240),

(2, 2, 'Sprei Katun Jepang Pure - Warm Beige Minimalist', 'sprei-katun-jepang-pure-warm-beige-minimalist', 
'Koleksi katun Jepang murni dengan kerapatan serat tinggi menghadirkan rasa nyaman, adem, dan tidak berbulu meski dicuci berulang kali. Nuansa warm beige menghangatkan estetika kamar tidur Anda.', 
'Material: 100% Japanese Combed Cotton\nTinggi Sprei: 30 cm Fitted\nTermasuk: 1 Sprei, 2 Sarung Bantal, 2 Sarung Guling\nWarna: Warm Sand Beige', 
299000.00, 259000.00, 40, 'Queen (160x200x30)', 'Warm Beige', 'prod-2.jpg', 1, 1, 1, 185),

(3, 8, 'Paket Complete Bedding Set - Earthy Mocha Comfort', 'paket-complete-bedding-set-earthy-mocha-comfort', 
'Paket komplit tidur nyenyak! Termasuk 1 sprei katun premium, 1 bed cover quilting tebal nan empuk dengan motif two-tone mocha and cream, serta set sarung bantal dan guling.', 
'Material: Katun Premium Silky Touch\nIsian Bed Cover: Microfiber Siliconized 8.5 oz anti-gumpal\nKelengkapan: 1 Bed Cover (220x230cm), 1 Sprei King, 2 Sarung Bantal, 2 Sarung Guling', 
649000.00, 549000.00, 20, 'King (180x200x35)', 'Earthy Mocha Two-Tone', 'prod-3.jpg', 1, 1, 1, 310),

(4, 4, 'Sprei Waterproof Breathable TPU - Cloud White', 'sprei-waterproof-breathable-tpu-cloud-white', 
'Perlindungan kasur nomor 1 dari tumpahan cairan, ompol anak, dan keringat. Menggunakan teknologi membran TPU nano-porous yang menahan 100% cairan namun tetap membiarkan udara bersirkulasi tanpa suara kresek-kresek plastik.', 
'Permukaan Atas: 100% Terry Cotton lembut menyerap air\nLapisan Bawah: Polyurethane Breathable Waterproof Membrane\nTinggi Sprei: 30 cm elastis keliling\nAnti Tungau & Hipoalergenik', 
245000.00, 199000.00, 50, 'Queen (160x200x30)', 'Cloud White', 'prod-4.jpg', 1, 1, 0, 120),

(5, 5, 'Bed Cover Microfiber Cozy - Olive Sage & Cream', 'bed-cover-microfiber-cozy-olive-sage-cream', 
'Bed cover ekstra empuk dengan jahitan quilting modern geometris. Menjaga suhu tubuh tetap hangat namun tidak gerah. Desain bolak-balik 2 warna (Olive Sage dan Cream).', 
'Ukuran: 210 x 230 cm\nMaterial: Microfiber Disperse Grade A\nIsian: Silikon Dacron HCS Soft', 
375000.00, 319000.00, 25, 'Super King (210x230)', 'Olive Sage & Cream', 'prod-5.jpg', 1, 0, 1, 150),

(6, 1, 'Sprei Single Minimalist Stripe - Muted Caramel', 'sprei-single-minimalist-stripe-muted-caramel', 
'Sprei motif garis halus bergaya Scandinavian untuk kamar tidur modern. Terasa sejuk dan tidak luntur. Sangat pas untuk ranjang single anak muda maupun apartemen studio.', 
'Ukuran: 120 x 200 x 25 cm\nMaterial: CVC Cotton Adem\nTermasuk: 1 Sprei Single, 1 Sarung Bantal, 1 Sarung Guling', 
185000.00, 155000.00, 30, 'Single (120x200x25)', 'Muted Caramel Stripe', 'prod-6.jpg', 1, 0, 0, 95),

(7, 6, 'Twin Pack Sarung Bantal Tencel Frame - Sage Mist', 'twin-pack-sarung-bantal-tencel-frame-sage-mist', 
'Isi 2 pcs sarung bantal eksklusif berbingkai 5cm (hotel oxford style). Tekstur licin dan lembut sangat baik untuk mencegah kusut pada rambut dan iritasi kulit muka saat tidur.', 
'Ukuran: 50 x 70 cm (Standar King Pillow) + 5 cm list frame\nMaterial: 100% Organic Tencel\nJumlah: 2 Buah (Sepasang)', 
125000.00, 99000.00, 60, '50x70 cm', 'Sage Mist', 'prod-7.jpg', 1, 0, 1, 175),

(8, 7, 'Twin Pack Sarung Guling Katun Lembut - Sand Cream', 'twin-pack-sarung-guling-katun-lembut-sand-cream', 
'Isi 2 pcs sarung guling dengan tali terpasang rapi dari bahan yang sama, tidak mudah lepas dan kuat ditarik. Nyaman dipeluk sepanjang malam.', 
'Ukuran: 37 x 100 cm (Standar Guling Dewasa)\nMaterial: Katun Combed Halus\nJumlah: 2 Buah (Sepasang)', 
110000.00, 89000.00, 45, '37x100 cm', 'Sand Cream', 'prod-8.jpg', 1, 0, 0, 80),

(9, 3, 'Sprei King Signature Grid - Monokrom Beige Linen', 'sprei-king-signature-grid-monokrom-beige-linen', 
'Desain motif kotak-kotak minimalis nan elegan yang abadi. Warna dasar beige natural berpadu garis halus menciptakan suasana kamar yang tenang bak resort Jepang.', 
'Material: CVC Soft Fabric Anti-Pilling\nUkuran: 180 x 200 x 30 cm\nTermasuk: 1 Sprei King, 2 Sarung Bantal, 2 Sarung Guling', 
275000.00, 235000.00, 28, 'King (180x200x30)', 'Beige Grid Linen', 'prod-9.jpg', 1, 1, 0, 110),

(10, 4, 'Sprei Waterproof Fitted Single - Gentle Sky Grey', 'sprei-waterproof-fitted-single-gentle-sky-grey', 
'Sprei waterproof khusus ranjang single anak dan lansia. 100% anti tembus air, ramah kulit, dan dapat dicuci berulang dengan mesin cuci.', 
'Ukuran: 100 x 200 x 25 cm\nTeknologi: TPU Membrane Lamination', 
199000.00, 165000.00, 35, 'Single (100x200x25)', 'Gentle Sky Grey', 'prod-10.jpg', 1, 0, 0, 65),

(11, 8, 'Paket Sprei & Selimut Fluffy - Soft Sage Blossom', 'paket-sprei-selimut-fluffy-soft-sage-blossom', 
'Set lengkap tidur istimewa dengan motif floral dedaunan lembut khas SerbaBed. Menghadirkan kesejukan nuansa alam ke dalam kamar tidur utama.', 
'Ukuran: Queen 160x200 cm\nTermasuk: 1 Bed Cover Queen, 1 Sprei Fitted, 2 Sarung Bantal, 2 Sarung Guling', 
589000.00, 499000.00, 18, 'Queen (160x200x30)', 'Soft Sage Blossom', 'prod-11.jpg', 1, 1, 1, 215),

(12, 1, 'Sprei Single Kids Pastel Dream - Soft Mint & Butter', 'sprei-single-kids-pastel-dream-soft-mint-butter', 
'Sprei single berkarakter warna pastel menenangkan yang disukai anak-anak dan remaja. Katun adem tidak bikin gerah.', 
'Ukuran: 120 x 200 x 25 cm\nMaterial: Microfiber Ultra-Fine Yarn', 
160000.00, 135000.00, 40, 'Single (120x200x25)', 'Soft Mint & Butter', 'prod-12.jpg', 1, 0, 0, 75);

-- 6. Varian Produk (Contoh Varian Ukuran & Warna)
INSERT INTO `product_variants` (`product_id`, `size`, `color`, `motif`, `price_modifier`, `stock`, `sku`) VALUES
(1, 'King (180x200x35)', 'Sage Green', 'Botanical Leafs', 0.00, 15, 'TCL-SAGE-180'),
(1, 'Super King (200x200x35)', 'Sage Green', 'Botanical Leafs', 40000.00, 10, 'TCL-SAGE-200'),
(1, 'Queen (160x200x35)', 'Sage Green', 'Botanical Leafs', -25000.00, 10, 'TCL-SAGE-160'),

(2, 'Queen (160x200x30)', 'Warm Beige', 'Polos Solid', 0.00, 20, 'KTN-BEI-160'),
(2, 'King (180x200x30)', 'Warm Beige', 'Polos Solid', 30000.00, 20, 'KTN-BEI-180'),

(3, 'King (180x200x35)', 'Mocha & Cream', 'Two-Tone Solid', 0.00, 12, 'SET-MOC-180'),
(3, 'Queen (160x200x30)', 'Mocha & Cream', 'Two-Tone Solid', -30000.00, 8, 'SET-MOC-160'),

(4, 'Queen (160x200x30)', 'Cloud White', 'Polos Terry', 0.00, 25, 'WP-WHT-160'),
(4, 'King (180x200x30)', 'Cloud White', 'Polos Terry', 25000.00, 25, 'WP-WHT-180'),

(5, 'Super King (210x230)', 'Olive Sage', 'Quilted Geometric', 0.00, 15, 'BC-SAGE-210'),
(5, 'Queen Size (180x210)', 'Olive Sage', 'Quilted Geometric', -25000.00, 10, 'BC-SAGE-180');

-- 7. Ulasan Produk
INSERT INTO `reviews` (`product_id`, `user_id`, `rating`, `comment`, `is_approved`, `created_at`) VALUES
(1, 1, 5, 'Bahan Tencel-nya luar biasa dingin dan halus! Bangun tidur badan segar sekali, jahitan sprei juga sangat rapi keliling. Packaging SerbaBed mewah sekali seperti unboxing kado mahal.', 1, '2026-09-15 10:20:00'),
(2, 1, 5, 'Warna beigenya sangat cantik dan hangat di kamar. Sesuai foto produk, katunnya halus dan adem untuk ber-AC. Recommended!', 1, '2026-09-20 14:15:00'),
(3, 1, 5, 'Paket set-nya worth it sekali! Bed covernya empuk seperti awan dan tidak berisik saat dipakai. Pasti repeat order untuk kamar tamu.', 1, '2026-10-02 09:30:00');

-- 8. Contoh Pesanan Awal untuk Statistik Dashboard
INSERT INTO `orders` (`id`, `order_number`, `user_id`, `customer_name`, `customer_email`, `customer_phone`, `shipping_address`, `province`, `city`, `district`, `postal_code`, `notes`, `subtotal`, `shipping_cost`, `discount_amount`, `coupon_code`, `total_amount`, `payment_method`, `status`, `tracking_number`, `courier_name`, `created_at`) VALUES
(1, 'ORD-20261001-001', 1, 'Clarissa Wijaya', 'clarissa@example.com', '081234567890', 'Jl. Menteng Asri No. 42, RT 03 / RW 05', 'DKI Jakarta', 'Jakarta Selatan', 'Kebayoran Baru', '12150', 'Tolong packing rapi ya min', 329000.00, 18000.00, 0.00, NULL, 347000.00, 'transfer_bca', 'selesai', 'JNE88291039401', 'JNE Regular', '2026-10-01 10:00:00'),
(2, 'ORD-20261005-002', 1, 'Clarissa Wijaya', 'clarissa@example.com', '081234567890', 'Jl. Menteng Asri No. 42, RT 03 / RW 05', 'DKI Jakarta', 'Jakarta Selatan', 'Kebayoran Baru', '12150', 'Warna sage green konfirmasi', 549000.00, 22000.00, 50000.00, 'SERBACANTIK', 521000.00, 'transfer_mandiri', 'diproses', 'JNE99182374102', 'JNE Regular', '2026-10-05 14:30:00'),
(3, 'ORD-20261012-003', 1, 'Clarissa Wijaya', 'clarissa@example.com', '081234567890', 'Jl. Menteng Asri No. 42, RT 03 / RW 05', 'DKI Jakarta', 'Jakarta Selatan', 'Kebayoran Baru', '12150', NULL, 199000.00, 15000.00, 0.00, NULL, 214000.00, 'cod', 'menunggu pembayaran', NULL, 'SiCepat REG', '2026-10-12 16:45:00');

INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `size`, `color`, `quantity`, `price`, `subtotal`) VALUES
(1, 1, 'Sprei Tencel 60S Luxury - Sage Green Botanical', 'King (180x200x35)', 'Sage Green', 1, 329000.00, 329000.00),
(2, 3, 'Paket Complete Bedding Set - Earthy Mocha Comfort', 'King (180x200x35)', 'Mocha & Cream', 1, 549000.00, 549000.00),
(3, 4, 'Sprei Waterproof Breathable TPU - Cloud White', 'Queen (160x200x30)', 'Cloud White', 1, 199000.00, 199000.00);

INSERT INTO `payments` (`order_id`, `payment_method`, `payment_status`, `payment_amount`, `bank_name`, `sender_name`, `paid_at`, `verified_at`, `created_at`) VALUES
(1, 'transfer_bca', 'verified', 347000.00, 'BCA', 'Clarissa Wijaya', '2026-10-01 10:15:00', '2026-10-01 10:45:00', '2026-10-01 10:00:00'),
(2, 'transfer_mandiri', 'verified', 521000.00, 'Mandiri', 'Clarissa Wijaya', '2026-10-05 14:50:00', '2026-10-05 15:10:00', '2026-10-05 14:30:00'),
(3, 'cod', 'pending', 214000.00, NULL, NULL, NULL, NULL, '2026-10-12 16:45:00');

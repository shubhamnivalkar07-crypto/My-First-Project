-- phpMyAdmin SQL Dump
-- Database: `cloth_db`
-- AURELUX Clothing Store

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- Table: `cart`
-- --------------------------------------------------------
CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) DEFAULT '1',
  `added_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: `categories`
-- --------------------------------------------------------
CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `image` varchar(255) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;

INSERT INTO `categories` (`id`, `name`, `image`) VALUES
(1, 'New Arrivals', 'https://placehold.co/200x200?text=New+Arrivals&bg=FEF9E8&color=C9A03D'),
(2, 'Dresses', 'https://placehold.co/200x200?text=Dresses&bg=FEF9E8&color=C9A03D'),
(3, 'Pants', 'https://placehold.co/200x200?text=Pants&bg=FEF9E8&color=C9A03D'),
(4, 'Shirts', 'https://placehold.co/200x200?text=Shirts&bg=FEF9E8&color=C9A03D'),
(5, 'Blazers', 'https://placehold.co/200x200?text=Blazers&bg=FEF9E8&color=C9A03D'),
(6, 'Accessories', 'https://placehold.co/200x200?text=Accessories&bg=FEF9E8&color=C9A03D');

-- --------------------------------------------------------
-- Table: `orders`
-- --------------------------------------------------------
CREATE TABLE `orders` (
  `id` int(6) UNSIGNED NOT NULL,
  `order_id_ref` varchar(20) DEFAULT NULL,
  `user_id` int(6) UNSIGNED DEFAULT NULL,
  `product_title` varchar(100) NOT NULL,
  `product_image` varchar(255) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `transaction_id` varchar(50) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Processing',
  `delivery_date` varchar(50) DEFAULT NULL,
  `order_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: `products`
-- --------------------------------------------------------
CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` text,
  `tag` varchar(50) DEFAULT NULL,
  `tagColor` varchar(20) DEFAULT NULL,
  `category` varchar(50) DEFAULT 'featured',
  `ram` varchar(50) DEFAULT NULL COMMENT 'Size (S, M, L, XL)',
  `storage` varchar(50) DEFAULT NULL COMMENT 'Color',
  `processor` varchar(100) DEFAULT NULL COMMENT 'Material',
  `brand` varchar(50) DEFAULT NULL,
  `description` text,
  `stock_quantity` int(11) NOT NULL DEFAULT '10',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `is_hot_deal` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;

-- Sample Products
INSERT INTO `products` (`id`, `title`, `price`, `image`, `tag`, `tagColor`, `category`, `ram`, `storage`, `processor`, `brand`, `description`, `stock_quantity`, `is_featured`, `is_hot_deal`) VALUES
(1, 'Linen Shirt Dress', 120.00, 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?w=500', 'New', 'green', 'Dresses', 'M', 'Beige', 'Linen', 'AURELUX', 'A lightweight linen dress perfect for spring. Effortless elegance with a relaxed fit and breathable fabric.', 10, 1, 0),
(2, 'Tailored Chino Pants', 85.00, 'https://images.unsplash.com/photo-1594938298603-c8148c4dae35?w=500', 'Best Seller', 'orange', 'Pants', '32', 'Navy', 'Cotton', 'AURELUX', 'Classic tailored chinos with a modern fit. Ideal for both casual and smart looks.', 15, 1, 1),
(3, 'Cotton Henley Shirt', 60.00, 'https://images.unsplash.com/photo-1603251578711-3290ca1a18b7?w=500', NULL, NULL, 'Shirts', 'L', 'White', 'Cotton', 'AURELUX', 'A timeless cotton henley shirt, soft and breathable. Perfect for everyday wear.', 20, 1, 0),
(4, 'Textured Blazer', 180.00, 'https://images.unsplash.com/photo-1507679799987-c73779587ccf?w=500', 'Hot Deal', 'red', 'Blazers', '40', 'Black', 'Wool Blend', 'AURELUX', 'Elevate your outfit with this textured blazer, crafted for a sharp silhouette.', 8, 1, 1),
(5, 'Silk Scarf', 45.00, 'https://images.unsplash.com/photo-1601924994987-69e26d50dc26?w=500', NULL, NULL, 'Accessories', 'One Size', 'Emerald', 'Silk', 'AURELUX', 'Luxurious silk scarf to add a touch of elegance to any outfit.', 25, 0, 0),
(6, 'Cropped Denim Jacket', 95.00, 'https://images.unsplash.com/photo-1551537482-f2075a1d41f2?w=500', 'Limited', 'blue', 'New Arrivals', 'S', 'Light Blue', 'Denim', 'AURELUX', 'A trendy cropped denim jacket that pairs perfectly with dresses and pants.', 12, 0, 1),
(7, 'Cashmere Sweater', 150.00, 'https://images.unsplash.com/photo-1576566588028-4147f3842f27?w=500', 'Premium', 'gold', 'New Arrivals', 'M', 'Camel', 'Cashmere', 'AURELUX', 'Ultra-soft cashmere sweater for ultimate comfort and style.', 7, 1, 0),
(8, 'Leather Tote Bag', 200.00, 'https://images.unsplash.com/photo-1594223274512-ad4803739b7c?w=500', NULL, NULL, 'Accessories', 'One Size', 'Tan', 'Leather', 'AURELUX', 'Handcrafted leather tote bag with spacious interior.', 10, 0, 1),
(9, 'Pleated Midi Skirt', 75.00, 'https://images.unsplash.com/photo-1583496661160-fb5886a0aaaa?w=500', 'Trending', 'pink', 'Dresses', 'S', 'Black', 'Polyester', 'AURELUX', 'Elegant pleated midi skirt that flows beautifully.', 18, 0, 0),
(10, 'Wool Overcoat', 250.00, 'https://images.unsplash.com/photo-1539533018447-63fcce2678e3?w=500', 'Winter', 'blue', 'New Arrivals', 'L', 'Grey', 'Wool', 'AURELUX', 'Classic wool overcoat for cold weather sophistication.', 5, 1, 0);

-- --------------------------------------------------------
-- Table: `reviews`
-- --------------------------------------------------------
CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL,
  `review_text` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;

-- Sample Reviews
INSERT INTO `reviews` (`id`, `product_id`, `user_id`, `rating`, `review_text`, `created_at`) VALUES
(1, 1, 1, 5, 'Absolutely love this dress! The linen is high quality and the fit is perfect.', '2026-04-01 10:00:00'),
(2, 2, 1, 4, 'Great pants, very comfortable. Slightly long but tailored well.', '2026-04-02 11:00:00');

-- --------------------------------------------------------
-- Table: `slides`
-- --------------------------------------------------------
CREATE TABLE `slides` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `cta` varchar(50) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;

INSERT INTO `slides` (`id`, `title`, `subtitle`, `cta`, `image`, `product_id`) VALUES
(1, 'Effortless Elegance', 'Discover our New Spring Collection', 'Shop Now', 'https://images.unsplash.com/photo-1445205170230-053b83016050?w=1200', 1),
(2, 'Best Sellers', 'Up to 30% off selected styles', 'Shop Now', 'https://images.unsplash.com/photo-1483985988355-763728e1935b?w=1200', 2),
(3, 'Luxury Essentials', 'Timeless pieces for every wardrobe', 'Explore', 'https://images.unsplash.com/photo-1539109136881-3be0616acf4b?w=1200', 7);

-- --------------------------------------------------------
-- Table: `users`
-- --------------------------------------------------------
CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `mobile` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `address` text,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expiry` datetime DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;

-- Default Admin User (password: admin123)
INSERT INTO `users` (`id`, `first_name`, `last_name`, `email`, `mobile`, `password`, `created_at`, `address`, `reset_token`, `reset_expiry`) VALUES
(1, 'Admin', 'AURELUX', 'admin@gmail.com', '9876543210', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NOW(), 'AURELUX Headquarters', NULL, NULL);

-- Test User (password: test123)
INSERT INTO `users` (`id`, `first_name`, `last_name`, `email`, `mobile`, `password`, `created_at`, `address`, `reset_token`, `reset_expiry`) VALUES
(2, 'Test', 'Customer', 'test@aurelux.com', '9876543211', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NOW(), '123 Fashion Street, New York', NULL, NULL);

-- --------------------------------------------------------
-- Table: `wishlist`
-- --------------------------------------------------------
CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `added_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;

-- Sample wishlist item for test user
INSERT INTO `wishlist` (`id`, `user_id`, `product_id`, `added_at`) VALUES
(1, 2, 4, NOW());

-- --------------------------------------------------------
-- Indexes
-- --------------------------------------------------------
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `order_id_ref` (`order_id_ref`);

ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

ALTER TABLE `slides`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

-- --------------------------------------------------------
-- AUTO_INCREMENT
-- --------------------------------------------------------
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

ALTER TABLE `orders`
  MODIFY `id` int(6) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `slides`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `wishlist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

COMMIT;
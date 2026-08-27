CREATE DATABASE IF NOT EXISTS `jufbook_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `jufbook_db`;

-- Admins & Security Table
CREATE TABLE IF NOT EXISTS `admins` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `failed_logins` INT DEFAULT 0,
    `lockout_until` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Categories Table
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name_bn` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `theme_color` VARCHAR(20) DEFAULT '#2B231D',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Authors Table
CREATE TABLE IF NOT EXISTS `authors` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name_bn` VARCHAR(150) NOT NULL,
    `designation_bn` VARCHAR(100) DEFAULT 'লেখক ও সাহিত্যিক',
    `bio_bn` TEXT NULL,
    `is_top_author` TINYINT(1) DEFAULT 0,
    `is_indic` TINYINT(1) DEFAULT 0,
    `is_epic` TINYINT(1) DEFAULT 0,
    `photo` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Books Table
CREATE TABLE IF NOT EXISTS `books` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title_bn` VARCHAR(255) NOT NULL,
    `author_id` INT NOT NULL,
    `category_id` INT NOT NULL,
    `genre_tag_bn` VARCHAR(50) DEFAULT 'উপন্যাস',
    `rating` DECIMAL(2,1) DEFAULT 5.0,
    `cover_image` VARCHAR(255) NULL,
    `theme_color` VARCHAR(20) DEFAULT '#1e293b',
    `is_new_release` TINYINT(1) DEFAULT 0,
    `is_featured` TINYINT(1) DEFAULT 0,
    `is_audiobook` TINYINT(1) DEFAULT 0,
    `audio_duration_bn` VARCHAR(50) DEFAULT '৪ ঘণ্টা ৩০ মি.',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`author_id`) REFERENCES `authors`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Testimonials Table
CREATE TABLE IF NOT EXISTS `testimonials` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_name_bn` VARCHAR(100) NOT NULL,
    `user_location_bn` VARCHAR(100) NOT NULL,
    `review_bn` TEXT NOT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Newsletter Subscribers Table
CREATE TABLE IF NOT EXISTS `subscribers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `ip_address` VARCHAR(45) NOT NULL,
    `subscribed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Global Site Settings Table
CREATE TABLE IF NOT EXISTS `site_settings` (
    `setting_key` VARCHAR(50) PRIMARY KEY,
    `setting_value` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Initial Seed Data
INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('site_title', 'JUFbook'),
('site_tagline', 'প্রিমিয়াম বাংলা ই-বুক এবং অডিওবুক প্ল্যাটফর্ম।'),
('contact_email', 'support@jufbook.com'),
('facebook_url', 'https://facebook.com/jufbook'),
('youtube_url', 'https://youtube.com/@jufbook'),
('instagram_url', 'https://instagram.com/jufbook'),
('twitter_url', 'https://x.com/jufbook'),
('telegram_url', 'https://t.me/jufbook'),
('newsletter_title', 'নতুন বই আর অফার সবার আগে পান'),
('newsletter_subtitle', 'প্রতি সপ্তাহে বাছাই করা বই আর পাঠক-প্রিয় লেখার আপডেট পাঠাই, ইমেইলে।'),
('copyright_text', '© 2026 JUFbook Platform. সর্বস্বত্ব সংরক্ষিত।')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- Insert Default Admin (Username: admin, Password: Password@2026#)
INSERT INTO `admins` (`id`, `username`, `email`, `password_hash`) VALUES
(1, 'admin', 'admin@jufbook.com', '$2y$12$N30xG4kX62c608f0J6Jk1eaQxQ3zG.oB.Xl4zGZ3M5.d5m2s8gK.u')
USE `jufbook_db`;

-- ১. ক্যাটাগরি ডেটা
INSERT INTO `categories` (`id`, `name_bn`, `slug`, `theme_color`) VALUES
(1, 'উপন্যাস', 'novel', '#1A2930'),
(2, 'কবিতা', 'poetry', '#8C3820'),
(3, 'ইতিহাস', 'history', '#223843'),
(4, 'রহস্য ও রোমাঞ্চ', 'thriller', '#402E32')
ON DUPLICATE KEY UPDATE `name_bn` = VALUES(`name_bn`);

-- ২. লেখক তালিকা
INSERT INTO `authors` (`id`, `name_bn`, `designation_bn`, `is_top_author`) VALUES
(1, 'রবীন্দ্রনাথ ঠাকুর', 'বিশ্বকবি ও নোবেল বিজয়ী', 1),
(2, 'কাজী নজরুল ইসলাম', 'জাতীয় কবি ও বিদ্রোহী সাহিত্যিক', 1),
(3, 'শরৎচন্দ্র চট্টোপাধ্যায়', 'অপরাজেয় কথাশিল্পী', 1),
(4, 'বিভূতিভূষণ বন্দ্যোপাধ্যায়', 'প্রকৃতির কথাকার', 1),
(5, 'হুমায়ূন আহমেদ', 'জনপ্রিয় কথাসাহিত্যিক ও নির্মাতা', 1),
(6, 'সুনীল গঙ্গোপাধ্যায়', 'আধুনিক কবি ও ঔপন্যাসিক', 1),
(7, 'মানিক বন্দ্যোপাধ্যায়', 'বাস্তববাদী কথাসাহিত্যিক', 0),
(8, 'তারাশঙ্কর বন্দ্যোপাধ্যায়', 'রাঢ় অঞ্চলের সাহিত্যসাধক', 0)
ON DUPLICATE KEY UPDATE `name_bn` = VALUES(`name_bn`);

-- ৩. বইয়ের তালিকা (বুক শোকেস ও সদ্য প্রকাশিত)
INSERT INTO `books` (`id`, `title_bn`, `author_id`, `category_id`, `genre_tag_bn`, `rating`, `theme_color`, `is_new_release`, `is_featured`) VALUES
(1, 'গীতাঞ্জলি', 1, 2, 'কাব্যগ্রন্থ', 5.0, '#8C3820', 1, 1),
(2, 'গোরা', 1, 1, 'উপন্যাস', 4.9, '#1A2930', 1, 1),
(3, 'চোখের বালি', 1, 1, 'সামাজিক উপন্যাস', 4.8, '#402E32', 1, 1),
(4, 'অগ্নিবীণা', 2, 2, 'কাব্যসংকলন', 5.0, '#8C3820', 1, 1),
(5, 'মৃত্যুক্ষুধা', 2, 1, 'উপন্যাস', 4.7, '#223843', 1, 0),
(6, 'দেবদাস', 3, 1, 'রোমান্টিক ক্লাসিক', 4.9, '#5C3D2E', 0, 0),
(7, 'শ্রীকান্ত', 3, 1, 'ভ্রমণ-উপন্যাস', 5.0, '#1F3F35', 0, 0),
(8, 'পথের পাঁচালী', 4, 1, 'কালজয়ী ক্লাসিক', 5.0, '#1F3F35', 0, 0),
(9, 'অপরাজিত', 4, 1, 'জীবনমুখী উপন্যাস', 4.9, '#223843', 0, 0),
(10, 'শঙ্খনীল কারাগার', 5, 1, 'পারিবারিক ড্রামা', 4.8, '#3D2B56', 0, 0),
(11, 'নন্দিত নরকে', 5, 1, 'মনস্তাত্ত্বিক উপন্যাস', 4.8, '#402E32', 0, 0),
(12, 'প্রথম আলো', 6, 3, 'ঐতিহাসিক উপন্যাস', 4.9, '#1A2930', 0, 0),
(13, 'সেই সময়', 6, 3, 'ইতিহাস-ভিত্তিক', 5.0, '#8C3820', 0, 0),
(14, 'পদ্মা নদীর মাঝি', 7, 1, 'জীবনবাদী উপন্যাস', 4.8, '#223843', 0, 0),
(15, 'গণদেবতা', 8, 1, 'মহাকাব্যিক উপন্যাস', 4.9, '#5C3D2E', 0, 0)
ON DUPLICATE KEY UPDATE `title_bn` = VALUES(`title_bn`);

-- ৪. পাঠকের মতামত (Testimonials)
INSERT INTO `testimonials` (`id`, `user_name_bn`, `user_location_bn`, `review_bn`, `is_active`) VALUES
(1, 'সৌমেন চক্রবর্তী', 'কলকাতা, ভারত', 'JUFbook-এ ধ্রুপদী বাংলা সাহিত্যের সংগ্রহ ও পড়ার অভিজ্ঞতা অসাধারণ। টাইপোগ্রাফি চোখকে আরাম দেয়।', 1),
(2, 'আরিফ হোসেন', 'ঢাকা, বাংলাদেশ', 'প্রচ্ছদের আধুনিক উপস্থাপনা ও স্মুথ পেজিনেশন সিস্টেম দারুণ লেগেছে। নিরবচ্ছিন্ন পড়ার সেরা প্ল্যাটফর্ম।', 1),
(3, 'তনয়া মুখার্জী', 'শিলিগুড়ি, ভারত', 'অফুরন্ত বইয়ের সংগ্রহ এবং সহজে পছন্দের লেখকদের খুঁজে পাওয়ার চমৎকার ব্যবস্থা রয়েছে।', 1)
ON DUPLICATE KEY UPDATE `review_bn` = VALUES(`review_bn`);
ON DUPLICATE KEY UPDATE `username` = VALUES(`username`);
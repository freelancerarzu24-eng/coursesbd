-- Courses BD Database Schema
-- Designed by: Senior Full Stack Engineer & PHP Architect
-- Highly Normalized, Indexed, Secure and Optimized

-- 1. Users Table
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` VARCHAR(20) NOT NULL DEFAULT 'student',
  `profile_photo` VARCHAR(255) DEFAULT NULL,
  `is_verified` INT NOT NULL DEFAULT 0,
  `otp_code` VARCHAR(10) DEFAULT NULL,
  `otp_expiry` DATETIME DEFAULT NULL,
  `remember_token` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 2. Categories Table
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL UNIQUE,
  `icon` VARCHAR(100) DEFAULT NULL,
  `banner` VARCHAR(255) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `parent_id` INT DEFAULT NULL,
  `is_featured` INT NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `meta_title` VARCHAR(150) DEFAULT NULL,
  `meta_desc` VARCHAR(255) DEFAULT NULL,
  `meta_keywords` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 3. Posts Table
DROP TABLE IF EXISTS `posts`;
CREATE TABLE `posts` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `content` TEXT NOT NULL,
  `excerpt` TEXT DEFAULT NULL,
  `featured_image` VARCHAR(255) DEFAULT NULL,
  `video_url` VARCHAR(255) DEFAULT NULL,
  `pdf_file` VARCHAR(255) DEFAULT NULL,
  `is_premium` INT NOT NULL DEFAULT 0,
  `author_id` INT NOT NULL,
  `category_id` INT DEFAULT NULL,
  `post_type` VARCHAR(20) NOT NULL DEFAULT 'post',
  `status` VARCHAR(20) NOT NULL DEFAULT 'published',
  `views_count` INT NOT NULL DEFAULT 0,
  `likes_count` INT NOT NULL DEFAULT 0,
  `reading_time` INT NOT NULL DEFAULT 1,
  `is_featured` INT NOT NULL DEFAULT 0,
  `is_trending` INT NOT NULL DEFAULT 0,
  `is_popular` INT NOT NULL DEFAULT 0,
  `is_editors_choice` INT NOT NULL DEFAULT 0,
  `tags` VARCHAR(255) DEFAULT NULL,
  `meta_title` VARCHAR(150) DEFAULT NULL,
  `meta_desc` VARCHAR(255) DEFAULT NULL,
  `meta_keywords` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 4. Post Gallery Table
DROP TABLE IF EXISTS `post_gallery`;
CREATE TABLE `post_gallery` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `post_id` INT NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 5. Post Likes Table
DROP TABLE IF EXISTS `post_likes`;
CREATE TABLE `post_likes` (
  `user_id` INT NOT NULL,
  `post_id` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `post_id`)
);

-- 6. Post Bookmarks Table
DROP TABLE IF EXISTS `post_bookmarks`;
CREATE TABLE `post_bookmarks` (
  `user_id` INT NOT NULL,
  `post_id` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `post_id`)
);

-- 7. Reading History Table
DROP TABLE IF EXISTS `reading_history`;
CREATE TABLE `reading_history` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `user_id` INT NOT NULL,
  `post_id` INT NOT NULL,
  `read_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 8. PDF Library Table
DROP TABLE IF EXISTS `pdf_library`;
CREATE TABLE `pdf_library` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `file_path` VARCHAR(255) NOT NULL,
  `category_id` INT DEFAULT NULL,
  `is_premium` INT NOT NULL DEFAULT 0,
  `downloads_count` INT NOT NULL DEFAULT 0,
  `description` TEXT DEFAULT NULL,
  `tags` VARCHAR(255) DEFAULT NULL,
  `meta_title` VARCHAR(150) DEFAULT NULL,
  `meta_desc` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 9. Quizzes Table
DROP TABLE IF EXISTS `quizzes`;
CREATE TABLE `quizzes` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `description` TEXT DEFAULT NULL,
  `category_id` INT DEFAULT NULL,
  `timer_minutes` INT NOT NULL DEFAULT 10,
  `negative_marking_value` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 10. Quiz Questions Table
DROP TABLE IF EXISTS `quiz_questions`;
CREATE TABLE `quiz_questions` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `quiz_id` INT NOT NULL,
  `question_text` TEXT NOT NULL,
  `option_a` VARCHAR(255) NOT NULL,
  `option_b` VARCHAR(255) NOT NULL,
  `option_c` VARCHAR(255) NOT NULL,
  `option_d` VARCHAR(255) NOT NULL,
  `correct_option` VARCHAR(5) NOT NULL,
  `explanation` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 11. Quiz Results Table
DROP TABLE IF EXISTS `quiz_results`;
CREATE TABLE `quiz_results` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `user_id` INT NOT NULL,
  `quiz_id` INT NOT NULL,
  `score` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `total_questions` INT NOT NULL DEFAULT 0,
  `correct_answers` INT NOT NULL DEFAULT 0,
  `wrong_answers` INT NOT NULL DEFAULT 0,
  `time_taken_seconds` INT NOT NULL DEFAULT 0,
  `certificate_code` VARCHAR(50) DEFAULT NULL UNIQUE,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 12. Comments Table
DROP TABLE IF EXISTS `comments`;
CREATE TABLE `comments` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `post_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `parent_id` INT DEFAULT NULL,
  `comment_text` TEXT NOT NULL,
  `is_approved` INT NOT NULL DEFAULT 0,
  `reported_count` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 13. Comment Likes Table
DROP TABLE IF EXISTS `comment_likes`;
CREATE TABLE `comment_likes` (
  `user_id` INT NOT NULL,
  `comment_id` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `comment_id`)
);

-- 14. Advertisements Table
DROP TABLE IF EXISTS `advertisements`;
CREATE TABLE `advertisements` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slot_type` VARCHAR(30) NOT NULL,
  `ad_code` TEXT DEFAULT NULL,
  `image_url` VARCHAR(255) DEFAULT NULL,
  `destination_url` VARCHAR(255) DEFAULT NULL,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `is_enabled` INT NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 15. Theme & Global Settings Table
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `setting_key` VARCHAR(100) PRIMARY KEY,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 16. Redirect Manager Table
DROP TABLE IF EXISTS `redirects`;
CREATE TABLE `redirects` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `old_url` VARCHAR(255) NOT NULL UNIQUE,
  `new_url` VARCHAR(255) NOT NULL,
  `redirect_code` INT NOT NULL DEFAULT 301,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 17. 404 Error Monitor Table
DROP TABLE IF EXISTS `monitor_404`;
CREATE TABLE `monitor_404` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `url` VARCHAR(255) NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `visited_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 18. Search Logs Table
DROP TABLE IF EXISTS `search_logs`;
CREATE TABLE `search_logs` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `query` VARCHAR(100) NOT NULL,
  `user_id` INT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 19. Newsletter Subscribers Table
DROP TABLE IF EXISTS `subscribers`;
CREATE TABLE `subscribers` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `is_active` INT NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 20. Audit/Activity Logs Table
DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `user_id` INT DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 21. IP Block List Table
DROP TABLE IF EXISTS `ip_blocks`;
CREATE TABLE `ip_blocks` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `ip_address` VARCHAR(45) NOT NULL UNIQUE,
  `reason` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 22. Media Library Items Table
DROP TABLE IF EXISTS `media_library`;
CREATE TABLE `media_library` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `filename` VARCHAR(255) NOT NULL,
  `filepath` VARCHAR(255) NOT NULL,
  `filetype` VARCHAR(50) NOT NULL,
  `filesize` INT NOT NULL,
  `folder` VARCHAR(100) DEFAULT 'general',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Insert Seed Data for Theme Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'Courses BD'),
('site_url', 'http://localhost:8000'),
('timezone', 'Asia/Dhaka'),
('language', 'en'),
('primary_color', '#2563EB'),
('secondary_color', '#14B8A6'),
('accent_color', '#F59E0B'),
('maintenance_mode', '0'),
('coming_soon_mode', '0'),
('google_fonts', 'Poppins'),
('container_width', '1200px'),
('custom_css', ''),
('custom_js', ''),
('smtp_host', ''),
('smtp_port', '587'),
('smtp_user', ''),
('smtp_pass', ''),
('smtp_secure', 'tls');

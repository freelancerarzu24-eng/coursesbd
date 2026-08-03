-- AI Facebook Post Generator Database Schema
-- Designed for PHP 8+, SQLite, and MySQL 8+ compatibility.

-- 1. Users Table
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` VARCHAR(20) NOT NULL DEFAULT 'editor', -- admin, editor
  `profile_photo` VARCHAR(255) DEFAULT NULL,
  `is_verified` INT NOT NULL DEFAULT 1,
  `otp_code` VARCHAR(10) DEFAULT NULL,
  `otp_expiry` DATETIME DEFAULT NULL,
  `remember_token` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 2. Theme & Global Settings Table
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `setting_key` VARCHAR(100) PRIMARY KEY,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 3. Generated Posts Table
DROP TABLE IF EXISTS `generated_posts`;
CREATE TABLE `generated_posts` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `article_url` TEXT NOT NULL,
  `title` VARCHAR(255) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `featured_image` VARCHAR(255) DEFAULT NULL,
  `language` VARCHAR(10) DEFAULT 'en',
  `style` VARCHAR(50) DEFAULT 'Professional', -- Professional, News, Casual, Marketing, Promotional, Viral
  `caption_short` TEXT DEFAULT NULL,
  `caption_medium` TEXT DEFAULT NULL,
  `caption_long` TEXT DEFAULT NULL,
  `hashtags` TEXT DEFAULT NULL,
  `cta` TEXT DEFAULT NULL,
  `is_draft` INT DEFAULT 1,
  `facebook_account_id` INT DEFAULT NULL,
  `scheduled_at` DATETIME DEFAULT NULL,
  `published_at` DATETIME DEFAULT NULL,
  `fb_post_id` VARCHAR(100) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 4. Facebook Accounts Table
DROP TABLE IF EXISTS `facebook_accounts`;
CREATE TABLE `facebook_accounts` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `page_id` VARCHAR(100) NOT NULL UNIQUE,
  `page_name` VARCHAR(150) NOT NULL,
  `access_token` TEXT NOT NULL,
  `is_active` INT DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 5. Prompt Templates / Config Table
DROP TABLE IF EXISTS `prompt_templates`;
CREATE TABLE `prompt_templates` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `style` VARCHAR(50) NOT NULL UNIQUE, -- Professional, News, Casual, Marketing, Promotional, Viral
  `system_prompt` TEXT NOT NULL,
  `default_cta` TEXT DEFAULT NULL,
  `default_hashtags` TEXT DEFAULT NULL,
  `emoji_style` VARCHAR(50) DEFAULT 'rich', -- rich, moderate, minimal, none
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 6. Audit/Activity Logs Table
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

-- Insert Seed Data for Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'AI Facebook Post Generator'),
('site_url', 'http://localhost:8000'),
('timezone', 'Asia/Dhaka'),
('language', 'en'),
('primary_color', '#2563EB'),
('secondary_color', '#14B8A6'),
('accent_color', '#F59E0B'),
('smtp_host', ''),
('smtp_port', '587'),
('smtp_user', ''),
('smtp_pass', ''),
('smtp_secure', 'tls'),
('fb_app_id', ''),
('fb_app_secret', ''),
('ai_provider', 'mock'), -- mock, openai, gemini, openrouter
('openai_api_key', ''),
('gemini_api_key', ''),
('openrouter_api_key', ''),
('openai_model', 'gpt-4o-mini'),
('gemini_model', 'gemini-1.5-flash'),
('openrouter_model', 'meta-llama/llama-3-8b-instruct:free'),
('total_api_calls', '0');

-- Insert Seed Data for Prompts
INSERT INTO `prompt_templates` (`style`, `system_prompt`, `default_cta`, `default_hashtags`, `emoji_style`) VALUES
('Professional', 'Write a formal, intellectual, and informative Facebook post analyzing the shared article. Keep a natural, authoritative, and engaging tone.', 'Read the full article for deep insights:', '#Professional #Insights #Business', 'moderate'),
('News', 'Deliver a direct, factual, and headline-focused post summarizing the key points of the article clearly and objectively.', 'Stay updated with the latest news:', '#BreakingNews #NewsUpdate', 'minimal'),
('Casual', 'Draft a warm, friendly, and conversational post sharing thoughts on this interesting article. Talk like a real friend!', 'Check this out:', '#GoodRead #CasualVibes', 'rich'),
('Marketing', 'Create a highly persuasive, value-packed post emphasizing the benefits, key takeaways, and importance of the article.', 'Unlock full value here:', '#MarketingTips #SuccessStory', 'rich'),
('Promotional', 'Craft an attention-grabbing, offer-driven promotional post designed to generate clicks and spark high immediate interest.', 'Do not miss out, read now:', '#Promo #Exclusive', 'rich'),
('Viral Style', 'Design a highly engaging, sensationalized, and curiosity-driven post designed to drive maximum comments, shares, and viral loops.', 'You wont believe what is inside:', '#Viral #TrendingNow #MindBlown', 'rich');

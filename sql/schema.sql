-- ============================================================================
-- The Parallel Universes of Atosh (দ্য প্যারালাল ইউনিভার্স অফ অতশ)
-- Full MySQL Database Schema + Rich Seed Data
-- Collation: utf8mb4_unicode_ci (Full Bengali + Emoji Support)
-- Compatible with MySQL 5.7+ / MySQL 8.0+ / MariaDB 10.3+ (XAMPP & Hostinger)
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS = 0;

-- Drop existing tables if re-importing cleanly (in reverse FK order)
DROP TABLE IF EXISTS `plans`;
DROP TABLE IF EXISTS `universe_media`;
DROP TABLE IF EXISTS `universe_posts`;
DROP TABLE IF EXISTS `site_settings`;
DROP TABLE IF EXISTS `inspirations`;
DROP TABLE IF EXISTS `equipment_items`;
DROP TABLE IF EXISTS `app_features`;
DROP TABLE IF EXISTS `obstacles`;
DROP TABLE IF EXISTS `roadmap_steps`;
DROP TABLE IF EXISTS `universes`;
DROP TABLE IF EXISTS `users`;

-- ----------------------------------------------------------------------------
-- 1. USERS TABLE (Admin & Guest/Viewer roles)
-- Note: Default accounts are safely seeded with PHP password_hash() by
-- install.php or on first app load when the users table is empty.
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','viewer') NOT NULL DEFAULT 'viewer',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. UNIVERSES TABLE (Core Parallel Universes, Chapters, Goals & Idea Sparks)
-- ----------------------------------------------------------------------------
CREATE TABLE `universes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title_bn` VARCHAR(200) NOT NULL,
  `title_en` VARCHAR(200) NOT NULL,
  `icon` VARCHAR(32) NOT NULL DEFAULT '🌌',
  `category` VARCHAR(100) NOT NULL DEFAULT 'General',
  `universe_type` ENUM('active_career','past_chapter','seasonal','goal_project','media_channel','idea_spark') NOT NULL DEFAULT 'active_career',
  `visibility` ENUM('public','private') NOT NULL DEFAULT 'public',
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `plan_b_alternative` TEXT DEFAULT NULL,
  `livelihood_monthly_income` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `monthly_running_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `risks_and_challenges` TEXT DEFAULT NULL,
  `lifestyle_notes` TEXT DEFAULT NULL,
  `cover_image` VARCHAR(500) DEFAULT NULL,
  `is_idea_spark` TINYINT(1) NOT NULL DEFAULT 0,
  `allocated_savings` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `target_budget` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('exploring','active','paused','completed') NOT NULL DEFAULT 'exploring',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_universes_spark` (`is_idea_spark`),
  KEY `idx_universes_type` (`universe_type`),
  KEY `idx_universes_visibility` (`visibility`),
  KEY `idx_universes_status` (`status`),
  KEY `idx_universes_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. ROADMAP STEPS TABLE (Ordered Step 1 -> Step 2... Execution Plan)
-- ----------------------------------------------------------------------------
CREATE TABLE `roadmap_steps` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `universe_id` INT UNSIGNED NOT NULL,
  `step_order` INT UNSIGNED NOT NULL DEFAULT 1,
  `title` VARCHAR(255) NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `target_date` DATE DEFAULT NULL,
  `status` ENUM('todo','in_progress','done') NOT NULL DEFAULT 'todo',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_roadmap_universe_order` (`universe_id`, `step_order`),
  CONSTRAINT `fk_roadmap_universe` FOREIGN KEY (`universe_id`) REFERENCES `universes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. OBSTACLES & CHALLENGES TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE `obstacles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `universe_id` INT UNSIGNED NOT NULL,
  `obstacle_title` VARCHAR(255) NOT NULL,
  `severity` ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
  `solution_plan` TEXT DEFAULT NULL,
  `status` ENUM('open','mitigated','resolved') NOT NULL DEFAULT 'open',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_obstacles_universe` (`universe_id`),
  KEY `idx_obstacles_status` (`status`),
  CONSTRAINT `fk_obstacles_universe` FOREIGN KEY (`universe_id`) REFERENCES `universes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. APP FEATURES TABLE (MVP, Core, Future specs for software/digital ideas)
-- ----------------------------------------------------------------------------
CREATE TABLE `app_features` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `universe_id` INT UNSIGNED NOT NULL,
  `feature_name` VARCHAR(255) NOT NULL,
  `priority` ENUM('mvp','core','future') NOT NULL DEFAULT 'mvp',
  `status` ENUM('planned','building','completed') NOT NULL DEFAULT 'planned',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_features_universe` (`universe_id`),
  CONSTRAINT `fk_features_universe` FOREIGN KEY (`universe_id`) REFERENCES `universes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. EQUIPMENT / BUCKET LIST ITEMS TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE `equipment_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `universe_id` INT UNSIGNED NOT NULL,
  `item_name` VARCHAR(255) NOT NULL,
  `estimated_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `actual_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('pending','purchased') NOT NULL DEFAULT 'pending',
  `priority` ENUM('high','medium','low') NOT NULL DEFAULT 'medium',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_equipment_universe` (`universe_id`),
  KEY `idx_equipment_status` (`status`),
  CONSTRAINT `fk_equipment_universe` FOREIGN KEY (`universe_id`) REFERENCES `universes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. INSPIRATIONS TABLE (Facebook Group posts, videos, references)
-- ----------------------------------------------------------------------------
CREATE TABLE `inspirations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `universe_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `source_url` VARCHAR(500) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inspirations_universe` (`universe_id`),
  CONSTRAINT `fk_inspirations_universe` FOREIGN KEY (`universe_id`) REFERENCES `universes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. SITE SETTINGS TABLE (Admin Panel Global Configuration)
-- ----------------------------------------------------------------------------
CREATE TABLE `site_settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. UNIVERSE POSTS TABLE (Blog, History & Lifestyle Logs - Phase 2 UI ready)
-- ----------------------------------------------------------------------------
CREATE TABLE `universe_posts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `universe_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `post_type` ENUM('blog','history','journal','milestone','decision') NOT NULL DEFAULT 'blog',
  `content` LONGTEXT DEFAULT NULL,
  `decision_reason` TEXT DEFAULT NULL,
  `lifestyle_mood` VARCHAR(120) DEFAULT NULL,
  `event_date` DATE DEFAULT NULL,
  `event_time` DATETIME DEFAULT NULL,
  `tags` VARCHAR(255) DEFAULT NULL,
  `video_status` ENUM('none','idea','scripting','filming','editing','published') NOT NULL DEFAULT 'none',
  `youtube_url` VARCHAR(500) DEFAULT NULL,
  `visibility` ENUM('public','private') NOT NULL DEFAULT 'public',
  `status` ENUM('draft','published') NOT NULL DEFAULT 'published',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_posts_universe` (`universe_id`),
  KEY `idx_posts_type` (`post_type`),
  KEY `idx_posts_visibility` (`visibility`),
  CONSTRAINT `fk_posts_universe` FOREIGN KEY (`universe_id`) REFERENCES `universes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. UNIVERSE MEDIA TABLE (Hybrid Album / YouTube Playlist - Phase 2 UI ready)
-- ----------------------------------------------------------------------------
CREATE TABLE `universe_media` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `universe_id` INT UNSIGNED NOT NULL,
  `post_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(255) NOT NULL,
  `media_type` ENUM('upload_image','upload_video','youtube','drive','external') NOT NULL DEFAULT 'upload_image',
  `file_path` VARCHAR(500) DEFAULT NULL,
  `embed_url` VARCHAR(500) DEFAULT NULL,
  `thumbnail_url` VARCHAR(500) DEFAULT NULL,
  `caption` TEXT DEFAULT NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 1,
  `visibility` ENUM('public','private') NOT NULL DEFAULT 'public',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_media_universe_order` (`universe_id`, `sort_order`),
  KEY `idx_media_post` (`post_id`),
  CONSTRAINT `fk_media_universe` FOREIGN KEY (`universe_id`) REFERENCES `universes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_media_post` FOREIGN KEY (`post_id`) REFERENCES `universe_posts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. PLANS TABLE (Yearly / Monthly / Weekly Planner - Phase 2 UI ready)
-- ----------------------------------------------------------------------------
CREATE TABLE `plans` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `universe_id` INT UNSIGNED DEFAULT NULL,
  `plan_scope` ENUM('yearly','monthly','weekly') NOT NULL DEFAULT 'monthly',
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `period_label` VARCHAR(60) DEFAULT NULL,
  `target_date` DATE DEFAULT NULL,
  `priority` ENUM('high','medium','low') NOT NULL DEFAULT 'medium',
  `status` ENUM('todo','in_progress','done') NOT NULL DEFAULT 'todo',
  `visibility` ENUM('public','private') NOT NULL DEFAULT 'public',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_plans_scope` (`plan_scope`),
  KEY `idx_plans_universe` (`universe_id`),
  CONSTRAINT `fk_plans_universe` FOREIGN KEY (`universe_id`) REFERENCES `universes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA: 13 CORE PARALLEL UNIVERSES + 2 BONUS IDEA SPARKS
-- ============================================================================

INSERT INTO `universes`
(`id`, `title_bn`, `title_en`, `icon`, `category`, `description`, `plan_b_alternative`, `livelihood_monthly_income`, `monthly_running_cost`, `risks_and_challenges`, `is_idea_spark`, `allocated_savings`, `target_budget`, `progress_percent`, `status`) VALUES

(1, 'স্বাস্থ্য ও চিকিৎসা', 'Health & Medical', '🩺', 'Health',
 'ডাক্তার, কমিউনিটি হেলথ অ্যাডভোকেট এবং ভবিষ্যতে আধুনিক ডায়াগনস্টিক সেন্টার বা হাসপাতাল প্রতিষ্ঠার সমান্তরাল পৃথিবী। গ্রামীণ ও মধ্যবিত্ত মানুষের জন্য সাশ্রয়ী ও মানবিক স্বাস্থ্যসেবা নিশ্চিত করা।',
 'হেলথ-টেক কনসালটেন্ট, মেডিকেল ডকুমেন্টারি ক্রিয়েটর বা ফার্মাসিউটিক্যাল ডিস্ট্রিবিউশন ম্যানেজমেন্টে কাজ করা।',
 120000.00, 45000.00,
 'দীর্ঘ পড়াশোনা, উচ্চ মূলধন বিনিয়োগ, লাইসেন্সিং ও নিয়ন্ত্রক অনুমোদন, অভিজ্ঞ চিকিৎসক ও নার্স ধরে রাখার চ্যালেঞ্জ।',
 0, 35000.00, 250000.00, 20, 'exploring'),

(2, 'অর্থনীতি ও ব্যাংকিং', 'Finance & Banking', '🏦', 'Finance',
 'ব্যাংক ম্যানেজার, ক্যাশিয়ার, ইনভেস্টমেন্ট অ্যাডভাইজার এবং বিকল্প বাস্তবতায় আর্থিক সাক্ষরতা প্রশিক্ষক হিসেবে ক্যারিয়ার গড়ার পৃথিবী। পার্সোনাল ফাইন্যান্স ও এসএমই লোন সচেতনতা।',
 'ফাইন্যান্সিয়াল ইউটিউবার, অ্যাকাউন্টিং ফ্রিল্যান্সার বা কর্পোরেট বুককিপিং সার্ভিস এজেন্সি চালু করা।',
 85000.00, 15000.00,
 'একঘেয়ে অফিস রুটিন, অডিট ও কমপ্লায়েন্স চাপ, আর্থিক খাতের নীতিগত পরিবর্তন ও অটোমেশন ঝুঁকি।',
 0, 25000.00, 100000.00, 25, 'exploring'),

(3, 'সংগীত ও শিল্পকলা', 'Music & Arts', '🎸', 'Arts & Culture',
 'হারমোনিয়াম, তবলা, গিটার ও কণ্ঠ/সরগম শেখানোর পাশাপাশি মৌলিক বাংলা গান রচনা ও স্টুডিও পারফরম্যান্স। একটি ছোট কিন্তু প্রাণবন্ত মিউজিক স্কুল গড়ে তোলার স্বপ্ন।',
 'অনলাইন মিউজিক টিউটোরিয়াল কোর্স, জিঙ্গেল কম্পোজিশন বা লো-ফাই/ব্যাকগ্রাউন্ড মিউজিক লাইসেন্সিং।',
 45000.00, 12000.00,
 'অনিয়মিত আয়, বাদ্যযন্ত্র রক্ষণাবেক্ষণ খরচ, সাউন্ডপ্রুফ স্টুডিও স্পেসের অভাব।',
 0, 18000.00, 85000.00, 38, 'active'),

(4, 'কৃষি ও পরিবেশ', 'Agriculture & Environment', '🌱', 'Environment',
 'আধুনিক ও টেকসই কৃষি, প্লাস্টিক রিসাইক্লিং উদ্যোগ এবং দেশব্যাপী বৃক্ষরোপণ আন্দোলনের সমান্তরাল পৃথিবী। পরিবেশবান্ধব ব্যবসার মাধ্যমে সবুজ ভবিষ্যৎ নির্মাণ।',
 'ইকো-কন্সাল্টিং, অর্গানিক কম্পোস্ট তৈরি ও ছাদবাগান সেটআপ সার্ভিস।',
 60000.00, 22000.00,
 'প্রাকৃতিক দুর্যোগ, বর্জ্য সংগ্রহের লজিস্টিকস সমস্যা, কাঁচামালের দাম ওঠানামা।',
 0, 15000.00, 120000.00, 22, 'exploring'),

(5, 'আধ্যাত্মিকতা ও শিক্ষা', 'Spirituality & Education', '🕉️', 'Education',
 'গীতা স্কুলের প্রতিষ্ঠাতা ও শিক্ষক হিসেবে তরুণ প্রজন্মের মাঝে নৈতিক শিক্ষা, দর্শন, মনোযোগ ও মানবিক মূল্যবোধ ছড়িয়ে দেওয়ার সমান্তরাল জগৎ।',
 'অনলাইন ফিলোসফি পডকাস্ট, স্টাডি গাইড বই প্রকাশনা ও উইকেন্ড মেডিটেশন সার্কেল।',
 30000.00, 8000.00,
 'অভিভাবকদের আগ্রহ কম থাকা, নিয়মিত ক্লাসরুম স্পেস ও স্বেচ্ছাসেবক ধরে রাখার চ্যালেঞ্জ।',
 0, 12000.00, 50000.00, 33, 'active'),

(6, 'কোডিং ও প্রযুক্তি', 'Coding & Tech', '💻', 'Technology',
 'সফটওয়্যার আর্কিটেক্ট, ফুল-স্ট্যাক ইঞ্জিনিয়ার এবং এআই/সাস (AI/SaaS) বিল্ডার হিসেবে বিশ্বমানের ডিজিটাল পণ্য তৈরি করার পৃথিবী। স্কেলেবল সিস্টেম ডিজাইন ও অটোমেশন।',
 'ফ্রিল্যান্স টেক কনসালটেন্ট, হোয়াইট-লেবেল ওয়েব সলিউশন বা ওয়েব ডেভেলপমেন্ট মেন্টরশিপ।',
 150000.00, 18000.00,
 'দ্রুত পরিবর্তনশীল প্রযুক্তি, বার্নআউট, মার্কেটিং ও প্রথম পেইং কাস্টমার পাওয়ার চ্যালেঞ্জ।',
 0, 42000.00, 150000.00, 50, 'active'),

(7, 'ভ্রমণ ও অনুসন্ধান', 'Travel & Exploration', '✈️', 'Travel',
 'সোলো ট্রাভেলার ও ডকুমেন্টারি ক্রিয়েটর হিসেবে বাংলাদেশসহ বিশ্বের নানা দেশ ঘুরে দেখা, দেশভিত্তিক ট্রাভেল বাকেট লিস্ট, আইটিনারারি ও গল্প সংরক্ষণের পৃথিবী।',
 'ট্রাভেল ব্লগিং, স্টক ফটোগ্রাফি/ফুটেজ বিক্রি ও বাজেট ট্যুর প্ল্যানিং কনসালটেন্সি।',
 55000.00, 35000.00,
 'ভিসা ও পাসপোর্ট জটিলতা, মুদ্রাস্ফীতি/বাজেট সীমাবদ্ধতা, একা ভ্রমণে নিরাপত্তা ও স্বাস্থ্য ঝুঁকি।',
 0, 48000.00, 300000.00, 29, 'exploring'),

(8, 'বাইক রাইডার ও মোটরভ্লগার', 'Bike Rider & Motovlogger', '🏍️', 'Adventure',
 'বাংলাদেশের পাহাড়, সমুদ্র ও অজানা রাস্তাগুলো বাইকে ঘুরে মোটরভ্লগ তৈরি করা। সেফটি গিয়ার, অ্যাকশন ক্যামেরা, ফুয়েল ও মেইনটেন্যান্স ফান্ডসহ সুশৃঙ্খল রাইডিং জীবন।',
 'অটোমোবাইল গিয়ার রিভিউয়ার, রাইডিং সেফটি অ্যাডভোকেট বা বাইক এক্সেসরিজ অ্যাফিলিয়েট স্টোর।',
 40000.00, 14000.00,
 'সড়ক দুর্ঘটনার ঝুঁকি, বৈরী আবহাওয়া, ক্যামেরা ও বাইক মেইনটেন্যান্সের উচ্চ খরচ, চ্যানেল গ্রোথ ধীর হওয়া।',
 0, 32000.00, 110000.00, 36, 'active'),

(9, 'শিক্ষক ও প্রাইভেট টিউটর', 'Teacher & Private Tutor', '📚', 'Education',
 'ইংরেজি গ্রামার, গণিত ও আইসিটির নির্ভরযোগ্য শিক্ষক ও প্রাইভেট টিউটর। গোছানো হোয়াইটবোর্ড ক্লাস, প্রিন্টেড গ্রামার শিট ও ব্যক্তিগত মেন্টরিংয়ের মাধ্যমে শিক্ষার্থীদের গড়ে তোলা।',
 'রেকর্ডেড অনলাইন কোর্স, প্রিন্টেড নোট/বই বিক্রি এবং ইউটিউবে ফ্রি এডুকেশন চ্যানেল পরিচালনা।',
 50000.00, 7500.00,
 'পরীক্ষার মৌসুমে শিক্ষার্থী সংখ্যা ওঠানামা, গলা ও শারীরিক ক্লান্তি, সময় সীমাবদ্ধতায় স্কেলিং কঠিন।',
 0, 14000.00, 30000.00, 56, 'active'),

(10, 'কনটেন্ট ক্রিয়েটর ও গেমার', 'Content Creator & Gamer', '🎮', 'Media & Gaming',
 'MrBeast-স্টাইল চ্যালেঞ্জিং ইউটিউব ভিডিও এবং প্রো গেমার / GTA V RP ও FiveM স্ট্রিমার হওয়ার সমান্তরাল পৃথিবী। শক্তিশালী পিসি, RTX 3050, Maono PD200X ও ডুয়াল মনিটর সেটআপ।',
 'ভিডিও এডিটিং এজেন্সি, থাম্বনেইল ডিজাইন সার্ভিস, গেমিং সার্ভার অ্যাডমিনিস্ট্রেশন বা ডিসকর্ড কমিউনিটি ম্যানেজমেন্ট।',
 95000.00, 16000.00,
 'অ্যালগরিদম পরিবর্তন, হার্ডওয়্যার আপগ্রেডের উচ্চ খরচ, দীর্ঘসময় বসে থাকার স্বাস্থ্য ঝুঁকি, কপিরাইট ইস্যু।',
 0, 55000.00, 165000.00, 40, 'active'),

(11, 'খাদ্য ও কৃষি-ব্যবসা', 'Food & Agro-Business', '🥥', 'Business',
 'ব্র্যান্ডেড ব্যানানা চিপস, হানি নাটস এবং গ্রিন কোকোনাট / ডাব দই ও ডাব-ভিত্তিক প্রিমিয়াম গুরমেট পণ্যের নিজস্ব ফুড ব্র্যান্ড গড়ে তোলার স্বপ্ন।',
 'হোমমেড হেলদি স্ন্যাকস সাবস্ক্রিপশন বক্স, স্থানীয় ক্যাফেতে বি-টু-বি সাপ্লাই ও প্রি-অর্ডার মডেল।',
 110000.00, 48000.00,
 'কাঁচামালের পচনশীলতা, বিএসটিআই/ফুড সেফটি অনুমোদন, প্যাকেজিং খরচ ও ডিস্ট্রিবিউশন নেটওয়ার্ক চ্যালেঞ্জ।',
 0, 28000.00, 140000.00, 25, 'exploring'),

(12, 'বিশ্ব ও স্থানীয় কৃষি', 'Global & Local Farming', '🌍', 'Agriculture',
 'দীর্ঘমেয়াদে আফ্রিকায় জমি কিনে বৃহৎ পরিসরে কৃষি খামার গড়ার স্বপ্ন প্রকল্প, এবং স্বল্পমেয়াদে বাংলাদেশে আলু ও ভুট্টা চাষের মাধ্যমে বাস্তব অভিজ্ঞতা ও পুঁজি তৈরি করা।',
 'এগ্রো-ট্রেডিং (মৌসুমি ফসল সংরক্ষণ ও পাইকারি বিক্রি) বা চুক্তিভিত্তিক ফার্মিং (Contract Farming)।',
 180000.00, 65000.00,
 'বৈদেশিক জমি কেনার আইনি জটিলতা, আবহাওয়া ও রোগবালাই, কোল্ড স্টোরেজ সংকট ও বাজারদর পতন।',
 0, 60000.00, 500000.00, 21, 'exploring'),

(13, 'অ্যাপ বিল্ডার ও সফটওয়্যার স্টুডিও', 'App Builder & Software Studio', '📱', 'Technology',
 'নিজস্ব মোবাইল ও ওয়েব অ্যাপ তৈরির সফটওয়্যার স্টুডিও। ফিচার প্ল্যানিং চেকলিস্ট (MVP vs Core vs Future), টেক স্ট্যাক নোটস এবং আর্কিটেকচারাল ব্লকার ম্যানেজমেন্টের কেন্দ্র।',
 'ইন্ডি হ্যাকিং মাইক্রো-টুলস, প্লাগিন/টেমপ্লেট মার্কেটপ্লেস বিক্রি ও ক্লায়েন্টদের জন্য MVP বিল্ডিং সার্ভিস।',
 200000.00, 24000.00,
 'স্কোপ ক্রিপ (অতিরিক্ত ফিচার যোগ), সলো ডেভেলপার হিসেবে সময় ব্যবস্থাপনা, ডিস্ট্রিবিউশন ও ইউজার রিটেনশন।',
 0, 38000.00, 120000.00, 44, 'active'),

(14, 'ডাব দই ক্লাউড কিচেন স্পার্ক', 'Dab Doi Cloud Kitchen Spark', '🍨', 'Business',
 'হঠাৎ আসা আইডিয়া: শুধু উইকেন্ডে প্রি-অর্ডার ভিত্তিতে স্বাস্থ্যকর ও খাঁটি ডাব দই (Green Coconut Pudding) তৈরি করে লোকাল ডেলিভারি শুরু করা — বড় দোকান ছাড়াই ব্র্যান্ড ভ্যালিডেশন।',
 'বিয়ে, জন্মদিন ও কর্পোরেট ইভেন্টের জন্য স্পেশাল ডেজার্ট ক্যাটারিং।',
 35000.00, 15000.00,
 'ডেলিভারির সময় ঠান্ডা রাখা, মৌসুমি ডাবের দাম বৃদ্ধি, দ্রুত নষ্ট হওয়ার ঝুঁকি।',
 1, 5000.00, 20000.00, 25, 'exploring'),

(15, 'স্টাডি প্ল্যানার মাইক্রো-সাস', 'Bangla Study Planner Micro-SaaS', '✨', 'Technology',
 'হঠাৎ আসা আইডিয়া: বাংলাভাষী বিশ্ববিদ্যালয় ও বিসিএস/ভর্তি পরীক্ষার্থীদের জন্য হালকা ওয়েব অ্যাপ যেখানে সিলেবাস ট্র্যাকার, পোমোডোরো ও পরীক্ষার কাউন্টডাউন একসাথে থাকবে।',
 'ফ্রি ওয়েব টুল চালিয়ে অ্যাড/স্পনসরশিপ এবং প্রিন্টেবল পিডিএফ স্টাডি প্ল্যানার বিক্রি।',
 45000.00, 4000.00,
 'শিক্ষার্থীদের সাবস্ক্রিপশন ফি দিতে অনীহা, ফ্রি বিকল্পের সাথে প্রতিযোগিতা।',
 1, 3000.00, 15000.00, 33, 'exploring');

-- ----------------------------------------------------------------------------
-- SEED: ROADMAP STEPS
-- ----------------------------------------------------------------------------
INSERT INTO `roadmap_steps` (`universe_id`, `step_order`, `title`, `notes`, `target_date`, `status`) VALUES
-- Universe 1: Health & Medical
(1, 1, 'মেডিকেল ও হেলথ ম্যানেজমেন্ট ক্যারিয়ার রোডম্যাপ রিসার্চ', 'ডাক্তার বনাম ডায়াগনস্টিক উদ্যোক্তা—দুটি পথের সময় ও অর্থের তুলনামূলক বিশ্লেষণ নোট করা।', '2027-01-30', 'done'),
(1, 2, 'স্থানীয় ক্লিনিক ও ডায়াগনস্টিক সেন্টারের কস্ট মডেল সংগ্রহ', 'মেশিনারিজ, রিএজেন্ট, টেকনোলজিস্ট বেতন ও ভাড়ার আনুমানিক বাজেট তৈরি।', '2027-03-15', 'in_progress'),
(1, 3, 'বেসিক ফার্স্ট-এইড ও সিপিআর (CPR) সার্টিফিকেশন সম্পন্ন করা', 'কমিউনিটি হেলথ সচেতনতায় অংশ নেওয়ার আগে নিজেকে দক্ষ করা।', '2027-06-01', 'todo'),

-- Universe 2: Finance & Banking
(2, 1, 'পার্সোনাল ফাইন্যান্স ও ব্যাংকিং ফান্ডামেন্টালস রিভিশন', 'ব্যাংকিং অপারেশন, ক্রেডিট অ্যানালাইসিস ও ক্যাশ ম্যানেজমেন্ট বেসিকস।', '2027-01-20', 'done'),
(2, 2, 'এক্সেল ও ফাইন্যান্সিয়াল মডেলিং দক্ষতা বৃদ্ধি', 'পিভট টেবিল, ইএমআই ক্যালকুলেশন ও ক্যাশফ্লো স্টেটমেন্ট তৈরি।', '2027-03-01', 'in_progress'),

-- Universe 3: Music & Arts
(3, 1, 'দৈনিক ৩০ মিনিট সরগম ও কণ্ঠ সাধনা রুটিন', 'সকালে তানপুরা অ্যাপ দিয়ে ভূপালী ও যমন রাগের প্রাথমিক চর্চা।', '2026-12-31', 'done'),
(3, 2, 'গিটার কর্ড প্রোগ্রেশন ও রিদম প্র্যাকটিস', 'ওপেন কর্ড ও বেসিক স্ট্রামিং প্যাটার্ন নিখুঁত করা।', '2027-02-15', 'in_progress'),
(3, 3, 'প্রথম ৫টি অ্যাকোস্টিক কভার ভিডিও রেকর্ড ও প্রকাশ', 'সহজ বাংলা গান দিয়ে নিজের অডিয়েন্স তৈরি শুরু।', '2027-04-30', 'todo'),

-- Universe 4: Agriculture & Environment
(4, 1, 'স্থানীয় প্লাস্টিক রিসাইক্লিং পয়েন্ট ও বাজার জরিপ', 'কোথা থেকে বর্জ্য সংগ্রহ ও কোথায় ক্রাশড ফ্লেক্স বিক্রি হয় তার তালিকা।', '2027-02-10', 'in_progress'),
(4, 2, 'বর্ষায় ১০০টি ফলদ ও ছায়াদানকারী গাছ রোপণ পরিকল্পনা', 'উপযুক্ত জায়গা নির্বাচন ও চারা সংগ্রহের বাজেট।', '2027-06-20', 'todo'),

-- Universe 5: Spirituality & Education
(5, 1, 'গীতার মূল ১৮টি অধ্যায়ের সহজ বাংলা সারসংক্ষেপ নোট', 'তরুণ শিক্ষার্থীদের উপযোগী ভাষায় গল্প ও উদাহরণ সংযোজন।', '2027-01-25', 'done'),
(5, 2, 'সাপ্তাহিক ১ ঘণ্টার অনলাইন স্টাডি সার্কেল চালু করা', 'প্রথম ১০ জন আগ্রহী বন্ধু ও শিক্ষার্থীকে নিয়ে পাইলট সেশন।', '2027-03-05', 'in_progress'),

-- Universe 6: Coding & Tech
(6, 1, 'PHP 8, MySQL ও মডার্ন জাভাস্ক্রিপ্ট পোর্টফোলিও প্রজেক্ট সমাপ্তি', 'The Parallel Universes of Atosh অ্যাপটি হোস্টিংয়ে লাইভ করা।', '2027-01-10', 'done'),
(6, 2, 'সিস্টেম ডিজাইন ও এপিআই আর্কিটেকচার ডিপ-ডাইভ', 'ক্যাশিং, কুই, সিকিউরিটি ও ডাটাবেস ইনডেক্সিং অনুশীলন।', '2027-03-20', 'in_progress'),
(6, 3, 'প্রথম মাইক্রো-সাস প্রোডাক্ট লঞ্চ ও পেমেন্ট গেটওয়ে ইন্টিগ্রেশন', 'bKash/Nagad অথবা আন্তর্জাতিক পেমেন্টসহ MVP রিলিজ।', '2027-06-15', 'todo'),

-- Universe 7: Travel & Exploration
(7, 1, 'দেশভিত্তিক ট্রাভেল বাকেট লিস্ট ও আনুমানিক বাজেট তৈরি', 'প্রাথমিক তালিকা: ভারত, নেপাল, থাইল্যান্ড, ভিয়েতনাম, ইন্দোনেশিয়া।', '2027-01-15', 'done'),
(7, 2, 'পাসপোর্ট নবায়ন ও জরুরি ট্রাভেল ডকুমেন্ট ফোল্ডার গোছানো', 'ডিজিটাল কপি গুগল ড্রাইভে ব্যাকআপ রাখা।', '2027-02-28', 'in_progress'),
(7, 3, 'বাংলাদেশের ৩টি অফবিট জায়গায় সোলো ডকুমেন্টারি ট্রিপ', 'রিসার্চ, স্ক্রিপ্ট, শুটিং ও এডিটিং প্র্যাকটিস করে পোর্টফোলিও তৈরি।', '2027-05-15', 'todo'),
(7, 4, 'প্রথম আন্তর্জাতিক বাজেট সোলো ট্রিপ (নেপাল / ভারত)', '৭ দিনের কমপ্যাক্ট আইটিনারারি ও প্রতিদিনের খরচ লগ করা।', '2027-11-10', 'todo'),

-- Universe 8: Bike Rider & Motovlogger
(8, 1, 'সার্টিফায়েড ফুল-ফেস হেলমেট ও রাইডিং জ্যাকেট কেনা', 'DOT/ECE সার্টিফিকেশন চেক করে সেফটি গিয়ারে কোনো আপস না করা।', '2027-01-20', 'done'),
(8, 2, 'হেলমেট চিন মাউন্ট ও অ্যাকশন ক্যামেরা সেটআপ টেস্ট', 'বাতাসের শব্দ কমানোর জন্য এক্সটার্নাল মাইক ও ডেডক্যাট টেস্ট।', '2027-02-25', 'in_progress'),
(8, 3, 'ফুয়েল ও বাইক মেইনটেন্যান্স ইমার্জেন্সি ফান্ড তৈরি', 'প্রতি মাসে আলাদা ২,০০০৳ রিজার্ভ ফান্ডে জমা রাখা।', '2027-04-01', 'todo'),
(8, 4, 'প্রথম লং রাইড মোটরভ্লগ সিরিজ শুট ও এডিট', 'রুট প্ল্যান, ব্রেক পয়েন্ট ও সেফটি চেকলিস্টসহ ১০ মিনিটের এপিসোড।', '2027-05-20', 'todo'),

-- Universe 9: Teacher & Private Tutor
(9, 1, 'ইংরেজি গ্রামার ও বেসিক ফাউন্ডেশনের প্রিন্টেড শিট তৈরি', 'Tense, Voice, Narration ও Vocabulary-এর পরিষ্কার হ্যান্ডআউট।', '2026-12-28', 'done'),
(9, 2, 'হোয়াইটবোর্ড, মার্কার ও ক্লাসরুম সেটআপ সম্পন্ন করা', 'ভালো আলো ও পরিষ্কার বসার ব্যবস্থা নিশ্চিত করা।', '2027-01-05', 'done'),
(9, 3, 'প্রথম ব্যাচে ৮-১০ জন নিয়মিত শিক্ষার্থী যুক্ত করা', 'স্থানীয় অভিভাবকদের সাথে যোগাযোগ ও ফ্রি ডেমো ক্লাস নেওয়া।', '2027-02-10', 'in_progress'),
(9, 4, 'প্রতি ব্যাচের সিলেবাসের রেকর্ডেড ব্যাকআপ তৈরি', 'কেউ ক্লাস মিস করলে ভিডিও দেখে কভার করতে পারবে।', '2027-04-15', 'todo'),

-- Universe 10: Content Creator & Gamer
(10, 1, 'গেমিং ও স্ট্রিমিং পিসি স্পেক্স ফাইনাল ও বাজেট প্ল্যান', 'RTX 3050, ভালো পাওয়ার সাপ্লাই, ১৬/৩২ জিবি র‍্যাম ও এসএসডি।', '2027-01-10', 'done'),
(10, 2, 'Maono PD200X মাইক্রোফোন ও বেসিক অডিও ট্রিটমেন্ট সেটআপ', 'স্ট্রিমিং ও ভয়েসওভারের জন্য ক্রিস্টাল ক্লিয়ার অডিও কনফিগারেশন।', '2027-02-12', 'in_progress'),
(10, 3, 'OBS Studio ও ডুয়াল মনিটর স্ট্রিমিং ওয়ার্কফ্লো তৈরি', 'GTA V RP / FiveM স্ট্রিমের জন্য ওভারলে, অ্যালার্ট ও চ্যাট বট।', '2027-03-25', 'todo'),
(10, 4, 'সপ্তাহে ১টি বড় চ্যালেঞ্জিং ইউটিউব ভিডিও ও ৩টি শর্টস রুটিন', 'থাম্বনেইল হুক ও প্রথম ৩০ সেকেন্ডের রিটেনশনে সর্বোচ্চ গুরুত্ব।', '2027-05-01', 'todo'),

-- Universe 11: Food & Agro-Business
(11, 1, 'ব্যানানা চিপস ও হানি নাটসের রেসিপি ও শেলফ-লাইফ টেস্ট', 'তেল, মচমচে ভাব ও এয়ারটাইট প্যাকেজিংয়ে কতদিন ভালো থাকে পরীক্ষা।', '2027-01-28', 'done'),
(11, 2, 'ডাব দই ও ডাব-ভিত্তিক গুরমেট আইটেমের স্যাম্পলিং', 'বন্ধু ও পরিবারের ২০ জনকে খাইয়ে স্বাদ ও দামের ফিডব্যাক সংগ্রহ।', '2027-03-10', 'in_progress'),
(11, 3, 'ব্র্যান্ড নাম, লোগো, লেবেল ও ফুড-গ্রেড প্যাকেজিং চূড়ান্ত করা', 'ব্যাচ কোড, মেয়াদোত্তীর্ণ তারিখ ও পুষ্টিগুণ তালিকা নিশ্চিত করা।', '2027-04-25', 'todo'),

-- Universe 12: Global & Local Farming
(12, 1, 'বাংলাদেশে আলু ও ভুট্টা চাষের একরপ্রতি খরচ ও লাভের হিসাব', 'বীজ, সার, সেচ, শ্রমিক ও সংরক্ষণের বিস্তারিত বাজেট শিট।', '2027-01-18', 'done'),
(12, 2, 'স্থানীয় ১ বিঘা জমিতে পাইলট ভুট্টা/আলু চাষ শুরু', 'অভিজ্ঞ কৃষকের তত্ত্বাবধানে হাতে-কলমে মাঠের অভিজ্ঞতা অর্জন।', '2027-03-01', 'in_progress'),
(12, 3, 'আফ্রিকার সম্ভাবনাময় কৃষি দেশগুলোর (কেনিয়া, উগান্ডা, তানজানিয়া) আইনি ও ভিসা রিসার্চ', 'বিদেশি নাগরিকদের জমি লিজ বনাম মালিকানা নিয়মকানুন নোট করা।', '2027-08-30', 'todo'),

-- Universe 13: App Builder & Software Studio
(13, 1, 'স্টুডিওর মূল ভিশন ও প্রবলেম ডিসকভারি টেমপ্লেট তৈরি', 'নতুন যেকোনো অ্যাপ আইডিয়া যাচাই করার ৫-প্রশ্নের চেকলিস্ট।', '2027-01-08', 'done'),
(13, 2, 'MVP vs Core vs Future ফিচার স্কোপিং সিস্টেম চালু', 'প্রতিটি প্রজেক্ট প্রথম ৩০ দিনের মধ্যে লঞ্চ করার শৃঙ্খলা।', '2027-02-01', 'done'),
(13, 3, 'রিইউজেবল Auth, Billing ও Admin UI স্টার্টার কিট তৈরি', 'প্রতি নতুন অ্যাপে শুরু থেকে সময় বাঁচানোর নিজস্ব বয়লারপ্লেট।', '2027-03-30', 'in_progress'),
(13, 4, 'প্রথম পাবলিক অ্যাপ স্টুডিও পোর্টফোলিও লঞ্চ', 'কেস স্টাডি ও ডেমো লিংকসহ ক্লায়েন্ট ও ইউজারদের জন্য লাইভ।', '2027-06-10', 'todo'),

-- Bonus Sparks
(14, 1, 'শুক্রবারে ২০ কাপ ডাব দই প্রি-অর্ডার পাইলট রান', 'ফেসবুক গ্রুপ ও কাছের বন্ধুদের মাঝে প্রি-অর্ডার পোস্ট।', '2027-01-22', 'in_progress'),
(15, 1, 'বাংলা স্টাডি প্ল্যানারের ওয়্যারফ্রেম স্কেচ তৈরি', 'খাতা-কলমে ৩টি মূল স্ক্রিন (Dashboard, Subjects, Pomodoro) ডিজাইন।', '2027-02-05', 'in_progress');

-- ----------------------------------------------------------------------------
-- SEED: OBSTACLES & CHALLENGES
-- ----------------------------------------------------------------------------
INSERT INTO `obstacles` (`universe_id`, `obstacle_title`, `severity`, `solution_plan`, `status`) VALUES
(1, 'উচ্চ পুঁজি ও দীর্ঘমেয়াদী মেডিকেল লাইসেন্সিং প্রক্রিয়া', 'high', 'একা শুরু না করে পার্টনারশিপ মডেল এবং শুরুতে ছোট ডায়াগনস্টিক কালেকশন পয়েন্ট দিয়ে ধাপে ধাপে আগানো।', 'open'),
(3, 'ফ্ল্যাটে বাদ্যযন্ত্র চর্চায় শব্দের কারণে প্রতিবেশীদের আপত্তি', 'medium', 'নির্দিষ্ট সময়ে চর্চা করা, গিটারের সাউন্ডহোল প্লাগ ও সস্তা অ্যাকোস্টিক ফোম প্যানেল ব্যবহার।', 'mitigated'),
(6, 'কাজ ও ব্যক্তিগত প্রজেক্টের মাঝে সময় ব্যবস্থাপনার সংকট', 'medium', 'প্রতিদিন রাত ৯টা-১১টা ফিক্সড ডিপ-ওয়ার্ক ব্লক নির্ধারণ এবং সপ্তাহান্তে ৪ ঘণ্টা রিভিউ।', 'mitigated'),
(7, 'একসাথে অনেক দেশ ঘোরার বাজেট সংকট', 'high', 'আলাদা ট্রাভেল সেভিংস ফান্ড তৈরি এবং প্রথমে কম খরচের দেশভিত্তিক (স্লো ট্রাভেল) পরিকল্পনা।', 'open'),
(8, 'মহাসড়কে সড়ক নিরাপত্তা ও দুর্ঘটনার ঝুঁকি', 'high', 'রাতের রাইড এড়িয়ে চলা, গতি সীমিত রাখা, সম্পূর্ণ সার্টিফায়েড গিয়ার পরা ও নিয়মিত ব্রেক-টায়ার চেক।', 'mitigated'),
(8, 'বর্ষায় অ্যাকশন ক্যামেরা ও অডিওতে পানির ক্ষতি', 'medium', 'ওয়াটারপ্রুফ কেসিং, সিলিকা জেল পাউচ ও রিজার্ভ ব্যাটারি ব্যবহার।', 'open'),
(9, 'পরীক্ষার পর শিক্ষার্থী সংখ্যা হঠাৎ কমে যাওয়া (Student Fluctuation)', 'high', 'একাধিক শ্রেণির ব্যাচ রাখা এবং মৌসুমহীন স্কিল-বেসড স্পোকেন/গ্রামার কোর্স যুক্ত করা।', 'mitigated'),
(9, 'ফটোকপি ও প্রিন্টিং খরচ বেড়ে যাওয়া', 'low', 'সফটকপি পিডিএফ নোট শেয়ার করা ও সিজনাল বাল্ক প্রিন্টিংয়ে ডিসকাউন্ট নেওয়া।', 'resolved'),
(10, 'পিসি আপগ্রেড ও ডুয়াল মনিটর সেটআপের বড় প্রাথমিক খরচ', 'high', 'একবারে সব না কিনে পর্যায়ক্রমে কেনা: আগে GPU ও মাইক্রোফোন, এরপর দ্বিতীয় মনিটর ও কনসোল।', 'open'),
(10, 'GTA V RP / FiveM স্ট্রিমিংয়ে প্রথমদিকে ভিউয়ার কম থাকা', 'medium', 'প্রতিটি স্ট্রিম থেকে মজার ৩০-৬০ সেকেন্ডের ক্লিপ কেটে YouTube Shorts ও Reels-এ পোস্ট করা।', 'open'),
(11, 'ডাব দই ও তাজা পণ্যের কম শেলফ-লাইফ ও কোল্ড চেইন সমস্যা', 'high', 'ইনভেন্টরি জমিয়ে না রেখে প্রি-অর্ডার ও ব্যাচভিত্তিক প্রোডাকশন চালু করা।', 'open'),
(12, 'আফ্রিকায় বিদেশিদের জমি কেনার আইনি সীমাবদ্ধতা ও প্রতারণার ঝুঁকি', 'high', 'কোনো সরাসরি পেমেন্ট করার আগে সরকারি ভূমি অফিস, দূতাবাস ও স্থানীয় আইনজীবীর মাধ্যমে ভেরিফিকেশন।', 'open'),
(12, 'বাংলাদেশে আলুর বাজারদর হঠাৎ পড়ে যাওয়া', 'medium', 'কোল্ড স্টোরেজ স্লট অগ্রিম বুকিং ও সরাসরি প্রক্রিয়াজাতকারী কোম্পানির সাথে কন্ট্রাক্ট করা।', 'open'),
(13, 'আর্কিটেকচারাল ব্লকার: বারবার টেক স্ট্যাক পরিবর্তনের প্রবণতা', 'medium', 'লঞ্চ না হওয়া পর্যন্ত টেক স্ট্যাক লক রাখা (PHP/MySQL বা নির্বাচিত ফ্রেমওয়ার্ক) ও সহজ ডিজাইন বেছে নেওয়া।', 'mitigated'),
(14, 'ডেলিভারি রাইডারের কারণে ডাব দইয়ের মান নষ্ট হওয়া', 'medium', 'ইনসুলেটেড কুলার ব্যাগ ও শক্ত ফুড-গ্রেড কাপ ব্যবহার করা।', 'open');

-- ----------------------------------------------------------------------------
-- SEED: APP FEATURES (Especially for App Builder, Coding & Tech, Micro-SaaS)
-- ----------------------------------------------------------------------------
INSERT INTO `app_features` (`universe_id`, `feature_name`, `priority`, `status`, `notes`) VALUES
-- Universe 13: App Builder & Software Studio
(13, 'ইউজার অথেন্টিকেশন ও রোল-বেসড ড্যাশবোর্ড', 'mvp', 'completed', 'Admin ও Guest ভিউ সহ সিকিউর PHP সেশন ও CSRF প্রোটেকশন।'),
(13, 'ফিচার প্ল্যানিং চেকলিস্ট (MVP / Core / Future)', 'mvp', 'completed', 'প্রজেক্ট অনুযায়ী প্রায়োরিটি ও স্ট্যাটাস ফিল্টারিং।'),
(13, 'টেক স্ট্যাক ও আর্কিটেকচারাল ব্লকার নোটবুক', 'core', 'building', 'প্রতিটি অ্যাপের ডেটাবেস ডিজাইন, এপিআই ডক ও রিস্ক লগ রাখার প্যানেল।'),
(13, 'অটোমেটেড প্রজেক্ট রিলিজ চেকলিস্ট ও চ্যাঞ্জলগ', 'core', 'planned', 'হোস্টিং আপলোডের আগে সিকিউরিটি ও পারফরম্যান্স ভেরিফিকেশন।'),
(13, 'AI-ভিত্তিক স্পেসিফিকেশন জেনারেটর ও সময় অনুমান', 'future', 'planned', 'এক লাইনের আইডিয়া থেকে স্বয়ংক্রিয় MVP রোডম্যাপ প্রস্তাব।'),
(13, 'টিম কোলাবোরেশন ও পাবলিক রোডম্যাপ ভোটিং পেজ', 'future', 'planned', 'ব্যবহারকারীরা কোন ফিচার আগে চায় তা ভোট দিতে পারবে।'),

-- Universe 6: Coding & Tech
(6, 'মাল্টি-ল্যাঙ্গুয়েজ (বাংলা/ইংরেজি) UI ইঞ্জিন', 'mvp', 'completed', 'রিফ্রেশ ছাড়াই ইনস্ট্যান্ট ভাষা পরিবর্তন ও LocalStorage পার্সিস্টেন্স।'),
(6, 'প্রিন্টেবল A4 ব্লুপ্রিন্ট ও বাজেট ইনভয়েস জেনারেটর', 'mvp', 'completed', 'ব্রাউজার থেকে সরাসরি Save as PDF সাপোর্ট।'),
(6, 'লাইভ ফাইন্যান্সিয়াল সেভিংস ও রিমেইনিং ফান্ড ট্র্যাকার', 'core', 'building', 'ইকুইপমেন্ট খরচের সাথে অটো-ক্যালকুলেশন।'),
(6, 'ক্লাউড অটো-ব্যাকআপ ও JSON এক্সপোর্ট/ইমপোর্ট', 'future', 'planned', 'সম্পূর্ণ ডেটাবেসের নিরাপদ পোর্টেবল ব্যাকআপ।'),

-- Universe 15: Bangla Study Planner Micro-SaaS
(15, 'সিলেবাস ও অধ্যায়ভিত্তিক প্রগ্রেস চেকলিস্ট', 'mvp', 'building', 'বিসিএস ও বিশ্ববিদ্যালয় ভর্তি পরীক্ষার্থীদের জন্য।'),
(15, 'পোমোডোরো ফোকাস টাইমার ও দৈনিক স্ট্রিক', 'core', 'planned', '২৫/৫ মিনিট ফোকাস সেশন ও অডিও অ্যালার্ট।'),
(15, 'সাপ্তাহিক প্রগ্রেস রিপোর্ট পিডিএফ ডাউনলোড', 'future', 'planned', 'বন্ধু বা মেন্টরের সাথে শেয়ার করার জন্য।');

-- ----------------------------------------------------------------------------
-- SEED: EQUIPMENT / BUCKET LIST ITEMS
-- ----------------------------------------------------------------------------
INSERT INTO `equipment_items` (`universe_id`, `item_name`, `estimated_cost`, `actual_cost`, `status`, `priority`, `notes`) VALUES
-- Universe 3: Music & Arts
(3, 'অ্যাকোস্টিক গিটার (Yamaha / Fender Beginner)', 12000.00, 11500.00, 'purchased', 'high', 'নিয়মিত চর্চা চলছে।'),
(3, 'পোর্টেবল হারমোনিয়াম (৯ স্টপার)', 18500.00, 0.00, 'pending', 'high', 'ভোকাল ও সরগম শেখানোর জন্য।'),
(3, 'তবলা সেট (দায়ান-বায়ান ও ব্যাগ)', 14000.00, 0.00, 'pending', 'medium', 'ক্ল্যাসিক্যাল তাল অনুশীলন।'),

-- Universe 6: Coding & Tech
(6, 'মেকানিক্যাল কিবোর্ড ও এরগোনোমিক মাউস', 6500.00, 6200.00, 'purchased', 'medium', 'দীর্ঘসময় কোডিংয়ের জন্য আরামদায়ক।'),
(6, 'ডোমেইন ও Hostinger ক্লাউড/শেয়ার্ড হোস্টিং (১ বছর)', 8500.00, 0.00, 'pending', 'high', 'লাইভ পোর্টফোলিও ও প্রজেক্ট ডিপ্লয়মেন্ট।'),

-- Universe 7: Travel & Exploration
(7, '৫৫ লিটার ওয়াটারপ্রুফ ট্রাভেল ব্যাকপ্যাক', 6500.00, 6000.00, 'purchased', 'high', 'সোলো ব্যাকপ্যাকিংয়ের জন্য হালকা ও টেকসই।'),
(7, 'পাসপোর্ট ও ভিসা প্রসেসিং ফান্ড (প্রথম দেশ)', 28000.00, 0.00, 'pending', 'high', 'নেপাল/ভারত প্রথম আন্তর্জাতিক ট্রিপ।'),
(7, 'পোর্টেবল পাওয়ার ব্যাংক (20000mAh) ও ইউনিভার্সাল অ্যাডাপ্টার', 3500.00, 0.00, 'pending', 'medium', 'লম্বা জার্নিতে ফোন ও ক্যামেরা চার্জ।'),

-- Universe 8: Bike Rider & Motovlogger
(8, 'DOT/ECE সার্টিফায়েড ফুল-ফেস হেলমেট', 7500.00, 7200.00, 'purchased', 'high', 'সর্বোচ্চ নিরাপত্তা অগ্রাধিকার।'),
(8, 'অল-ওয়েদার রাইডিং জ্যাকেট (লেভেল-২ প্রোটেক্টর)', 9500.00, 0.00, 'pending', 'high', 'হাইওয়ে রাইডের জন্য অপরিহার্য।'),
(8, 'অ্যাকশন ক্যামেরা (GoPro / DJI Action + চিন মাউন্ট)', 28000.00, 0.00, 'pending', 'high', 'মোটরভ্লগিং মূল ক্যামেরা।'),
(8, 'রাইডিং গ্লাভস ও নি-গার্ড সেট', 3200.00, 3000.00, 'purchased', 'medium', 'হাত ও হাঁটুর সুরক্ষা।'),
(8, 'ফুয়েল ও বাইক মেইনটেন্যান্স রিজার্ভ ফান্ড', 15000.00, 0.00, 'pending', 'high', 'লং ট্যুর, ইঞ্জিন অয়েল ও টায়ার ব্যাকআপ।'),

-- Universe 9: Teacher & Private Tutor
(9, 'ম্যাগনেটিক হোয়াইটবোর্ড (৪×৩ ফুট) ও স্ট্যান্ড', 4200.00, 4000.00, 'purchased', 'high', 'ক্লাসরুমে পরিষ্কার লেখার জন্য।'),
(9, 'হোয়াইটবোর্ড মার্কার সেট ও ডাস্টার (রিফিলসহ)', 1200.00, 1100.00, 'purchased', 'high', 'কালো, নীল ও লাল কালার কোডিং।'),
(9, 'প্রিন্টেড ইংলিশ গ্রামার শিট (প্রথম ১০০ সেট)', 3500.00, 0.00, 'pending', 'high', 'শিক্ষার্থীদের হ্যান্ডআউট।'),
(9, 'ডিজিটাল ওয়ারলেস মাইক (ভিডিও ব্যাকআপ ক্লাসের জন্য)', 2800.00, 0.00, 'pending', 'low', 'রেকর্ডেড টিউটোরিয়াল অডিও।'),

-- Universe 10: Content Creator & Gamer
(10, 'পিসি আপগ্রেড (CPU, Motherboard, RAM 16/32GB, PSU)', 48000.00, 0.00, 'pending', 'high', 'ভিডিও এডিটিং ও FiveM RP স্মুথ পারফরম্যান্স।'),
(10, 'গ্রাফিক্স কার্ড: NVIDIA RTX 3050 8GB', 34000.00, 0.00, 'pending', 'high', 'GTA V RP স্ট্রিমিং ও NVENC এনকোডিংয়ের জন্য।'),
(10, 'মাইক্রোফোন: Maono PD200X USB/XLR ডাইনামিক মাইক', 9500.00, 9200.00, 'purchased', 'high', 'ভয়েসওভার ও স্ট্রিমিংয়ে ব্যাকগ্রাউন্ড নয়েজ কমানোর জন্য।'),
(10, 'ডুয়াল মনিটর সেটআপ (২৪″ FHD ১০০Hz+ × ২)', 32000.00, 0.00, 'pending', 'medium', 'একটিতে গেম, অন্যটিতে OBS ও লাইভ চ্যাট।'),
(10, 'গেমিং কনসোল (PS5 / Xbox Series S — ফিউচার গোল)', 38000.00, 0.00, 'pending', 'low', 'কনসোল এক্সক্লুসিভ গেমপ্লে কনটেন্ট।'),

-- Universe 11: Food & Agro-Business
(11, 'ব্যানানা চিপস স্লাইসার ও হেভি-ডিউটি ফ্রায়ার', 16000.00, 0.00, 'pending', 'high', 'সমান পুরুত্ব ও মচমচে মান বজায় রাখতে।'),
(11, 'ফুড-গ্রেড জিপলক পাউচ ও সিলিং মেশিন', 8500.00, 0.00, 'pending', 'high', 'হানি নাটস ও চিপস প্যাকেজিং।'),
(11, 'ডাব দই কাপ, ফয়েল সিল ও কুলার ডেলিভারি বক্স', 6500.00, 2200.00, 'pending', 'medium', 'গুরমেট ডাব ডেজার্ট লাইন।'),

-- Universe 12: Global & Local Farming
(12, 'বাংলাদেশে ১ বিঘা আলু ও ভুট্টা বীজ, সার ও সেচ ফান্ড', 45000.00, 0.00, 'pending', 'high', 'স্থানীয় পাইলট চাষাবাদ।'),
(12, 'মাটি পরীক্ষা কিট ও আধুনিক স্প্রেয়ার মেশিন', 7500.00, 0.00, 'pending', 'medium', 'ফলন ও সার অপ্টিমাইজেশন।'),
(12, 'আফ্রিকা ফার্মিং লিগ্যাল রিসার্চ ও ট্রাভেল সার্ভে ফান্ড', 150000.00, 0.00, 'pending', 'low', 'দীর্ঘমেয়াদী স্বপ্ন প্রকল্প।'),

-- Universe 13: App Builder & Software Studio
(13, 'GitHub / ডোমেইন ও ক্লাউড টেস্টিং সার্ভার', 6000.00, 5800.00, 'purchased', 'high', 'ডেভেলপমেন্ট ও স্টেজিং এনভায়রনমেন্ট।'),
(13, 'UI আইকন/অ্যাসেট ও ডিজাইন সিস্টেম লাইসেন্স', 4500.00, 0.00, 'pending', 'low', 'দ্রুত MVP প্রোটোটাইপিং।'),

-- Bonus Sparks
(14, 'প্রথম ব্যাচ ডাব, দুধ, আগার-আগার ও কাপ সংগ্রহ', 3500.00, 0.00, 'pending', 'high', '২০ কাপ ডাব দই পাইলট ব্যাচ।'),
(15, 'ডোমেইন নেম (.com) রেজিস্ট্রেশন', 1600.00, 0.00, 'pending', 'medium', 'স্টাডি প্ল্যানার মাইক্রো-সাস।');

-- ----------------------------------------------------------------------------
-- SEED: FACEBOOK GROUP INSPIRATIONS ("The Parallel Universe of Atosh")
-- ----------------------------------------------------------------------------
INSERT INTO `inspirations` (`universe_id`, `title`, `source_url`, `notes`) VALUES
(7, 'নেপালে কম খরচে ৭ দিনের সোলো ট্রিপ গাইড (গ্রুপ পোস্ট)', 'https://www.facebook.com/groups/', 'রাত্রিকালীন বাস, হোস্টেল বাজেট এবং পোখারা ভ্রমণের টিপস নোট করা হয়েছে।'),
(8, 'মোটরভ্লগারদের জন্য সেরা হেলমেট চিন মাউন্ট সেটআপ', 'https://www.facebook.com/groups/', 'বাতাসের শব্দ কমানোর জন্য স্পঞ্জ উইন্ডস্ক্রিন ব্যবহারের অভিজ্ঞতা।'),
(10, 'RTX 3050 দিয়ে GTA V RP ও FiveM অপ্টিমাইজড স্ট্রিমিং সেটিংস', 'https://www.facebook.com/groups/', 'OBS NVENC 1080p60FPS বিটরেট ৪৫০০-৬০০০ kbps।'),
(11, 'ছোট পুঁজিতে ব্যানানা চিপস ও ডাব দই ব্র্যান্ডিং স্টোরি', 'https://www.facebook.com/groups/', 'ক্লিন প্যাকেজিং ও ইনস্ট্যান্ট প্রি-অর্ডার দিয়ে প্রথম ১০০ কাস্টমার পাওয়ার গল্প।'),
(12, 'উগান্ডা ও কেনিয়ায় কৃষি উদ্যোগের অভিজ্ঞতা শেয়ারিং', 'https://www.facebook.com/groups/', 'প্রবাসী বাংলাদেশি কৃষি উদ্যোক্তার সাক্ষাৎকার ও জমি লিজের তথ্য।'),
(13, '৩০ দিনে ১টি MVP লঞ্চ করার ইন্ডি হ্যাকার ফ্রেমওয়ার্ক', 'https://www.facebook.com/groups/', 'প্রথমে বড় অ্যাপ না বানিয়ে একটি নির্দিষ্ট সমস্যার দ্রুত সমাধান তৈরি করা।'),
(3, 'সকালের সরগম রেওয়াজ ও গলা প্রস্তুত করার সহজ কৌশল', 'https://www.facebook.com/groups/', 'প্রতিদিন ২০ মিনিট অভ্যাস করলে ৩ মাসে উল্লেখযোগ্য উন্নতি।'),
(9, 'ইংরেজি গ্রামার সহজভাবে শেখানোর ভিজ্যুয়াল চার্ট আইডিয়া', 'https://www.facebook.com/groups/', 'শিক্ষার্থীদের মুখস্থ না করিয়ে বাস্তব উদাহরণ দিয়ে শেখানোর পদ্ধতি।');

-- ============================================================================
-- V2 EXTENSION: SYNC SPARKS, SITE SETTINGS & 7 NEW UNIVERSES (IDs 16-22)
-- ============================================================================
UPDATE `universes` SET `universe_type` = 'idea_spark' WHERE `is_idea_spark` = 1;

INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('schema_version', '2.0.0'),
('site_name_bn', 'দ্য প্যারালাল ইউনিভার্স অফ অতশ'),
('site_name_en', 'The Parallel Universes of Atosh'),
('owner_tagline_bn', 'সাইবার সিকিউরিটি, শিক্ষকতা, কৃষি, অতীত অধ্যায়, স্বপ্ন ও ইউটিউব জার্নির একক ব্লুপ্রিন্ট'),
('owner_tagline_en', 'Cybersecurity, Teaching, Farming, Past Chapters, Dreams & YouTube Journey'),
('fb_group_url', 'https://www.facebook.com/groups/'),
('youtube_channel_url', 'https://www.youtube.com/'),
('default_visibility', 'public');

INSERT INTO `universes`
(`id`, `title_bn`, `title_en`, `icon`, `category`, `universe_type`, `visibility`, `start_date`, `end_date`, `description`, `plan_b_alternative`, `livelihood_monthly_income`, `monthly_running_cost`, `risks_and_challenges`, `lifestyle_notes`, `is_idea_spark`, `allocated_savings`, `target_budget`, `progress_percent`, `status`) VALUES

(16, 'সাইবার সিকিউরিটি এক্সপার্ট', 'Cybersecurity Expert', '🔐', 'Cybersecurity', 'active_career', 'public', '2025-01-01', NULL,
 'এথিক্যাল হ্যাকিং, পেনিট্রেশন টেস্টিং, ওয়েব/অ্যাপ সিকিউরিটি অডিট, বাগ বাউন্টি এবং সাইবার সচেতনতা প্রশিক্ষণ নিয়ে তৈরি পেশাগত ইউনিভার্স। নিরাপদ ডিজিটাল সিস্টেম গড়ে তোলা ও বাস্তব কেস স্টাডি ডকুমেন্টেশন।',
 'সিকিউরিটি কনসালটেন্ট, SOC অ্যানালিস্ট, কর্পোরেট সাইবার অ্যাওয়ারনেস ট্রেইনার এবং ইউটিউবে বাংলা সাইবার সিকিউরিটি এডুকেটর।',
 120000.00, 12000.00,
 'দ্রুত পরিবর্তনশীল থ্রেট ল্যান্ডস্কেপ, সার্টিফিকেশনের উচ্চ খরচ, আইনি ও এথিক্যাল সীমা মেনে টেস্টিং পরিচালনার দায়িত্ব।',
 'রাতের শান্ত পরিবেশে ল্যাব প্র্যাকটিস, CTF চ্যালেঞ্জ, নোটবুক/ডকুমেন্টেশন ও নিরবচ্ছিন্ন শেখার ডিসিপ্লিনড লাইফস্টাইল।',
 0, 25000.00, 120000.00, 35, 'active'),

(17, 'মাশরুম চাষ', 'Mushroom Farming', '🍄', 'Agriculture', 'seasonal', 'public', NULL, NULL,
 'কম জায়গায় ও নিয়ন্ত্রিত আর্দ্রতায় ওয়েস্টার/মিল্কি মাশরুম চাষের বাস্তব অভিজ্ঞতা ও সিজনাল এগ্রো-ইউনিভার্স। স্পন সংগ্রহ থেকে শুরু করে চাষ, সংগ্রহ, প্যাকেজিং ও লোকাল মার্কেটে বিক্রি।',
 'ড্রাই মাশরুম পাউডার, মাশরুম আচার অথবা নতুন চাষিদের জন্য স্পন ও ট্রেনিং সাপ্লাই।',
 35000.00, 12000.00,
 'অতিরিক্ত তাপমাত্রা/আর্দ্রতা, ফাঙ্গাল কন্টামিনেশন, দ্রুত পচনশীলতা এবং স্থানীয় বাজারে ক্রেতা তৈরি করার চ্যালেঞ্জ।',
 'প্রতিদিন সকালে ও বিকেলে স্প্রে, তাপমাত্রা ও আর্দ্রতা চেক করার শান্ত, প্রকৃতি-ঘেঁষা রুটিন।',
 0, 5000.00, 30000.00, 20, 'exploring'),

(18, 'অফ-সিজনে আলু চাষ', 'Off-Season Potato Farming', '🥔', 'Agriculture', 'seasonal', 'public', NULL, NULL,
 'সাধারণ মৌসুমের বাইরে (অফ-সিজন) বিশেষ জাত ও ব্যবস্থাপনায় আলু চাষের সিজনাল কৃষি ইউনিভার্স। কম সরবরাহের সময়ে ভালো বাজারদর ধরার জন্য পরীক্ষামূলক চাষাবাদ ও খরচের হিসাব সংরক্ষণ।',
 'কন্ট্রাক্ট ফার্মিং, আগাম আলু বীজ সংরক্ষণ বা মৌসুমি সবজি/ভুট্টা চাষের সাথে রোটেশন।',
 60000.00, 28000.00,
 'অফ-সিজনে রোগবালাই ও অতিরিক্ত তাপ/বৃষ্টির ঝুঁকি, বীজের উচ্চ দাম এবং উপযুক্ত জমির পানি নিষ্কাশন ব্যবস্থা।',
 'ভোরবেলা মাঠে যাওয়া, কৃষকদের সাথে সরাসরি কাজ, মাটির গন্ধ ও মৌসুমি পরিকল্পনানির্ভর বাস্তববাদী লাইফস্টাইল।',
 0, 10000.00, 55000.00, 15, 'exploring'),

(19, 'কম্পিউটারের দোকান (৬ মাসের অধ্যায়)', 'Computer Shop — 6-Month Chapter', '🖥️', 'Business', 'past_chapter', 'private', '2025-01-01', '2025-06-30',
 'গত বছরের ৬ মাসের জন্য পরিচালিত কম্পিউটার দোকানের আলাদা ইউনিভার্স। সার্ভিসিং, এক্সেসরিজ বিক্রি, কাস্টমার ম্যানেজমেন্ট, দৈনিক ক্যাশফ্লো এবং বাস্তব ব্যবসা শেখার অভিজ্ঞতার ইতিহাস।',
 'অনলাইন টেক সার্ভিস/অর্ডার-বেসড পিসি বিল্ড, অথবা রিপেয়ার ও কনসালটেন্সি দিয়ে কম খরচে ব্যবসা পরিচালনা।',
 45000.00, 22000.00,
 'দোকান ভাড়া ও ইউটিলিটি খরচ, বাকি বিক্রি (বকেয়া), হার্ডওয়্যার মার্কেটের দামের ওঠানামা এবং দীর্ঘসময় দোকানে আটকে থাকা।',
 'সকাল থেকে রাত দোকানে কাস্টমার, প্রিন্টিং/সার্ভিসিং ও প্রতিদিনের হিসাব-নিকাশে ব্যস্ত উদ্যোক্তা লাইফস্টাইল। (সঠিক তারিখ ও হিসাব Admin Panel থেকে আপডেট করুন)',
 0, 0.00, 150000.00, 100, 'completed'),

(20, 'নগদে জব (৬ মাসের অধ্যায়)', 'Nagad Job — 6-Month Chapter', '💼', 'Career & Job', 'past_chapter', 'private', '2025-07-01', '2025-12-31',
 'নগদে ৬ মাসের চাকরির আলাদা ইউনিভার্স। কর্পোরেট/ফিল্ড অপারেশন অভিজ্ঞতা, টিমওয়ার্ক, মাসিক বেতন ও খরচ ব্যবস্থাপনা এবং সেই সময়ের ভিন্ন জীবনধারার স্মৃতি ও শিক্ষা সংরক্ষণ।',
 'ফিনটেক ও পেমেন্ট গেটওয়ে কনসালটেন্সি, ডিজিটাল বিজনেস ডেভেলপমেন্ট অথবা স্বাধীন টেক ক্যারিয়ার।',
 30000.00, 15000.00,
 'নির্দিষ্ট ডিউটি সময় ও টার্গেট চাপ, ব্যক্তিগত প্রজেক্টে সময় কম পাওয়া এবং একঘেয়ে রুটিন।',
 'সকালের ফিক্সড অফিস/ফিল্ড শিডিউল, সহকর্মীদের সাথে আড্ডা, মাসিক বেতন বাজেট ও শৃঙ্খলাবদ্ধ চাকরিজীবী লাইফস্টাইল। (সঠিক তারিখ ও হিসাব Admin Panel থেকে আপডেট করুন)',
 0, 0.00, 50000.00, 100, 'completed'),

(21, 'টেলিস্কোপ কেনার স্বপ্ন ও মিশন', 'Telescope Acquisition Mission', '🔭', 'Science & Space', 'goal_project', 'public', '2026-12-01', NULL,
 'রাতের আকাশ, চাঁদ, শনি/বৃহস্পতি গ্রহ ও গভীর মহাকাশ পর্যবেক্ষণের জন্য নিজের প্রথম ভালো মানের টেলিস্কোপ কেনার আলাদা মিশন ইউনিভার্স। মডেল রিসার্চ, বাজেট সেভিংস, প্রতিবন্ধকতা ও কেনার পর অ্যাস্ট্রো-ভিডিও তৈরি।',
 'শুরুতে ভালো মানের অ্যাস্ট্রোনমি বাইনোকুলার (10x50 বা 15x70) নিয়ে আকাশ চেনা ও বাজেট জমে গেলে ডবসোনিয়ান/রিফ্র্যাক্টর টেলিস্কোপ কেনা।',
 0.00, 1500.00,
 'বাংলাদেশে লাইট পলিউশন (আলোর দূষণ), উচ্চ আমদানি মূল্য, আসল/ভালো অপটিক্স পাওয়ার অসুবিধা ও বর্ষায় আর্দ্রতা/ছত্রাকের ঝুঁকি।',
 'ছাদে বসে তারার আকাশ দেখা, স্টার-চার্ট ও অ্যাপ দিয়ে গ্রহ খোঁজা, এবং অ্যাস্ট্রো-ফটোগ্রাফি শেখার কৌতূহলী ও প্রশান্ত লাইফস্টাইল।',
 0, 8000.00, 65000.00, 18, 'active'),

(22, 'ইউটিউব চ্যানেল ও সোশ্যাল মিডিয়া হাব', 'YouTube Channels & Social Media Hub', '📺', 'Media & Gaming', 'media_channel', 'public', '2026-12-01', NULL,
 'বিভিন্ন ইউনিভার্স (সাইবার সিকিউরিটি, টিচিং, মাশরুম/আলু চাষ, কম্পিউটার দোকান/নগদ জবের গল্প, টেলিস্কোপ ও লাইফ জার্নি) নিয়ে একাধিক ইউটিউব চ্যানেল পরিচালনা ও সোশ্যাল মিডিয়ায় শেয়ার করার কেন্দ্রীয় ইউনিভার্স।',
 'ফেসবুক পেজ, রিলস, শর্টস, ব্লগ ও নিউজলেটারে একই কনটেন্ট রি-পারপাস করে মাল্টি-প্ল্যাটফর্ম অডিয়েন্স গড়ে তোলা।',
 80000.00, 10000.00,
 'ধারাবাহিকতা বজায় রাখা, অ্যালগরিদম পরিবর্তন, শুটিং-এডিটিংয়ে অতিরিক্ত সময় লাগা এবং বার্নআউট।',
 'প্রতিটি অভিজ্ঞতা ও প্রজেক্টকে গল্পের মতো ডকুমেন্ট করা, স্ক্রিপ্ট-শুট-এডিট-পাবলিশ রুটিন ও কমিউনিটির সাথে সংযোগ।',
 0, 12000.00, 75000.00, 22, 'active');

INSERT INTO `roadmap_steps` (`universe_id`, `step_order`, `title`, `notes`, `target_date`, `status`) VALUES
(16, 1, 'ব্যক্তিগত পোর্টফোলিও ও সাইবার সিকিউরিটি ল্যাব সেটআপ', 'TryHackMe/HTB প্রোফাইল, OWASP Top 10 ও নিজস্ব PHP অ্যাপ অডিট।', '2027-01-31', 'in_progress'),
(16, 2, 'ওয়েব অ্যাপ পেনিট্রেশন টেস্টিং চেকলিস্ট ও নোটস তৈরি', 'প্রতিটি প্রজেক্টে সিকিউরিটি রিভিউ স্ট্যান্ডার্ড চালু করা।', '2027-03-15', 'todo'),
(16, 3, 'প্রথম সাইবার সিকিউরিটি টিউটোরিয়াল সিরিজ রেকর্ড করা', 'বাংলায় সাধারণ মানুষ ও ডেভেলপারদের জন্য সিকিউরিটি গাইড।', '2027-05-01', 'todo'),
(17, 1, 'ওয়েস্টার মাশরুম স্পন সোর্স ও ঘরের আর্দ্রতা পরীক্ষা', 'স্থানীয় বিশ্বস্ত স্পন সরবরাহকারীর তালিকা ও খরচ নোট।', '2027-02-01', 'todo'),
(17, 2, 'ছোট পরিসরে ১০-১৫ ব্যাগ পাইলট চাষ শুরু', 'লাভ-ক্ষতি ও দৈনিক যত্নের ব্লগ/ভিডিও ডকুমেন্টেশন।', '2027-03-10', 'todo'),
(18, 1, 'অফ-সিজন আলুর জাত ও মাটি প্রস্তুতি রিসার্চ', 'স্থানীয় কৃষি কর্মকর্তার সাথে পরামর্শ ও বীজের দাম যাচাই।', '2027-02-20', 'todo'),
(19, 1, '৬ মাসের অভিজ্ঞতা, লাভ-ক্ষতি ও শেখার সারাংশ ব্লগ লেখা', 'কম্পিউটার দোকানের ভালো দিক ও ভুলগুলো সংরক্ষণ করা।', '2027-01-15', 'in_progress'),
(20, 1, 'নগদ চাকরির ৬ মাসের অভিজ্ঞতা ও লাইফস্টাইল হিস্ট্রি লগ', 'কর্পোরেট অভিজ্ঞতা, স্কিল ও ভবিষ্যতের জন্য শিক্ষা নোট।', '2027-01-20', 'in_progress'),
(21, 1, 'বাংলাদেশে পাওয়া যায় এমন টেলিস্কোপ মডেল ও দাম তুলনা', 'Refractor vs Dobsonian (70mm/90mm/130mm) ও অপটিক্স মান যাচাই।', '2027-01-25', 'in_progress'),
(21, 2, 'আলাদা টেলিস্কোপ সেভিংস ফান্ড তৈরি ও মাসিক জমা শুরু', 'প্রতি মাসে নির্দিষ্ট পরিমাণ টাকা এই মিশনে বরাদ্দ রাখা।', '2027-02-28', 'todo'),
(21, 3, 'টেলিস্কোপ কেনা ও প্রথম চাঁদ/গ্রহ পর্যবেক্ষণ ভিডিও শুট', 'আনবক্সিং ও প্রথম রাতের আকাশের অভিজ্ঞতা ইউটিউবে শেয়ার।', '2027-08-30', 'todo'),
(22, 1, 'প্রতিটি চ্যানেলের নিশ, নাম ও প্লেলিস্ট স্ট্রাকচার চূড়ান্ত করা', 'Tech/Cyber, Agro/Life Stories, Space/Telescope ও Education।', '2027-01-30', 'in_progress'),
(22, 2, 'প্রথম ৫টি প্যারালাল ইউনিভার্স স্টোরি ভিডিও স্ক্রিপ্ট তৈরি', 'কম্পিউটার দোকান, নগদ জব, কৃষি ও টিচিং অভিজ্ঞতা নিয়ে গল্প।', '2027-03-10', 'todo');

INSERT INTO `equipment_items` (`universe_id`, `item_name`, `estimated_cost`, `actual_cost`, `status`, `priority`, `notes`) VALUES
(21, 'প্রাইমারি টেলিস্কোপ (যেমন: 90mm Refractor বা 130mm Dobsonian)', 45000.00, 0.00, 'pending', 'high', 'আপনার পছন্দ ও বাজারদর অনুযায়ী পরিবর্তনযোগ্য বাজেট।'),
(21, 'অতিরিক্ত আইপিস ও 2x Barlow Lens', 8500.00, 0.00, 'pending', 'medium', 'চাঁদ ও গ্রহের বিস্তারিত দৃশ্যের জন্য।'),
(21, 'ফোন অ্যাডাপ্টার মাউন্ট ও স্টেবল ট্রাইপড', 6500.00, 0.00, 'pending', 'medium', 'মোবাইল দিয়ে অ্যাস্ট্রো-ফটোগ্রাফি ও ভিডিও রেকর্ডিং।'),
(21, 'ড্রাই বক্স / সিলিকা জেল ও লেন্স ক্লিনিং কিট', 5000.00, 0.00, 'pending', 'low', 'বর্ষায় ফাঙ্গাস থেকে অপটিক্স রক্ষা করার জন্য।'),
(16, 'সিকিউরিটি ল্যাব ও সার্টিফিকেশন ফান্ড', 35000.00, 0.00, 'pending', 'high', 'কোর্স, ল্যাব সাবস্ক্রিপশন ও এক্সাম ভাউচার।'),
(17, 'মাশরুম স্পন, পলি ব্যাগ ও স্প্রেয়ার সেট', 8000.00, 0.00, 'pending', 'high', 'প্রাথমিক পাইলট ব্যাচ সেটআপ।'),
(22, 'ট্রাইপড, সফটবক্স লাইট ও ব্যাকআপ মাইক সেট', 12000.00, 0.00, 'pending', 'medium', 'একাধিক চ্যানেলের দ্রুত শুটিংয়ের জন্য।');

INSERT INTO `obstacles` (`universe_id`, `obstacle_title`, `severity`, `solution_plan`, `status`) VALUES
(21, 'বাজেট সংকট ও একসাথে বড় টাকা জোগাড়ের চাপ', 'high', 'মাসিক সেভিংস প্ল্যান করা এবং প্রয়োজনে আগে সেকেন্ড-হ্যান্ড/বাইনোকুলার দিয়ে শুরু করা।', 'open'),
(21, 'শহরের লাইট পলিউশন ও বর্ষায় মেঘলা আকাশ', 'medium', 'শীতকালে (নভেম্বর-ফেব্রুয়ারি) ও শহরের বাইরে ছাদ/গ্রামে পর্যবেক্ষণ সেশন করা।', 'open'),
(21, 'নকল বা নিম্নমানের অপটিক্স কেনার ঝুঁকি', 'medium', 'অভিজ্ঞ অ্যাস্ট্রোনমি গ্রুপের রিভিউ দেখে ও ট্রাস্টেড শপ থেকে যাচাই করে কেনা।', 'open'),
(16, 'বারবার নতুন টুল ও টেকনোলজির কারণে ফোকাস হারানো', 'medium', 'একবারে একটি টপিক (যেমন Web AppSec) ধরে ডিপ ল্যাব ও নোট তৈরি করা।', 'open'),
(17, 'ঘরে আর্দ্রতা ও ফাঙ্গাল কন্টামিনেশন নিয়ন্ত্রণ', 'medium', 'পরিষ্কার পরিবেশ, নিয়মিত স্প্রে ও বায়ুচলাচল নিশ্চিত করা।', 'open'),
(18, 'অফ-সিজনে অতিরিক্ত বৃষ্টি বা তাপমাত্রায় ফলন ক্ষতি', 'high', 'উঁচু জমি, ভালো ড্রেনেজ ও সঠিক রোগ প্রতিরোধী জাত নির্বাচন।', 'open'),
(22, 'একাধিক চ্যানেল একসাথে চালাতে গিয়ে অনিয়মিত আপলোড', 'high', 'একবারে একটি মেইন চ্যানেলে সপ্তাহে ১টি ভিডিও ফোকাস করে ব্যাচ শুটিং করা।', 'open');

-- ============================================================================
-- V2.2: ENRICH UNIVERSE #5 — FRIDAY MORNING GITA SCHOOL (SPIRITUALITY UNIVERSE)
-- ============================================================================
UPDATE `universes` SET
  `title_bn` = 'আধ্যাত্মিকতা ও শুক্রবার সকালের গীতা স্কুল',
  `title_en` = 'Spirituality & Friday Gita School',
  `universe_type` = 'active_career',
  `visibility` = 'public',
  `start_date` = '2022-01-01',
  `end_date` = NULL,
  `description` = 'গত ৪ বছর ধরে প্রতি শুক্রবার সকালে নিজের বাড়িতে এলাকার শিক্ষার্থীদের ফ্রিতে গীতা পাঠ, গান, নৈতিক শিক্ষা ও ধর্মগ্রন্থ শেখানোর আজীবন ব্রত। স্কুল, কলেজ ও সামাজিক অনুষ্ঠানে যেভাবে শুদ্ধভাবে গীতা পাঠ করতে হবে তা হাতে-কলমে শেখানো হয় এবং নিজেও নিয়মিত ধর্মগ্রন্থ শেখার চেষ্টা করি। পূর্বের প্রজেক্ট: "Learn English with Gita" এবং নিজের লেখা বই "Learn English with Ashtavakra Gita" (২০২৪ সালে ২০ জন শিক্ষার্থী ভর্তি)। বর্তমান লক্ষ্য: ৳৩০০ ভর্তি ফি ও ডকুমেন্টস (জন্ম নিবন্ধন, বাবা-মায়ের ভোটার আইডি ফটোকপি) সংগ্রহ করে সাউন্ড সিস্টেম কেনা ও সামনে সরস্বতী পূজা আয়োজন করা।',
  `lifestyle_notes` = 'শুক্রবার সকালের পবিত্র ও আনন্দময় রুটিন: ভোরবেলা প্রস্তুতি, বাড়িতে আসা শিক্ষার্থীদের গীতা পাঠ ও গান শেখানো, শেষে ভালোবাসার সাথে খিচুড়ি, চকলেট ও বিস্কুট খাওয়ানো। যতদিন জীবন আছে প্রতি শুক্রবার এটা চালিয়ে যাওয়ার অঙ্গীকার।',
  `risks_and_challenges` = 'নিয়মিত খিচুড়ি/প্রসাদ ও নাস্তার খরচ, সাউন্ড সিস্টেম ও পূজা আয়োজনের বাজেট, শিক্ষার্থীদের উপস্থিতি ও ডকুমেন্টস গুছিয়ে সংরক্ষণ করা।',
  `status` = 'active'
WHERE `id` = 5;

INSERT INTO `roadmap_steps` (`universe_id`, `step_order`, `title`, `notes`, `target_date`, `status`) VALUES
(5, 3, 'ভর্তি ফরম, জন্ম নিবন্ধন ও বাবা-মায়ের এনআইডি ফটোকপি সংগ্রহ', 'প্রতি শিক্ষার্থী ৳৩০০ ভর্তি ফি ও প্রয়োজনীয় ডকুমেন্টস নিয়ে রেজিস্ট্রেশন সম্পন্ন করা।', '2027-01-15', 'in_progress'),
(5, 4, 'গীতা স্কুলের জন্য সাউন্ড সিস্টেম কেনা', 'স্কুল/কলেজ/সামাজিক অনুষ্ঠানের গীতা পাঠ ও গানের প্র্যাকটিস এবং পূজার জন্য।', '2027-01-25', 'todo'),
(5, 5, 'সামনের সরস্বতী পূজা আয়োজন', 'শিক্ষার্থীদের অংশগ্রহণ, গীতা পাঠ, সংগীত ও প্রসাদ/খিচুড়ি আয়োজন।', '2027-02-10', 'todo');

INSERT INTO `equipment_items` (`universe_id`, `item_name`, `estimated_cost`, `actual_cost`, `status`, `priority`, `notes`) VALUES
(5, 'হোয়াইটবোর্ড (ধীরে ধীরে সংগৃহীত)', 3500.00, 3500.00, 'purchased', 'high', 'শুক্রবার সকালের গীতা ও ইংরেজি ক্লাসের জন্য আগে থেকেই কেনা হয়েছে। (সঠিক মূল্য এডিট করুন)'),
(5, 'প্রজেক্টর (ধীরে ধীরে সংগৃহীত)', 15000.00, 15000.00, 'purchased', 'high', 'ভিজ্যুয়াল শিক্ষা ও ধর্মগ্রন্থ ক্লাসের জন্য কেনা হয়েছে। (সঠিক মূল্য এডিট করুন)'),
(5, 'সাউন্ড সিস্টেম (মাইক ও স্পিকার সেট)', 12000.00, 0.00, 'pending', 'high', 'শিক্ষার্থীদের ৳৩০০ ভর্তি ফি ফান্ড থেকে কেনার পরিকল্পনা।'),
(5, 'সরস্বতী পূজা আয়োজন ফান্ড', 15000.00, 0.00, 'pending', 'high', 'ভর্তি ফি ও সম্মিলিত উদ্যোগে সামনে সরস্বতী পূজা।'),
(5, 'সাপ্তাহিক খিচুড়ি, চকলেট ও বিস্কুট ফান্ড (মাসিক)', 3000.00, 0.00, 'pending', 'medium', 'প্রতি শুক্রবার সকালের শিক্ষার্থীদের আতিথেয়তা ও আনন্দ।');

INSERT INTO `obstacles` (`universe_id`, `obstacle_title`, `severity`, `solution_plan`, `status`) VALUES
(5, 'সাউন্ড সিস্টেম ও সরস্বতী পূজার জন্য একসাথে তহবিল সংগ্রহ', 'high', 'স্বচ্ছ হিসাবসহ ৳৩০০ ভর্তি ফি সংগ্রহ ও ধাপে ধাপে বাজেট পরিকল্পনা।', 'open'),
(5, 'শিক্ষার্থীদের জন্ম নিবন্ধন ও অভিভাবকের এনআইডি ফটোকপি সংরক্ষণ', 'medium', 'প্রতিটি শিক্ষার্থীর জন্য আলাদা ফোল্ডার/ফাইল করে নিরাপদে রাখা।', 'open');

INSERT INTO `universe_posts` (`universe_id`, `title`, `post_type`, `content`, `decision_reason`, `lifestyle_mood`, `event_date`, `event_time`, `tags`, `video_status`, `visibility`, `status`) VALUES
(5, 'শুক্রবার সকালের গীতা স্কুল — ৪ বছরের আজীবন ব্রত', 'history',
 'গত ৪ বছর ধরে প্রতি শুক্রবার সকালে এলাকার শিক্ষার্থীদের আমার বাড়িতে ফ্রিতে পড়াচ্ছি। গীতা পাঠ, গান ও ধর্মগ্রন্থ শেখাই—বিশেষ করে স্কুল, কলেজ ও সামাজিক অনুষ্ঠানে যেভাবে শুদ্ধভাবে গীতা পাঠ করতে হবে। ক্লাস শেষে সবাইকে খিচুড়ি, চকলেট ও বিস্কুট খাওয়াই। নিজেও প্রতিদিন ধর্মগ্রন্থ শেখার চেষ্টা করি। যতদিন জীবন আছে, প্রতি শুক্রবার এই কাজ চালিয়ে যাব।',
 'এলাকার নতুন প্রজন্মের মাঝে নৈতিকতা, সংস্কৃতি ও ধর্মগ্রন্থের আলো ছড়িয়ে দেওয়া।',
 'ভক্তি, আনন্দ ও সেবাভাব', '2022-01-01', '2022-01-01 07:00:00',
 'gita-school,spirituality,friday-morning,free-education', 'idea', 'public', 'published'),
(5, 'বই ও কোর্স: Learn English with Gita & Ashtavakra Gita (২০২৪ ব্যাচ — ২০ জন)', 'milestone',
 'ধর্মীয় ও শিক্ষাভিত্তিক আমার বিশেষ প্রজেক্ট ছিল "Learn English with Gita" এবং নিজের লেখা বই "Learn English with Ashtavakra Gita"। ২০২৪ সালে সেই কোর্সে ২০ জন শিক্ষার্থী ভর্তি হয়েছিল। ধীরে ধীরে হোয়াইটবোর্ড ও প্রজেক্টর কিনেছি ক্লাসের মান বাড়ানোর জন্য।',
 'ধর্মগ্রন্থের দর্শন ও ইংরেজি শেখাকে একসাথে সহজ ও আনন্দময় করা।',
 'গর্বিত ও অনুপ্রাণিত', '2024-06-01', '2024-06-01 09:00:00',
 'book,ashtavakra-gita,learn-english,2024-batch', 'scripting', 'public', 'published'),
(5, 'সিদ্ধান্ত: ৳৩০০ ভর্তি ফি ও ডকুমেন্টস নিয়ে সাউন্ড সিস্টেম ও সরস্বতী পূজা', 'decision',
 'এবার শিক্ষার্থীদের কাছ থেকে ৳৩০০ করে ভর্তি ফি এবং প্রয়োজনীয় ডকুমেন্টস (জন্ম নিবন্ধন, বাবা-মায়ের ভোটার আইডি কার্ডের ফটোকপি) নেওয়ার সিদ্ধান্ত নিয়েছি। এই ফান্ড দিয়ে গীতা স্কুলের জন্য একটি সাউন্ড সিস্টেম কিনব এবং সামনে সরস্বতী পূজা আয়োজন করব।',
 'নিয়মশৃঙ্খলা, নিরাপদ শিক্ষার্থী রেকর্ড ও সম্মিলিতভাবে সাউন্ড সিস্টেম ও পূজার খরচ সামলানো।',
 'সংকল্পবদ্ধ ও আশাবাদী', '2026-12-23', '2026-12-23 19:19:00',
 'admission,sound-system,saraswati-puja,decision', 'idea', 'public', 'published');

-- ============================================================================
-- V2.3: CURRENT WORK — JUNIOR IT EXECUTIVE (#23) & SOHOJ WEB STARTUP (#24)
-- ============================================================================
INSERT INTO `universes`
(`id`, `title_bn`, `title_en`, `icon`, `category`, `universe_type`, `visibility`, `start_date`, `end_date`, `description`, `plan_b_alternative`, `livelihood_monthly_income`, `monthly_running_cost`, `risks_and_challenges`, `lifestyle_notes`, `is_idea_spark`, `allocated_savings`, `target_budget`, `progress_percent`, `status`) VALUES

(23, 'জুনিয়র আইটি এক্সিকিউটিভ (অভিজাত ও অটো রাইস মিল)', 'Junior IT Executive — Abhijat & Rice Mill', '🛠️', 'Career & Job', 'active_career', 'public', '2026-01-01', NULL,
 'নীলফামারীতে একই কোম্পানির দুটি ইউনিটে — অভিজাত ফুড অ্যান্ড বেভারেজ ইন্ডাস্ট্রিজ এবং শামসুল হক অটো রাইস মিল — পার্টটাইম জুনিয়র আইটি এক্সিকিউটিভ হিসেবে বর্তমান কর্মজীবন। কৌশিক দাদার মাধ্যমে যুক্ত হয়েছি। কাজ: অফিসের কম্পিউটার সাপোর্ট, অভ্যন্তরীণ ওয়েব অ্যাপ তৈরি, এবং উইন্ডোজ, পিসি ও প্রিন্টার ট্রাবলশুটিং।',
 'একই দক্ষতা ব্যবহার করে ফুল-টাইম সিস্টেম অ্যাডমিন, আইটি কনসালটেন্ট অথবা স্থানীয় মিল/ফ্যাক্টরিগুলোর জন্য এএমসি (AMC) আইটি সাপোর্ট সার্ভিস দেওয়া।',
 0.00, 3500.00,
 'দুই জায়গায় যাওয়া-আসা ও সময় সমন্বয়, হঠাৎ পিসি/প্রিন্টার ডাউনটাইম, এবং প্রাইভেট টিউশনির সাথে ব্যস্ত রুটিন ব্যালেন্স করা।',
 'বর্তমান দৈনন্দিন রুটিন: বাইকে করে অফিসে যাওয়া-আসা, দুপুরে অফিসে পৌঁছে সেখানেই দুপুরের খাবার খাওয়া, অফিসের আইটি ও ওয়েব অ্যাপের কাজ শেষ করে সন্ধ্যা/রাতের দিকে প্রাইভেট পড়িয়ে বাড়ি ফেরা। (সঠিক বেতন ও জয়েনিং তারিখ Admin Panel থেকে আপডেট করুন)',
 0, 0.00, 20000.00, 50, 'active'),

(24, 'সহজ ওয়েব (Sohoj Web) — ওয়েব অ্যাপ স্টার্টআপ', 'Sohoj Web — Web App Startup', '🌐', 'Technology', 'active_career', 'public', '2026-01-01', NULL,
 'কৌশিক দাদার (যার মাধ্যমে অভিজাতে যুক্ত হয়েছি) সাথে মিলে গড়ে তোলা পার্টটাইম ওয়েব অ্যাপ স্টার্টআপ ও ফ্রিল্যান্সিং সার্ভিস। অফিসের বাইরে এবং ফাঁকা সময়ে আমরা বিভিন্ন ক্লায়েন্টের জন্য ওয়েব অ্যাপ তৈরি করে সার্ভিস দিচ্ছি এবং নিয়মিত টুকটাক আর্নিং করছি।',
 'নিজস্ব SaaS প্রোডাক্ট/রেডিমেড সফটওয়্যার প্যাকেজ (স্কুল, রাইস মিল, শপ ম্যানেজমেন্ট) বানিয়ে সাবস্ক্রিপশন মডেলে বিক্রি করা।',
 0.00, 5000.00,
 'ক্লায়েন্ট প্রজেক্টের সময়সীমা রক্ষা, পার্টটাইম সময়ের সীমাবদ্ধতা, এবং প্রাইসিং/পেমেন্ট ম্যানেজমেন্ট।',
 'অফিসের কাজের বাইরে ও ফাঁকা সময়ে কৌশিক দাদার সাথে কোলাবোরেশন করে ওয়েব অ্যাপ ডেভেলপমেন্ট, ক্লায়েন্ট সাপোর্ট ও ফ্রিল্যান্সিং আর্নিংয়ের উদ্যোগী লাইফস্টাইল। (আয় ও বাজেট Admin Panel থেকে আপডেট করুন)',
 0, 0.00, 50000.00, 35, 'active');

INSERT INTO `roadmap_steps` (`universe_id`, `step_order`, `title`, `notes`, `target_date`, `status`) VALUES
(23, 1, 'উভয় ইউনিটের পিসি, উইন্ডোজ ও প্রিন্টার মেইনটেন্যান্স চেকলিস্ট তৈরি', 'অভিজাত ফুড অ্যান্ড বেভারেজ ও শামসুল হক অটো রাইস মিলের সাধারণ সমস্যাগুলোর দ্রুত সমাধান গাইড।', '2027-01-20', 'in_progress'),
(23, 2, 'কোম্পানির কাজের জন্য অভ্যন্তরীণ ওয়েব অ্যাপ মডিউল উন্নয়ন', 'দৈনন্দিন হিসাব ও রিপোর্টিং সহজ করার জন্য কাস্টম ওয়েব টুল।', '2027-03-15', 'in_progress'),
(24, 1, 'সহজ ওয়েব (Sohoj Web) পোর্টফোলিও সাইট ও সার্ভিস প্যাকেজ চূড়ান্ত করা', 'পূর্বের ওয়েব অ্যাপগুলো শোকেস করে স্থানীয় ও অনলাইন ক্লায়েন্ট ধরা।', '2027-02-01', 'in_progress'),
(24, 2, 'কৌশিক দাদার সাথে প্রজেক্ট ম্যানেজমেন্ট ও পেমেন্ট শেয়ারিং সিস্টেম ঠিক করা', 'প্রতিটি ক্লায়েন্ট প্রজেক্টের স্কোপ, ডেডলাইন ও স্বচ্ছ হিসাব রাখা।', '2027-02-20', 'todo');

INSERT INTO `equipment_items` (`universe_id`, `item_name`, `estimated_cost`, `actual_cost`, `status`, `priority`, `notes`) VALUES
(23, 'আইটি ট্রাবলশুটিং টুলকিট (বুটএবল USB, নেটওয়ার্ক টেস্টার, স্ক্রুড্রাইভার সেট)', 2500.00, 0.00, 'pending', 'high', 'উইন্ডোজ, পিসি ও প্রিন্টারের দ্রুত সমাধানের জন্য।'),
(24, 'সহজ ওয়েব ডোমেইন, হোস্টিং ও ক্লায়েন্ট ডেমো সার্ভার', 8500.00, 0.00, 'pending', 'high', 'এজেন্সি পোর্টফোলিও ও ক্লায়েন্ট টেস্ট ডিপ্লয়মেন্ট।');

INSERT INTO `obstacles` (`universe_id`, `obstacle_title`, `severity`, `solution_plan`, `status`) VALUES
(23, 'দুই অফিস (অভিজাত ও রাইস মিল) + প্রাইভেট টিউশনির সময় সমন্বয়', 'medium', 'ফিক্সড টাইম-ব্লক রাখা: দুপুর-বিকেল অফিস, সন্ধ্যা-রাত প্রাইভেট।', 'open'),
(24, 'পার্টটাইম কাজের পাশাপাশি সহজ ওয়েবের জন্য নিয়মিত ক্লায়েন্ট ও সময় বের করা', 'high', 'সাপ্তাহিক কাজ ভাগ করে নেওয়া ও রিইউজেবল PHP/Web স্টার্টার টেমপ্লেট ব্যবহার।', 'open');

INSERT INTO `universe_posts` (`universe_id`, `title`, `post_type`, `content`, `decision_reason`, `lifestyle_mood`, `event_date`, `event_time`, `tags`, `video_status`, `visibility`, `status`) VALUES
(23, 'বর্তমান রুটিন: বাইক, দুপুরের অফিস, খাবার ও সন্ধ্যায় প্রাইভেট টিউশনি', 'journal',
 'নীলফামারীতে অভিজাত ফুড অ্যান্ড বেভারেজ ইন্ডাস্ট্রিজ এবং শামসুল হক অটো রাইস মিলে পার্টটাইম জুনিয়র আইটি এক্সিকিউটিভ হিসেবে কাজ করছি (কৌশিক দাদার মাধ্যমে যুক্ত হয়েছি)। দুই জায়গাতেই কম্পিউটার সাপোর্ট, ওয়েব অ্যাপ তৈরি, এবং উইন্ডোজ/পিসি/প্রিন্টারের সমস্যা সমাধান করি। বাইকে যাওয়া-আসা করি, দুপুরের খাওয়া অফিসেই করি, আর সন্ধ্যার দিকে প্রাইভেট পড়িয়ে বাড়ি ফিরি।',
 'বাস্তব কর্পোরেট/ইন্ডাস্ট্রিয়াল আইটি অভিজ্ঞতা ও নিয়মিত আয়।',
 'কর্মব্যস্ত ও দায়িত্বশীল', '2026-12-23', '2026-12-23 19:25:00',
 'nilphamari,abhijat,auto-rice-mill,junior-it,routine', 'idea', 'public', 'published'),
(24, 'সহজ ওয়েব (Sohoj Web): কৌশিক দাদার সাথে ওয়েব অ্যাপ স্টার্টআপ যাত্রা', 'milestone',
 'অভিজাতে ঢোকার মাধ্যম কৌশিক দাদার সাথে মিলে "সহজ ওয়েব" নামে একটি স্টার্টআপের মতো উদ্যোগ দাঁড় করাচ্ছি। অফিসের বাইরে ফাঁকা সময়ে আমরা বিভিন্ন ক্লায়েন্টকে ওয়েব অ্যাপ বানিয়ে সার্ভিস দিচ্ছি এবং ফ্রিল্যান্সিংয়ের মতো টুকটাক আর্নিং করছি।',
 'একসাথে কাজ করে স্বাধীন ও স্কেলেবল সফটওয়্যার/ওয়েব সার্ভিস ব্যবসা গড়ে তোলা।',
 'উদ্যোগী ও আশাবাদী', '2026-12-23', '2026-12-23 19:25:00',
 'sohoj-web,startup,freelancing,kaushik-dada,web-apps', 'idea', 'public', 'published');

-- ============================================================================
-- V3.0.0: SECURITY, GITA SCHOOL PORTAL, PERSONAL FINANCE & MULTIVERSE BRANCHING
-- ============================================================================
CREATE TABLE IF NOT EXISTS `schema_migrations` (
  `version` VARCHAR(32) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `applied_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_address` VARCHAR(45) NOT NULL,
  `email` VARCHAR(190) NOT NULL DEFAULT '',
  `attempted_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_login_ip_time` (`ip_address`, `attempted_at`),
  KEY `idx_login_email_time` (`email`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `user_email` VARCHAR(190) DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_created` (`created_at`),
  KEY `idx_activity_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gita_students` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(160) NOT NULL,
  `guardian_name` VARCHAR(160) DEFAULT NULL,
  `guardian_phone` VARCHAR(40) DEFAULT NULL,
  `class_grade` VARCHAR(60) DEFAULT NULL,
  `admission_date` DATE DEFAULT NULL,
  `admission_fee` DECIMAL(10,2) NOT NULL DEFAULT 300.00,
  `fee_paid` TINYINT(1) NOT NULL DEFAULT 0,
  `birth_cert_submitted` TINYINT(1) NOT NULL DEFAULT 0,
  `parent_nid_submitted` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gita_students_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gita_attendance` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `session_date` DATE NOT NULL,
  `status` ENUM('present','absent','late') NOT NULL DEFAULT 'present',
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_gita_att_student_date` (`student_id`, `session_date`),
  KEY `idx_gita_att_date` (`session_date`),
  CONSTRAINT `fk_gita_att_student` FOREIGN KEY (`student_id`) REFERENCES `gita_students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gita_lessons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_date` DATE NOT NULL,
  `topic_title` VARCHAR(255) NOT NULL,
  `lesson_type` ENUM('gita_recitation','song','scripture','stage_practice','english_gita','event') NOT NULL DEFAULT 'gita_recitation',
  `description` TEXT DEFAULT NULL,
  `homework` TEXT DEFAULT NULL,
  `status` ENUM('planned','taught') NOT NULL DEFAULT 'planned',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gita_lessons_date` (`session_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gita_expenses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `entry_type` ENUM('income','expense') NOT NULL DEFAULT 'expense',
  `category` VARCHAR(60) NOT NULL DEFAULT 'snacks',
  `title` VARCHAR(255) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `entry_date` DATE NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gita_exp_date` (`entry_date`),
  KEY `idx_gita_exp_type` (`entry_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `finance_transactions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `universe_id` INT UNSIGNED DEFAULT NULL,
  `tx_type` ENUM('income','expense') NOT NULL DEFAULT 'income',
  `category` VARCHAR(60) NOT NULL DEFAULT 'other',
  `title` VARCHAR(255) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tx_date` DATE NOT NULL,
  `is_recurring` TINYINT(1) NOT NULL DEFAULT 0,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_fin_tx_date` (`tx_date`),
  KEY `idx_fin_tx_type` (`tx_type`),
  KEY `idx_fin_tx_univ` (`universe_id`),
  CONSTRAINT `fk_fin_tx_universe` FOREIGN KEY (`universe_id`) REFERENCES `universes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `universes`
  ADD COLUMN `parent_universe_id` INT UNSIGNED DEFAULT NULL AFTER `id`,
  ADD COLUMN `fork_reason` TEXT DEFAULT NULL AFTER `lifestyle_notes`,
  ADD COLUMN `fork_date` DATETIME DEFAULT NULL AFTER `fork_reason`,
  ADD COLUMN `demand_level` ENUM('high','medium','low') NOT NULL DEFAULT 'medium' AFTER `monthly_running_cost`,
  ADD COLUMN `monthly_demand_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `demand_level`,
  ADD COLUMN `is_demo` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_idea_spark`,
  ADD KEY `idx_universes_parent` (`parent_universe_id`);

UPDATE `universes` SET `is_demo` = 1 WHERE `id` IN (1, 2, 4, 14, 15);

INSERT INTO `universes`
(`id`, `title_bn`, `title_en`, `icon`, `category`, `universe_type`, `visibility`, `start_date`, `end_date`, `description`, `plan_b_alternative`, `livelihood_monthly_income`, `monthly_running_cost`, `demand_level`, `monthly_demand_amount`, `risks_and_challenges`, `lifestyle_notes`, `is_idea_spark`, `is_demo`, `allocated_savings`, `target_budget`, `progress_percent`, `status`) VALUES
(25, 'পার্সোনাল ফাইন্যান্স ও বাজেট হাব', 'Personal Finance & Cashflow Hub', '💳', 'Finance', 'active_career', 'private', '2026-12-01', NULL,
 'স্যালারি (অভিজাত ও শামসুল হক অটো রাইস মিল), প্রাইভেট টিউশনি, সহজ ওয়েব এবং সব প্যারালাল ইউনিভার্সের আয়-ব্যয়, সঞ্চয় ও মাসিক চাহিদার একক প্রাইভেট কন্ট্রোল রুম।',
 'জরুরি ফান্ড (Emergency Fund) তৈরি করে ৬ মাসের খরচ নিরাপদ রাখা।',
 0.00, 0.00, 'high', 0.00,
 'অনিয়মিত আয় ও একাধিক প্রজেক্টে ছড়িয়ে-ছিটিয়ে খরচ হওয়ার ঝুঁকি।',
 'প্রতিটি টাকা কোথা থেকে এলো এবং কোন ইউনিভার্সে কত ব্যয়/চাহিদা আছে তা সাপ্তাহিক ও মাসিকভাবে হিসাব রাখার অভ্যাস।',
 0, 0, 0.00, 0.00, 10, 'active');

UPDATE `universes` SET `parent_universe_id` = 6,  `fork_reason` = 'কোডিং থেকে সাইবার সিকিউরিটি শাখা' WHERE `id` = 16;
UPDATE `universes` SET `parent_universe_id` = 6,  `fork_reason` = 'সফটওয়্যার স্কিল থেকে নিজস্ব অ্যাপ স্টুডিও' WHERE `id` = 13;
UPDATE `universes` SET `parent_universe_id` = 6,  `fork_reason` = 'কৌশিক দাদার সাথে সহজ ওয়েব স্টার্টআপ' WHERE `id` = 24;
UPDATE `universes` SET `parent_universe_id` = 9,  `fork_reason` = 'শিক্ষকতা থেকে শুক্রবার সকালের গীতা স্কুল' WHERE `id` = 5;
UPDATE `universes` SET `parent_universe_id` = 4,  `fork_reason` = 'কৃষি আগ্রহ থেকে মাশরুম চাষ' WHERE `id` = 17;
UPDATE `universes` SET `parent_universe_id` = 4,  `fork_reason` = 'অফ-সিজনে আলু চাষ' WHERE `id` = 18;
UPDATE `universes` SET `parent_universe_id` = 4,  `fork_reason` = 'স্থানীয় ও বৈশ্বিক কৃষির স্বপ্ন' WHERE `id` = 12;
UPDATE `universes` SET `parent_universe_id` = 19, `fork_reason` = 'কম্পিউটার দোকানের পর নগদে জব' WHERE `id` = 20;
UPDATE `universes` SET `parent_universe_id` = 20, `fork_reason` = 'কৌশিক দাদার মাধ্যমে অভিজাত ও রাইস মিল' WHERE `id` = 23;
UPDATE `universes` SET `parent_universe_id` = 10, `fork_reason` = 'কনটেন্ট ক্রিয়েশন থেকে ইউটিউব চ্যানেল হাব' WHERE `id` = 22;

UPDATE `site_settings` SET `setting_value` = '3.0.0' WHERE `setting_key` = 'schema_version';
INSERT INTO `schema_migrations` (`version`, `description`) VALUES
('3.0.0', 'Security tables, Gita School portal, Personal Finance Hub (#25), Multiverse branching & demand columns');

-- ============================================================================
-- V3.1.0: UNIVERSE CLUSTERS & COLLAPSE / BIG CRUNCH / VOID / ABYSS STATES
-- ============================================================================
CREATE TABLE IF NOT EXISTS `universe_clusters` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name_bn` VARCHAR(160) NOT NULL,
  `name_en` VARCHAR(160) NOT NULL,
  `icon` VARCHAR(32) NOT NULL DEFAULT '🌌',
  `color_theme` VARCHAR(32) NOT NULL DEFAULT 'indigo',
  `description` TEXT DEFAULT NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 1,
  `is_archive` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_clusters_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `universes`
  MODIFY COLUMN `status` ENUM('exploring','active','paused','completed','collapsed','big_crunch','void','abyss') NOT NULL DEFAULT 'exploring',
  ADD COLUMN `cluster_id` INT UNSIGNED DEFAULT NULL AFTER `parent_universe_id`,
  ADD COLUMN `end_reason` TEXT DEFAULT NULL AFTER `fork_date`,
  ADD COLUMN `ended_at` DATETIME DEFAULT NULL AFTER `end_reason`,
  ADD KEY `idx_universes_cluster` (`cluster_id`);

INSERT INTO `universe_clusters` (`id`, `name_bn`, `name_en`, `icon`, `color_theme`, `description`, `sort_order`, `is_archive`) VALUES
(1, 'রানিং ও সক্রিয় ক্লাস্টার',   'Running Core Cluster',     '⚡', 'emerald', 'বর্তমানে চলমান সব মূল কাজ, ক্যারিয়ার ও দায়িত্ব একসাথে।', 1, 0),
(2, 'স্বপ্ন, লক্ষ্য ও মিশন',       'Dreams & Missions',        '🎯', 'cyan',    'ভবিষ্যৎ স্বপ্ন, টেলিস্কোপ মিশন ও সৃজনশীল প্রজেক্ট।', 2, 0),
(3, 'সিজনাল ও কৃষি পরীক্ষাগার',    'Seasonal & Agro Lab',      '🌦️', 'amber',   'মৌসুমি চাষাবাদ, মাশরুম, অফ-সিজন আলু ও ফুড ব্যবসা।', 3, 0),
(4, 'কনটেন্ট ও মিডিয়া নেটওয়ার্ক', 'Media & YouTube Network',  '📺', 'rose',    'ইউটিউব চ্যানেল, গেমিং ও সোশ্যাল মিডিয়া হাব।', 4, 0),
(5, 'অতীতের সম্পন্ন অধ্যায়',      'Completed Chapters',       '🕰️', 'purple',  'শেষ হওয়া সফল কাজ ও অভিজ্ঞতার ইতিহাস।', 5, 0),
(6, 'কোল্যাপস, ভয়েড ও অ্যাবাইস',  'Collapse, Void & Abyss',   '🕳️', 'slate',   'সিদ্ধান্তে বন্ধ হয়ে যাওয়া, গুটিয়ে নেওয়া বা পরিত্যক্ত ইউনিভার্স।', 6, 1);

UPDATE `universes` SET `cluster_id` = 1 WHERE `id` IN (5, 6, 9, 16, 23, 24, 25);
UPDATE `universes` SET `cluster_id` = 2 WHERE `id` IN (1, 2, 3, 7, 8, 13, 15, 21);
UPDATE `universes` SET `cluster_id` = 3 WHERE `id` IN (4, 11, 12, 14, 17, 18);
UPDATE `universes` SET `cluster_id` = 4 WHERE `id` IN (10, 22);
UPDATE `universes` SET `cluster_id` = 5 WHERE `id` IN (19, 20);

UPDATE `site_settings` SET `setting_value` = '3.1.0' WHERE `setting_key` = 'schema_version';
INSERT INTO `schema_migrations` (`version`, `description`) VALUES
('3.1.0', 'Universe Clusters (editable grouping/switching) and Collapse/Big Crunch/Void/Abyss fate states');

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- The Parallel Universes of Atosh — v2 Non-Destructive Migration
-- Safe to run on an existing v1 database (preserves all existing data).
-- NOTE: For the safest idempotent upgrade across MySQL 5.7/8.0 & MariaDB,
--       you can also click "Run v2 Upgrade" inside install.php or Admin Panel.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Extend `universes` table with type, visibility, dates, lifestyle notes & cover image
ALTER TABLE `universes`
  MODIFY COLUMN `status` ENUM('exploring','active','paused','completed') NOT NULL DEFAULT 'exploring',
  ADD COLUMN `universe_type` ENUM('active_career','past_chapter','seasonal','goal_project','media_channel','idea_spark')
    NOT NULL DEFAULT 'active_career' AFTER `category`,
  ADD COLUMN `visibility` ENUM('public','private') NOT NULL DEFAULT 'public' AFTER `universe_type`,
  ADD COLUMN `start_date` DATE DEFAULT NULL AFTER `visibility`,
  ADD COLUMN `end_date` DATE DEFAULT NULL AFTER `start_date`,
  ADD COLUMN `lifestyle_notes` TEXT DEFAULT NULL AFTER `risks_and_challenges`,
  ADD COLUMN `cover_image` VARCHAR(500) DEFAULT NULL AFTER `lifestyle_notes`,
  ADD KEY `idx_universes_type` (`universe_type`),
  ADD KEY `idx_universes_visibility` (`visibility`);

-- Sync existing idea sparks to universe_type = 'idea_spark'
UPDATE `universes` SET `universe_type` = 'idea_spark' WHERE `is_idea_spark` = 1;

-- 2. Admin Site Settings table
CREATE TABLE IF NOT EXISTS `site_settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Universe Posts table (Blog posts, history & lifestyle logs — Phase 2 UI ready)
CREATE TABLE IF NOT EXISTS `universe_posts` (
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

-- 4. Universe Media table (Hybrid Playlist / Album: local uploads + YouTube/Drive embeds — Phase 2 UI ready)
CREATE TABLE IF NOT EXISTS `universe_media` (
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

-- 5. Plans table (Yearly / Monthly / Weekly planner — Phase 2 UI ready)
CREATE TABLE IF NOT EXISTS `plans` (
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

-- 6. Default Site Settings
INSERT IGNORE INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('schema_version', '2.0.0'),
('site_name_bn', 'দ্য প্যারালাল ইউনিভার্স অফ অতশ'),
('site_name_en', 'The Parallel Universes of Atosh'),
('owner_tagline_bn', 'সাইবার সিকিউরিটি, শিক্ষকতা, কৃষি, অতীত অধ্যায়, স্বপ্ন ও ইউটিউব জার্নির একক ব্লুপ্রিন্ট'),
('owner_tagline_en', 'Cybersecurity, Teaching, Farming, Past Chapters, Dreams & YouTube Journey'),
('fb_group_url', 'https://www.facebook.com/groups/'),
('youtube_channel_url', 'https://www.youtube.com/'),
('default_visibility', 'public');

-- 7. Seed 7 New Universes (IDs 16-22, skipped safely if already present)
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
 0, 12000.00, 75000.00, 22, 'active')
ON DUPLICATE KEY UPDATE
  `universe_type` = VALUES(`universe_type`),
  `updated_at` = CURRENT_TIMESTAMP;

-- 8. Seed initial Roadmap, Equipment & Obstacles for new universes (only if empty per universe)
INSERT INTO `roadmap_steps` (`universe_id`, `step_order`, `title`, `notes`, `target_date`, `status`)
SELECT * FROM (
  SELECT 16 AS uid, 1 AS ord, 'ব্যক্তিগত পোর্টফোলিও ও সাইবার সিকিউরিটি ল্যাব সেটআপ' AS t, 'TryHackMe/HTB প্রোফাইল, OWASP Top 10 ও নিজস্ব PHP অ্যাপ অডিট।' AS n, '2027-01-31' AS d, 'in_progress' AS s
  UNION ALL SELECT 16, 2, 'ওয়েব অ্যাপ পেনিট্রেশন টেস্টিং চেকলিস্ট ও নোটস তৈরি', 'প্রতিটি প্রজেক্টে সিকিউরিটি রিভিউ স্ট্যান্ডার্ড চালু করা।', '2027-03-15', 'todo'
  UNION ALL SELECT 16, 3, 'প্রথম সাইবার সিকিউরিটি টিউটোরিয়াল সিরিজ রেকর্ড করা', 'বাংলায় সাধারণ মানুষ ও ডেভেলপারদের জন্য সিকিউরিটি গাইড।', '2027-05-01', 'todo'
  UNION ALL SELECT 17, 1, 'ওয়েস্টার মাশরুম স্পন সোর্স ও ঘরের আর্দ্রতা পরীক্ষা', 'স্থানীয় বিশ্বস্ত স্পন সরবরাহকারীর তালিকা ও খরচ নোট।', '2027-02-01', 'todo'
  UNION ALL SELECT 17, 2, 'ছোট পরিসরে ১০-১৫ ব্যাগ পাইলট চাষ শুরু', 'লাভ-ক্ষতি ও দৈনিক যত্নের ব্লগ/ভিডিও ডকুমেন্টেশন।', '2027-03-10', 'todo'
  UNION ALL SELECT 18, 1, 'অফ-সিজন আলুর জাত ও মাটি প্রস্তুতি রিসার্চ', 'স্থানীয় কৃষি কর্মকর্তার সাথে পরামর্শ ও বীজের দাম যাচাই।', '2027-02-20', 'todo'
  UNION ALL SELECT 19, 1, '৬ মাসের অভিজ্ঞতা, লাভ-ক্ষতি ও শেখার সারাংশ ব্লগ লেখা', 'কম্পিউটার দোকানের ভালো দিক ও ভুলগুলো সংরক্ষণ করা।', '2027-01-15', 'in_progress'
  UNION ALL SELECT 20, 1, 'নগদ চাকরির ৬ মাসের অভিজ্ঞতা ও লাইফস্টাইল হিস্ট্রি লগ', 'কর্পোরেট অভিজ্ঞতা, স্কিল ও ভবিষ্যতের জন্য শিক্ষা নোট।', '2027-01-20', 'in_progress'
  UNION ALL SELECT 21, 1, 'বাংলাদেশে পাওয়া যায় এমন টেলিস্কোপ মডেল ও দাম তুলনা', 'Refractor vs Dobsonian (70mm/90mm/130mm) ও অপটিক্স মান যাচাই।', '2027-01-25', 'in_progress'
  UNION ALL SELECT 21, 2, 'আলাদা টেলিস্কোপ সেভিংস ফান্ড তৈরি ও মাসিক জমা শুরু', 'প্রতি মাসে নির্দিষ্ট পরিমাণ টাকা এই মিশনে বরাদ্দ রাখা।', '2027-02-28', 'todo'
  UNION ALL SELECT 21, 3, 'টেলিস্কোপ কেনা ও প্রথম চাঁদ/গ্রহ পর্যবেক্ষণ ভিডিও শুট', 'আনবক্সিং ও প্রথম রাতের আকাশের অভিজ্ঞতা ইউটিউবে শেয়ার।', '2027-08-30', 'todo'
  UNION ALL SELECT 22, 1, 'প্রতিটি চ্যানেলের নিশ, নাম ও প্লেলিস্ট স্ট্রাকচার চূড়ান্ত করা', 'Tech/Cyber, Agro/Life Stories, Space/Telescope ও Education।', '2027-01-30', 'in_progress'
  UNION ALL SELECT 22, 2, 'প্রথম ৫টি প্যারালাল ইউনিভার্স স্টোরি ভিডিও স্ক্রিপ্ট তৈরি', 'কম্পিউটার দোকান, নগদ জব, কৃষি ও টিচিং অভিজ্ঞতা নিয়ে গল্প।', '2027-03-10', 'todo'
) AS tmp
WHERE NOT EXISTS (
  SELECT 1 FROM `roadmap_steps` r WHERE r.universe_id = tmp.uid AND r.step_order = tmp.ord
);

INSERT INTO `equipment_items` (`universe_id`, `item_name`, `estimated_cost`, `actual_cost`, `status`, `priority`, `notes`)
SELECT * FROM (
  SELECT 21 AS uid, 'প্রাইমারি টেলিস্কোপ (যেমন: 90mm Refractor বা 130mm Dobsonian)' AS n, 45000.00 AS e, 0.00 AS a, 'pending' AS s, 'high' AS p, 'আপনার পছন্দ ও বাজারদর অনুযায়ী পরিবর্তনযোগ্য বাজেট।' AS nt
  UNION ALL SELECT 21, 'অতিরিক্ত আইপিস ও 2x Barlow Lens', 8500.00, 0.00, 'pending', 'medium', 'চাঁদ ও গ্রহের বিস্তারিত দৃশ্যের জন্য।'
  UNION ALL SELECT 21, 'ফোন অ্যাডাপ্টার মাউন্ট ও স্টেবল ট্রাইপড', 6500.00, 0.00, 'pending', 'medium', 'মোবাইল দিয়ে অ্যাস্ট্রো-ফটোগ্রাফি ও ভিডিও রেকর্ডিং।'
  UNION ALL SELECT 21, 'ড্রাই বক্স / সিলিকা জেল ও লেন্স ক্লিনিং কিট', 5000.00, 0.00, 'pending', 'low', 'বর্ষায় ফাঙ্গাস থেকে অপটিক্স রক্ষা করার জন্য।'
  UNION ALL SELECT 16, 'সিকিউরিটি ল্যাব ও সার্টিফিকেশন ফান্ড', 35000.00, 0.00, 'pending', 'high', 'কোর্স, ল্যাব সাবস্ক্রিপশন ও এক্সাম ভাউচার।'
  UNION ALL SELECT 17, 'মাশরুম স্পন, পলি ব্যাগ ও স্প্রেয়ার সেট', 8000.00, 0.00, 'pending', 'high', 'প্রাথমিক পাইলট ব্যাচ সেটআপ।'
  UNION ALL SELECT 22, 'ট্রাইপড, সফটবক্স লাইট ও ব্যাকআপ মাইক সেট', 12000.00, 0.00, 'pending', 'medium', 'একাধিক চ্যানেলের দ্রুত শুটিংয়ের জন্য।'
) AS tmp
WHERE NOT EXISTS (
  SELECT 1 FROM `equipment_items` e WHERE e.universe_id = tmp.uid AND e.item_name = tmp.n
);

INSERT INTO `obstacles` (`universe_id`, `obstacle_title`, `severity`, `solution_plan`, `status`)
SELECT * FROM (
  SELECT 21 AS uid, 'বাজেট সংকট ও একসাথে বড় টাকা জোগাড়ের চাপ' AS t, 'high' AS sv, 'মাসিক সেভিংস প্ল্যান করা এবং প্রয়োজনে আগে সেকেন্ড-হ্যান্ড/বাইনোকুলার দিয়ে শুরু করা।' AS sp, 'open' AS st
  UNION ALL SELECT 21, 'শহরের লাইট পলিউশন ও বর্ষায় মেঘলা আকাশ', 'medium', 'শীতকালে (নভেম্বর-ফেব্রুয়ারি) ও শহরের বাইরে ছাদ/গ্রামে পর্যবেক্ষণ সেশন করা।', 'open'
  UNION ALL SELECT 21, 'নকল বা নিম্নমানের অপটিক্স কেনার ঝুঁকি', 'medium', 'অভিজ্ঞ অ্যাস্ট্রোনমি গ্রুপের রিভিউ দেখে ও ট্রাস্টেড শপ থেকে যাচাই করে কেনা।', 'open'
  UNION ALL SELECT 16, 'বারবার নতুন টুল ও টেকনোলজির কারণে ফোকাস হারানো', 'medium', 'একবারে একটি টপিক (যেমন Web AppSec) ধরে ডিপ ল্যাব ও নোট তৈরি করা।', 'open'
  UNION ALL SELECT 17, 'ঘরে আর্দ্রতা ও ফাঙ্গাল কন্টামিনেশন নিয়ন্ত্রণ', 'medium', 'পরিষ্কার পরিবেশ, নিয়মিত স্প্রে ও বায়ুচলাচল নিশ্চিত করা।', 'open'
  UNION ALL SELECT 18, 'অফ-সিজনে অতিরিক্ত বৃষ্টি বা তাপমাত্রায় ফলন ক্ষতি', 'high', 'উঁচু জমি, ভালো ড্রেনেজ ও সঠিক রোগ প্রতিরোধী জাত নির্বাচন।', 'open'
  UNION ALL SELECT 22, 'একাধিক চ্যানেল একসাথে চালাতে গিয়ে অনিয়মিত আপলোড', 'high', 'একবারে একটি মেইন চ্যানেলে সপ্তাহে ১টি ভিডিও ফোকাস করে ব্যাচ শুটিং করা।', 'open'
) AS tmp
WHERE NOT EXISTS (
  SELECT 1 FROM `obstacles` o WHERE o.universe_id = tmp.uid AND o.obstacle_title = tmp.t
);

SET FOREIGN_KEY_CHECKS = 1;

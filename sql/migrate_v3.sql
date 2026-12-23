-- ============================================================================
-- The Parallel Universes of Atosh — v3.0.0 Non-Destructive Migration
-- Adds:
--   1. Security tables: schema_migrations, login_attempts, activity_logs
--   2. Gita School Management: gita_students, gita_attendance, gita_lessons, gita_expenses
--   3. Personal Finance Universe: finance_transactions + Universe #25 (Private)
--   4. Multiverse Branching & Demand columns on `universes`
-- NOTE: You can also run this with one click from Admin Panel / install.php!
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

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

-- Extend `universes` with branching, demand, and demo-cleanup columns
ALTER TABLE `universes`
  ADD COLUMN `parent_universe_id` INT UNSIGNED DEFAULT NULL AFTER `id`,
  ADD COLUMN `fork_reason` TEXT DEFAULT NULL AFTER `lifestyle_notes`,
  ADD COLUMN `fork_date` DATETIME DEFAULT NULL AFTER `fork_reason`,
  ADD COLUMN `demand_level` ENUM('high','medium','low') NOT NULL DEFAULT 'medium' AFTER `monthly_running_cost`,
  ADD COLUMN `monthly_demand_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `demand_level`,
  ADD COLUMN `is_demo` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_idea_spark`,
  ADD KEY `idx_universes_parent` (`parent_universe_id`);

-- Mark initial template universes 1-4, 7, 11-15 as removable demo ideas (preserving user's real ones!)
UPDATE `universes` SET `is_demo` = 1 WHERE `id` IN (1, 2, 4, 14, 15);

-- Seed Personal Finance Hub (#25, Private by default)
INSERT IGNORE INTO `universes`
(`id`, `title_bn`, `title_en`, `icon`, `category`, `universe_type`, `visibility`, `start_date`, `end_date`, `description`, `plan_b_alternative`, `livelihood_monthly_income`, `monthly_running_cost`, `demand_level`, `monthly_demand_amount`, `risks_and_challenges`, `lifestyle_notes`, `is_idea_spark`, `is_demo`, `allocated_savings`, `target_budget`, `progress_percent`, `status`) VALUES
(25, 'পার্সোনাল ফাইন্যান্স ও বাজেট হাব', 'Personal Finance & Cashflow Hub', '💳', 'Finance', 'active_career', 'private', '2026-12-01', NULL,
 'স্যালারি (অভিজাত ও শামসুল হক অটো রাইস মিল), প্রাইভেট টিউশনি, সহজ ওয়েব এবং সব প্যারালাল ইউনিভার্সের আয়-ব্যয়, সঞ্চয় ও মাসিক চাহিদার একক প্রাইভেট কন্ট্রোল রুম।',
 'জরুরি ফান্ড (Emergency Fund) তৈরি করে ৬ মাসের খরচ নিরাপদ রাখা।',
 0.00, 0.00, 'high', 0.00,
 'অনিয়মিত আয় ও একাধিক প্রজেক্টে ছড়িয়ে-ছিটিয়ে খরচ হওয়ার ঝুঁকি।',
 'প্রতিটি টাকা কোথা থেকে এলো এবং কোন ইউনিভার্সে কত ব্যয়/চাহিদা আছে তা সাপ্তাহিক ও মাসিকভাবে হিসাব রাখার অভ্যাস।',
 0, 0, 0.00, 0.00, 10, 'active');

INSERT INTO `site_settings` (`setting_key`, `setting_value`)
VALUES ('schema_version', '3.0.0')
ON DUPLICATE KEY UPDATE `setting_value` = '3.0.0';

INSERT IGNORE INTO `schema_migrations` (`version`, `description`)
VALUES ('3.0.0', 'Security tables, Gita School portal, Personal Finance Hub (#25), Multiverse branching & demand columns');

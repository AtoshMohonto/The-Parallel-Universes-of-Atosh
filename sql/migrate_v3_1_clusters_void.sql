-- ============================================================================
-- The Parallel Universes of Atosh — v3.1.0 Non-Destructive Migration
-- Adds Universe Clusters (group/rename/switch) & Cosmic End States:
--   collapsed (Collapse), big_crunch (Big Crunch), void (Void), abyss (Abyss)
-- Safe to run on top of v3.0.0 without losing any data.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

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

-- Seed default editable clusters
INSERT IGNORE INTO `universe_clusters` (`id`, `name_bn`, `name_en`, `icon`, `color_theme`, `description`, `sort_order`, `is_archive`) VALUES
(1, 'রানিং ও সক্রিয় ক্লাস্টার',   'Running Core Cluster',     '⚡', 'emerald', 'বর্তমানে চলমান সব মূল কাজ, ক্যারিয়ার ও দায়িত্ব একসাথে।', 1, 0),
(2, 'স্বপ্ন, লক্ষ্য ও মিশন',       'Dreams & Missions',        '🎯', 'cyan',    'ভবিষ্যৎ স্বপ্ন, টেলিস্কোপ মিশন ও সৃজনশীল প্রজেক্ট।', 2, 0),
(3, 'সিজনাল ও কৃষি পরীক্ষাগার',    'Seasonal & Agro Lab',      '🌦️', 'amber',   'মৌসুমি চাষাবাদ, মাশরুম, অফ-সিজন আলু ও ফুড ব্যবসা।', 3, 0),
(4, 'কনটেন্ট ও মিডিয়া নেটওয়ার্ক', 'Media & YouTube Network',  '📺', 'rose',    'ইউটিউব চ্যানেল, গেমিং ও সোশ্যাল মিডিয়া হাব।', 4, 0),
(5, 'অতীতের সম্পন্ন অধ্যায়',      'Completed Chapters',       '🕰️', 'purple',  'শেষ হওয়া সফল কাজ ও অভিজ্ঞতার ইতিহাস।', 5, 0),
(6, 'কোল্যাপস, ভয়েড ও অ্যাবাইস',  'Collapse, Void & Abyss',   '🕳️', 'slate',   'সিদ্ধান্তে বন্ধ হয়ে যাওয়া, গুটিয়ে নেওয়া বা পরিত্যক্ত ইউনিভার্স।', 6, 1);

-- Assign default clusters (only where cluster_id is still NULL so custom moves are preserved)
UPDATE `universes` SET `cluster_id` = 1 WHERE `cluster_id` IS NULL AND `id` IN (5, 6, 9, 16, 23, 24, 25);
UPDATE `universes` SET `cluster_id` = 2 WHERE `cluster_id` IS NULL AND `id` IN (1, 2, 3, 7, 8, 13, 15, 21);
UPDATE `universes` SET `cluster_id` = 3 WHERE `cluster_id` IS NULL AND `id` IN (4, 11, 12, 14, 17, 18);
UPDATE `universes` SET `cluster_id` = 4 WHERE `cluster_id` IS NULL AND `id` IN (10, 22);
UPDATE `universes` SET `cluster_id` = 5 WHERE `cluster_id` IS NULL AND `id` IN (19, 20);

INSERT INTO `site_settings` (`setting_key`, `setting_value`)
VALUES ('schema_version', '3.1.0')
ON DUPLICATE KEY UPDATE `setting_value` = '3.1.0';

INSERT IGNORE INTO `schema_migrations` (`version`, `description`)
VALUES ('3.1.0', 'Universe Clusters (editable grouping/switching) and Collapse/Big Crunch/Void/Abyss fate states');

-- ============================================================================
-- The Parallel Universes of Atosh — v2.1 Non-Destructive Extension
-- Adds Quick Decision / Timestamped Moment fields & YouTube Video Status
-- onto `universe_posts`. Safe to run after v2 migration.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE `universe_posts`
  MODIFY COLUMN `post_type` ENUM('blog','history','journal','milestone','decision') NOT NULL DEFAULT 'blog',
  ADD COLUMN `event_time` DATETIME DEFAULT NULL AFTER `event_date`,
  ADD COLUMN `decision_reason` TEXT DEFAULT NULL AFTER `content`,
  ADD COLUMN `video_status` ENUM('none','idea','scripting','filming','editing','published') NOT NULL DEFAULT 'none' AFTER `tags`,
  ADD COLUMN `youtube_url` VARCHAR(500) DEFAULT NULL AFTER `video_status`;

INSERT INTO `site_settings` (`setting_key`, `setting_value`)
VALUES ('schema_version', '2.1.0')
ON DUPLICATE KEY UPDATE `setting_value` = '2.1.0';

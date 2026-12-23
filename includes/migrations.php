<?php
/**
 * Idempotent, Non-Destructive v2 Database Migration Engine
 * Safely upgrades existing v1 MySQL/MariaDB databases (MySQL 5.7+, 8.0+, MariaDB 10.3+)
 * without dropping tables or losing existing data.
 */

declare(strict_types=1);

/**
 * Inspect whether v2 schema elements & tables are installed.
 */
function v2_migration_status(PDO $pdo): array
{
    $dbName = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();

    $requiredCols = [
        'universe_type', 'visibility', 'start_date', 'end_date', 'lifestyle_notes', 'cover_image',
        'parent_universe_id', 'fork_reason', 'fork_date', 'demand_level', 'monthly_demand_amount', 'is_demo',
        'cluster_id', 'end_reason', 'ended_at',
    ];
    $existingCols = [];
    if ($dbName !== '') {
        $stmt = $pdo->prepare(
            'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = "universes"'
        );
        $stmt->execute([$dbName]);
        $existingCols = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    $missingCols = array_values(array_diff($requiredCols, $existingCols));

    $requiredTables = [
        'site_settings', 'universe_posts', 'universe_media', 'plans',
        'schema_migrations', 'login_attempts', 'activity_logs',
        'gita_students', 'gita_attendance', 'gita_lessons', 'gita_expenses',
        'finance_transactions', 'universe_clusters',
    ];
    $existingTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $missingTables = array_values(array_diff($requiredTables, $existingTables));

    if (in_array('universe_posts', $existingTables, true) && $dbName !== '') {
        $pStmt = $pdo->prepare(
            'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = "universe_posts"'
        );
        $pStmt->execute([$dbName]);
        $existingPostCols = $pStmt->fetchAll(PDO::FETCH_COLUMN);
        foreach (['decision_reason', 'event_time', 'video_status', 'youtube_url'] as $pc) {
            if (!in_array($pc, $existingPostCols, true)) {
                $missingCols[] = "universe_posts.{$pc}";
            }
        }
    }

    $seedCheckIds = [16, 17, 18, 19, 20, 21, 22, 23, 24, 25];
    $existingSeedIds = [];
    if (in_array('universes', $existingTables, true)) {
        $existingSeedIds = array_map(
            'intval',
            $pdo->query('SELECT id FROM universes WHERE id IN (16,17,18,19,20,21,22,23,24,25)')->fetchAll(PDO::FETCH_COLUMN)
        );
    }
    $missingSeeds = array_values(array_diff($seedCheckIds, $existingSeedIds));

    $isComplete = empty($missingCols) && empty($missingTables) && empty($missingSeeds);

    return [
        'complete'       => $isComplete,
        'missing_cols'   => $missingCols,
        'missing_tables' => $missingTables,
        'missing_seeds'  => $missingSeeds,
        'schema_version' => $isComplete ? '3.1.0' : '2.x / 3.0',
    ];
}

/**
 * Run idempotent v2 schema migration and seed the 7 new universes (safe to re-run).
 */
function run_v2_migration(PDO $pdo): array
{
    $logs = [];
    $dbName = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();

    $colCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = "universes" AND COLUMN_NAME = ?'
    );
    $idxCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = "universes" AND INDEX_NAME = ?'
    );

    // 1. Expand status ENUM to include 'completed'
    $pdo->exec(
        "ALTER TABLE `universes`
         MODIFY COLUMN `status` ENUM('exploring','active','paused','completed') NOT NULL DEFAULT 'exploring'"
    );
    $logs[] = 'Updated universes.status ENUM (added completed).';

    // 2. Add missing columns to `universes`
    $columnsToAdd = [
        'universe_type' => "ADD COLUMN `universe_type` ENUM('active_career','past_chapter','seasonal','goal_project','media_channel','idea_spark') NOT NULL DEFAULT 'active_career' AFTER `category`",
        'visibility'    => "ADD COLUMN `visibility` ENUM('public','private') NOT NULL DEFAULT 'public' AFTER `universe_type`",
        'start_date'    => "ADD COLUMN `start_date` DATE DEFAULT NULL AFTER `visibility`",
        'end_date'      => "ADD COLUMN `end_date` DATE DEFAULT NULL AFTER `start_date`",
        'lifestyle_notes' => "ADD COLUMN `lifestyle_notes` TEXT DEFAULT NULL AFTER `risks_and_challenges`",
        'cover_image'   => "ADD COLUMN `cover_image` VARCHAR(500) DEFAULT NULL AFTER `lifestyle_notes`",
    ];

    foreach ($columnsToAdd as $col => $ddl) {
        $colCheck->execute([$dbName, $col]);
        if ((int)$colCheck->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE `universes` {$ddl}");
            $logs[] = "Added column universes.{$col}.";
        }
    }

    // 3. Add helpful indexes
    $indexes = [
        'idx_universes_type'       => 'ADD KEY `idx_universes_type` (`universe_type`)',
        'idx_universes_visibility' => 'ADD KEY `idx_universes_visibility` (`visibility`)',
    ];
    foreach ($indexes as $idxName => $ddl) {
        $idxCheck->execute([$dbName, $idxName]);
        if ((int)$idxCheck->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE `universes` {$ddl}");
            $logs[] = "Added index {$idxName}.";
        }
    }

    // 4. Sync existing idea sparks
    $pdo->exec("UPDATE `universes` SET `universe_type` = 'idea_spark' WHERE `is_idea_spark` = 1");

    // 5. Create new v2 tables if missing
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `site_settings` (
          `setting_key` VARCHAR(100) NOT NULL,
          `setting_value` TEXT DEFAULT NULL,
          `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`setting_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `universe_posts` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    // Ensure v2.1 columns exist on pre-existing universe_posts tables
    $pdo->exec(
        "ALTER TABLE `universe_posts`
         MODIFY COLUMN `post_type` ENUM('blog','history','journal','milestone','decision') NOT NULL DEFAULT 'blog'"
    );
    $postColCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = "universe_posts" AND COLUMN_NAME = ?'
    );
    foreach ([
        'decision_reason' => 'ADD COLUMN `decision_reason` TEXT DEFAULT NULL AFTER `content`',
        'event_time'      => 'ADD COLUMN `event_time` DATETIME DEFAULT NULL AFTER `event_date`',
        'video_status'    => "ADD COLUMN `video_status` ENUM('none','idea','scripting','filming','editing','published') NOT NULL DEFAULT 'none' AFTER `tags`",
        'youtube_url'     => 'ADD COLUMN `youtube_url` VARCHAR(500) DEFAULT NULL AFTER `video_status`',
    ] as $pCol => $pDdl) {
        $postColCheck->execute([$dbName, $pCol]);
        if ((int)$postColCheck->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE `universe_posts` {$pDdl}");
            $logs[] = "Added column universe_posts.{$pCol}.";
        }
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `universe_media` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `plans` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $logs[] = 'Verified v2 tables (site_settings, universe_posts, universe_media, plans).';

    // 6. Default site settings
    $defaults = [
        'schema_version'      => '2.0.0',
        'site_name_bn'        => 'দ্য প্যারালাল ইউনিভার্স অফ অতশ',
        'site_name_en'        => 'The Parallel Universes of Atosh',
        'owner_tagline_bn'    => 'সাইবার সিকিউরিটি, শিক্ষকতা, কৃষি, অতীত অধ্যায়, স্বপ্ন ও ইউটিউব জার্নির একক ব্লুপ্রিন্ট',
        'owner_tagline_en'    => 'Cybersecurity, Teaching, Farming, Past Chapters, Dreams & YouTube Journey',
        'fb_group_url'        => 'https://www.facebook.com/groups/',
        'youtube_channel_url' => 'https://www.youtube.com/',
        'default_visibility'  => 'public',
    ];
    $setStmt = $pdo->prepare(
        'INSERT IGNORE INTO `site_settings` (`setting_key`, `setting_value`) VALUES (?, ?)'
    );
    foreach ($defaults as $k => $v) {
        $setStmt->execute([$k, $v]);
    }
    $pdo->prepare('INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES ("schema_version", "2.0.0") ON DUPLICATE KEY UPDATE `setting_value` = "2.0.0"')->execute();
    $logs[] = 'Initialized default site_settings.';

    // 7. Seed 7 new universes (never overwriting existing rows with same ID)
    $newUniverses = [
        [16, 'সাইবার সিকিউরিটি এক্সপার্ট', 'Cybersecurity Expert', '🔐', 'Cybersecurity', 'active_career', 'public', '2025-01-01', null,
         'এথিক্যাল হ্যাকিং, পেনিট্রেশন টেস্টিং, ওয়েব/অ্যাপ সিকিউরিটি অডিট, বাগ বাউন্টি এবং সাইবার সচেতনতা প্রশিক্ষণ নিয়ে তৈরি পেশাগত ইউনিভার্স। নিরাপদ ডিজিটাল সিস্টেম গড়ে তোলা ও বাস্তব কেস স্টাডি ডকুমেন্টেশন।',
         'সিকিউরিটি কনসালটেন্ট, SOC অ্যানালিস্ট, কর্পোরেট সাইবার অ্যাওয়ারনেস ট্রেইনার এবং ইউটিউবে বাংলা সাইবার সিকিউরিটি এডুকেটর।',
         120000.00, 12000.00,
         'দ্রুত পরিবর্তনশীল থ্রেট ল্যান্ডস্কেপ, সার্টিফিকেশনের উচ্চ খরচ, আইনি ও এথিক্যাল সীমা মেনে টেস্টিং পরিচালনার দায়িত্ব।',
         'রাতের শান্ত পরিবেশে ল্যাব প্র্যাকটিস, CTF চ্যালেঞ্জ, নোটবুক/ডকুমেন্টেশন ও নিরবচ্ছিন্ন শেখার ডিসিপ্লিনড লাইফস্টাইল।',
         0, 25000.00, 120000.00, 35, 'active'],
        [17, 'মাশরুম চাষ', 'Mushroom Farming', '🍄', 'Agriculture', 'seasonal', 'public', null, null,
         'কম জায়গায় ও নিয়ন্ত্রিত আর্দ্রতায় ওয়েস্টার/মিল্কি মাশরুম চাষের বাস্তব অভিজ্ঞতা ও সিজনাল এগ্রো-ইউনিভার্স। স্পন সংগ্রহ থেকে শুরু করে চাষ, সংগ্রহ, প্যাকেজিং ও লোকাল মার্কেটে বিক্রি।',
         'ড্রাই মাশরুম পাউডার, মাশরুম আচার অথবা নতুন চাষিদের জন্য স্পন ও ট্রেনিং সাপ্লাই।',
         35000.00, 12000.00,
         'অতিরিক্ত তাপমাত্রা/আর্দ্রতা, ফাঙ্গাল কন্টামিনেশন, দ্রুত পচনশীলতা এবং স্থানীয় বাজারে ক্রেতা তৈরি করার চ্যালেঞ্জ।',
         'প্রতিদিন সকালে ও বিকেলে স্প্রে, তাপমাত্রা ও আর্দ্রতা চেক করার শান্ত, প্রকৃতি-ঘেঁষা রুটিন।',
         0, 5000.00, 30000.00, 20, 'exploring'],
        [18, 'অফ-সিজনে আলু চাষ', 'Off-Season Potato Farming', '🥔', 'Agriculture', 'seasonal', 'public', null, null,
         'সাধারণ মৌসুমের বাইরে (অফ-সিজন) বিশেষ জাত ও ব্যবস্থাপনায় আলু চাষের সিজনাল কৃষি ইউনিভার্স। কম সরবরাহের সময়ে ভালো বাজারদর ধরার জন্য পরীক্ষামূলক চাষাবাদ ও খরচের হিসাব সংরক্ষণ।',
         'কন্ট্রাক্ট ফার্মিং, আগাম আলু বীজ সংরক্ষণ বা মৌসুমি সবজি/ভুট্টা চাষের সাথে রোটেশন।',
         60000.00, 28000.00,
         'অফ-সিজনে রোগবালাই ও অতিরিক্ত তাপ/বৃষ্টির ঝুঁকি, বীজের উচ্চ দাম এবং উপযুক্ত জমির পানি নিষ্কাশন ব্যবস্থা।',
         'ভোরবেলা মাঠে যাওয়া, কৃষকদের সাথে সরাসরি কাজ, মাটির গন্ধ ও মৌসুমি পরিকল্পনানির্ভর বাস্তববাদী লাইফস্টাইল।',
         0, 10000.00, 55000.00, 15, 'exploring'],
        [19, 'কম্পিউটারের দোকান (৬ মাসের অধ্যায়)', 'Computer Shop — 6-Month Chapter', '🖥️', 'Business', 'past_chapter', 'private', '2025-01-01', '2025-06-30',
         'গত বছরের ৬ মাসের জন্য পরিচালিত কম্পিউটার দোকানের আলাদা ইউনিভার্স। সার্ভিসিং, এক্সেসরিজ বিক্রি, কাস্টমার ম্যানেজমেন্ট, দৈনিক ক্যাশফ্লো এবং বাস্তব ব্যবসা শেখার অভিজ্ঞতার ইতিহাস।',
         'অনলাইন টেক সার্ভিস/অর্ডার-বেসড পিসি বিল্ড, অথবা রিপেয়ার ও কনসালটেন্সি দিয়ে কম খরচে ব্যবসা পরিচালনা।',
         45000.00, 22000.00,
         'দোকান ভাড়া ও ইউটিলিটি খরচ, বাকি বিক্রি (বকেয়া), হার্ডওয়্যার মার্কেটের দামের ওঠানামা এবং দীর্ঘসময় দোকানে আটকে থাকা।',
         'সকাল থেকে রাত দোকানে কাস্টমার, প্রিন্টিং/সার্ভিসিং ও প্রতিদিনের হিসাব-নিকাশে ব্যস্ত উদ্যোক্তা লাইফস্টাইল। (সঠিক তারিখ ও হিসাব Admin Panel থেকে আপডেট করুন)',
         0, 0.00, 150000.00, 100, 'completed'],
        [20, 'নগদে জব (৬ মাসের অধ্যায়)', 'Nagad Job — 6-Month Chapter', '💼', 'Career & Job', 'past_chapter', 'private', '2025-07-01', '2025-12-31',
         'নগদে ৬ মাসের চাকরির আলাদা ইউনিভার্স। কর্পোরেট/ফিল্ড অপারেশন অভিজ্ঞতা, টিমওয়ার্ক, মাসিক বেতন ও খরচ ব্যবস্থাপনা এবং সেই সময়ের ভিন্ন জীবনধারার স্মৃতি ও শিক্ষা সংরক্ষণ।',
         'ফিনটেক ও পেমেন্ট গেটওয়ে কনসালটেন্সি, ডিজিটাল বিজনেস ডেভেলপমেন্ট অথবা স্বাধীন টেক ক্যারিয়ার।',
         30000.00, 15000.00,
         'নির্দিষ্ট ডিউটি সময় ও টার্গেট চাপ, ব্যক্তিগত প্রজেক্টে সময় কম পাওয়া এবং একঘেয়ে রুটিন।',
         'সকালের ফিক্সড অফিস/ফিল্ড শিডিউল, সহকর্মীদের সাথে আড্ডা, মাসিক বেতন বাজেট ও শৃঙ্খলাবদ্ধ চাকরিজীবী লাইফস্টাইল। (সঠিক তারিখ ও হিসাব Admin Panel থেকে আপডেট করুন)',
         0, 0.00, 50000.00, 100, 'completed'],
        [21, 'টেলিস্কোপ কেনার স্বপ্ন ও মিশন', 'Telescope Acquisition Mission', '🔭', 'Science & Space', 'goal_project', 'public', '2026-12-01', null,
         'রাতের আকাশ, চাঁদ, শনি/বৃহস্পতি গ্রহ ও গভীর মহাকাশ পর্যবেক্ষণের জন্য নিজের প্রথম ভালো মানের টেলিস্কোপ কেনার আলাদা মিশন ইউনিভার্স। মডেল রিসার্চ, বাজেট সেভিংস, প্রতিবন্ধকতা ও কেনার পর অ্যাস্ট্রো-ভিডিও তৈরি।',
         'শুরুতে ভালো মানের অ্যাস্ট্রোনমি বাইনোকুলার (10x50 বা 15x70) নিয়ে আকাশ চেনা ও বাজেট জমে গেলে ডবসোনিয়ান/রিফ্র্যাক্টর টেলিস্কোপ কেনা।',
         0.00, 1500.00,
         'বাংলাদেশে লাইট পলিউশন (আলোর দূষণ), উচ্চ আমদানি মূল্য, আসল/ভালো অপটিক্স পাওয়ার অসুবিধা ও বর্ষায় আর্দ্রতা/ছত্রাকের ঝুঁকি।',
         'ছাদে বসে তারার আকাশ দেখা, স্টার-চার্ট ও অ্যাপ দিয়ে গ্রহ খোঁজা, এবং অ্যাস্ট্রো-ফটোগ্রাফি শেখার কৌতূহলী ও প্রশান্ত লাইফস্টাইল।',
         0, 8000.00, 65000.00, 18, 'active'],
        [22, 'ইউটিউব চ্যানেল ও সোশ্যাল মিডিয়া হাব', 'YouTube Channels & Social Media Hub', '📺', 'Media & Gaming', 'media_channel', 'public', '2026-12-01', null,
         'বিভিন্ন ইউনিভার্স (সাইবার সিকিউরিটি, টিচিং, মাশরুম/আলু চাষ, কম্পিউটার দোকান/নগদ জবের গল্প, টেলিস্কোপ ও লাইফ জার্নি) নিয়ে একাধিক ইউটিউব চ্যানেল পরিচালনা ও সোশ্যাল মিডিয়ায় শেয়ার করার কেন্দ্রীয় ইউনিভার্স।',
         'ফেসবুক পেজ, রিলস, শর্টস, ব্লগ ও নিউজলেটারে একই কনটেন্ট রি-পারপাস করে মাল্টি-প্ল্যাটফর্ম অডিয়েন্স গড়ে তোলা।',
         80000.00, 10000.00,
         'ধারাবাহিকতা বজায় রাখা, অ্যালগরিদম পরিবর্তন, শুটিং-এডিটিংয়ে অতিরিক্ত সময় লাগা এবং বার্নআউট।',
         'প্রতিটি অভিজ্ঞতা ও প্রজেক্টকে গল্পের মতো ডকুমেন্ট করা, স্ক্রিপ্ট-শুট-এডিট-পাবলিশ রুটিন ও কমিউনিটির সাথে সংযোগ।',
         0, 12000.00, 75000.00, 22, 'active'],
        [23, 'জুনিয়র আইটি এক্সিকিউটিভ (অভিজাত ও অটো রাইস মিল)', 'Junior IT Executive — Abhijat & Rice Mill', '🛠️', 'Career & Job', 'active_career', 'public', '2026-01-01', null,
         'নীলফামারীতে একই কোম্পানির দুটি ইউনিটে — অভিজাত ফুড অ্যান্ড বেভারেজ ইন্ডাস্ট্রিজ এবং শামসুল হক অটো রাইস মিল — পার্টটাইম জুনিয়র আইটি এক্সিকিউটিভ হিসেবে বর্তমান কর্মজীবন। কৌশিক দাদার মাধ্যমে যুক্ত হয়েছি। কাজ: অফিসের কম্পিউটার সাপোর্ট, অভ্যন্তরীণ ওয়েব অ্যাপ তৈরি, এবং উইন্ডোজ, পিসি ও প্রিন্টার ট্রাবলশুটিং।',
         'একই দক্ষতা ব্যবহার করে ফুল-টাইম সিস্টেম অ্যাডমিন, আইটি কনসালটেন্ট অথবা স্থানীয় মিল/ফ্যাক্টরিগুলোর জন্য এএমসি (AMC) আইটি সাপোর্ট সার্ভিস দেওয়া।',
         0.00, 3500.00,
         'দুই জায়গায় যাওয়া-আসা ও সময় সমন্বয়, হঠাৎ পিসি/প্রিন্টার ডাউনটাইম, এবং প্রাইভেট টিউশনির সাথে ব্যস্ত রুটিন ব্যালেন্স করা।',
         'বর্তমান দৈনন্দিন রুটিন: বাইকে করে অফিসে যাওয়া-আসা, দুপুরে অফিসে পৌঁছে সেখানেই দুপুরের খাবার খাওয়া, অফিসের আইটি ও ওয়েব অ্যাপের কাজ শেষ করে সন্ধ্যা/রাতের দিকে প্রাইভেট পড়িয়ে বাড়ি ফেরা। (সঠিক বেতন ও জয়েনিং তারিখ Admin Panel থেকে আপডেট করুন)',
         0, 0.00, 20000.00, 50, 'active'],
        [24, 'সহজ ওয়েব (Sohoj Web) — ওয়েব অ্যাপ স্টার্টআপ', 'Sohoj Web — Web App Startup', '🌐', 'Technology', 'active_career', 'public', '2026-01-01', null,
         'কৌশিক দাদার (যার মাধ্যমে অভিজাতে যুক্ত হয়েছি) সাথে মিলে গড়ে তোলা পার্টটাইম ওয়েব অ্যাপ স্টার্টআপ ও ফ্রিল্যান্সিং সার্ভিস। অফিসের বাইরে এবং ফাঁকা সময়ে আমরা বিভিন্ন ক্লায়েন্টের জন্য ওয়েব অ্যাপ তৈরি করে সার্ভিস দিচ্ছি এবং নিয়মিত টুকটাক আর্নিং করছি।',
         'নিজস্ব SaaS প্রোডাক্ট/রেডিমেড সফটওয়্যার প্যাকেজ (স্কুল, রাইস মিল, শপ ম্যানেজমেন্ট) বানিয়ে সাবস্ক্রিপশন মডেলে বিক্রি করা।',
         0.00, 5000.00,
         'ক্লায়েন্ট প্রজেক্টের সময়সীমা রক্ষা, পার্টটাইম সময়ের সীমাবদ্ধতা, এবং প্রাইসিং/পেমেন্ট ম্যানেজমেন্ট।',
         'অফিসের কাজের বাইরে ও ফাঁকা সময়ে কৌশিক দাদার সাথে কোলাবোরেশন করে ওয়েব অ্যাপ ডেভেলপমেন্ট, ক্লায়েন্ট সাপোর্ট ও ফ্রিল্যান্সিং আর্নিংয়ের উদ্যোগী লাইফস্টাইল। (আয় ও বাজেট Admin Panel থেকে আপডেট করুন)',
         0, 0.00, 50000.00, 35, 'active'],
    ];

    $insUniv = $pdo->prepare(
        'INSERT IGNORE INTO `universes`
         (`id`, `title_bn`, `title_en`, `icon`, `category`, `universe_type`, `visibility`, `start_date`, `end_date`,
          `description`, `plan_b_alternative`, `livelihood_monthly_income`, `monthly_running_cost`,
          `risks_and_challenges`, `lifestyle_notes`, `is_idea_spark`, `allocated_savings`, `target_budget`, `progress_percent`, `status`)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insertedCount = 0;
    foreach ($newUniverses as $row) {
        $insUniv->execute($row);
        if ($insUniv->rowCount() > 0) {
            $insertedCount++;
        }
    }
    $logs[] = "Seeded {$insertedCount} new universe(s) (IDs 16–22; existing rows untouched).";

    // Seed roadmap steps for newly added universes
    $roadmapSeeds = [
        [16, 1, 'ব্যক্তিগত পোর্টফোলিও ও সাইবার সিকিউরিটি ল্যাব সেটআপ', 'TryHackMe/HTB প্রোফাইল, OWASP Top 10 ও নিজস্ব PHP অ্যাপ অডিট।', '2027-01-31', 'in_progress'],
        [16, 2, 'ওয়েব অ্যাপ পেনিট্রেশন টেস্টিং চেকলিস্ট ও নোটস তৈরি', 'প্রতিটি প্রজেক্টে সিকিউরিটি রিভিউ স্ট্যান্ডার্ড চালু করা।', '2027-03-15', 'todo'],
        [16, 3, 'প্রথম সাইবার সিকিউরিটি টিউটোরিয়াল সিরিজ রেকর্ড করা', 'বাংলায় সাধারণ মানুষ ও ডেভেলপারদের জন্য সিকিউরিটি গাইড।', '2027-05-01', 'todo'],
        [17, 1, 'ওয়েস্টার মাশরুম স্পন সোর্স ও ঘরের আর্দ্রতা পরীক্ষা', 'স্থানীয় বিশ্বস্ত স্পন সরবরাহকারীর তালিকা ও খরচ নোট।', '2027-02-01', 'todo'],
        [17, 2, 'ছোট পরিসরে ১০-১৫ ব্যাগ পাইলট চাষ শুরু', 'লাভ-ক্ষতি ও দৈনিক যত্নের ব্লগ/ভিডিও ডকুমেন্টেশন।', '2027-03-10', 'todo'],
        [18, 1, 'অফ-সিজন আলুর জাত ও মাটি প্রস্তুতি রিসার্চ', 'স্থানীয় কৃষি কর্মকর্তার সাথে পরামর্শ ও বীজের দাম যাচাই।', '2027-02-20', 'todo'],
        [19, 1, '৬ মাসের অভিজ্ঞতা, লাভ-ক্ষতি ও শেখার সারাংশ ব্লগ লেখা', 'কম্পিউটার দোকানের ভালো দিক ও ভুলগুলো সংরক্ষণ করা।', '2027-01-15', 'in_progress'],
        [20, 1, 'নগদ চাকরির ৬ মাসের অভিজ্ঞতা ও লাইফস্টাইল হিস্ট্রি লগ', 'কর্পোরেট অভিজ্ঞতা, স্কিল ও ভবিষ্যতের জন্য শিক্ষা নোট।', '2027-01-20', 'in_progress'],
        [21, 1, 'বাংলাদেশে পাওয়া যায় এমন টেলিস্কোপ মডেল ও দাম তুলনা', 'Refractor vs Dobsonian (70mm/90mm/130mm) ও অপটিক্স মান যাচাই।', '2027-01-25', 'in_progress'],
        [21, 2, 'আলাদা টেলিস্কোপ সেভিংস ফান্ড তৈরি ও মাসিক জমা শুরু', 'প্রতি মাসে নির্দিষ্ট পরিমাণ টাকা এই মিশনে বরাদ্দ রাখা।', '2027-02-28', 'todo'],
        [21, 3, 'টেলিস্কোপ কেনা ও প্রথম চাঁদ/গ্রহ পর্যবেক্ষণ ভিডিও শুট', 'আনবক্সিং ও প্রথম রাতের আকাশের অভিজ্ঞতা ইউটিউবে শেয়ার।', '2027-08-30', 'todo'],
        [22, 1, 'প্রতিটি চ্যানেলের নিশ, নাম ও প্লেলিস্ট স্ট্রাকচার চূড়ান্ত করা', 'Tech/Cyber, Agro/Life Stories, Space/Telescope ও Education।', '2027-01-30', 'in_progress'],
        [22, 2, 'প্রথম ৫টি প্যারালাল ইউনিভার্স স্টোরি ভিডিও স্ক্রিপ্ট তৈরি', 'কম্পিউটার দোকান, নগদ জব, কৃষি ও টিচিং অভিজ্ঞতা নিয়ে গল্প।', '2027-03-10', 'todo'],
    ];
    $chkRm = $pdo->prepare('SELECT COUNT(*) FROM roadmap_steps WHERE universe_id = ? AND step_order = ?');
    $insRm = $pdo->prepare('INSERT INTO roadmap_steps (universe_id, step_order, title, notes, target_date, status) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($roadmapSeeds as $r) {
        $chkRm->execute([$r[0], $r[1]]);
        if ((int)$chkRm->fetchColumn() === 0) {
            $insRm->execute($r);
        }
    }

    // Seed equipment items
    $eqSeeds = [
        [21, 'প্রাইমারি টেলিস্কোপ (যেমন: 90mm Refractor বা 130mm Dobsonian)', 45000.00, 0.00, 'pending', 'high', 'আপনার পছন্দ ও বাজারদর অনুযায়ী পরিবর্তনযোগ্য বাজেট।'],
        [21, 'অতিরিক্ত আইপিস ও 2x Barlow Lens', 8500.00, 0.00, 'pending', 'medium', 'চাঁদ ও গ্রহের বিস্তারিত দৃশ্যের জন্য।'],
        [21, 'ফোন অ্যাডাপ্টার মাউন্ট ও স্টেবল ট্রাইপড', 6500.00, 0.00, 'pending', 'medium', 'মোবাইল দিয়ে অ্যাস্ট্রো-ফটোগ্রাফি ও ভিডিও রেকর্ডিং।'],
        [21, 'ড্রাই বক্স / সিলিকা জেল ও লেন্স ক্লিনিং কিট', 5000.00, 0.00, 'pending', 'low', 'বর্ষায় ফাঙ্গাস থেকে অপটিক্স রক্ষা করার জন্য।'],
        [16, 'সিকিউরিটি ল্যাব ও সার্টিফিকেশন ফান্ড', 35000.00, 0.00, 'pending', 'high', 'কোর্স, ল্যাব সাবস্ক্রিপশন ও এক্সাম ভাউচার।'],
        [17, 'মাশরুম স্পন, পলি ব্যাগ ও স্প্রেয়ার সেট', 8000.00, 0.00, 'pending', 'high', 'প্রাথমিক পাইলট ব্যাচ সেটআপ।'],
        [22, 'ট্রাইপড, সফটবক্স লাইট ও ব্যাকআপ মাইক সেট', 12000.00, 0.00, 'pending', 'medium', 'একাধিক চ্যানেলের দ্রুত শুটিংয়ের জন্য।'],
    ];
    $chkEq = $pdo->prepare('SELECT COUNT(*) FROM equipment_items WHERE universe_id = ? AND item_name = ?');
    $insEq = $pdo->prepare('INSERT INTO equipment_items (universe_id, item_name, estimated_cost, actual_cost, status, priority, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($eqSeeds as $eq) {
        $chkEq->execute([$eq[0], $eq[1]]);
        if ((int)$chkEq->fetchColumn() === 0) {
            $insEq->execute($eq);
        }
    }

    // Seed obstacles
    $obSeeds = [
        [21, 'বাজেট সংকট ও একসাথে বড় টাকা জোগাড়ের চাপ', 'high', 'মাসিক সেভিংস প্ল্যান করা এবং প্রয়োজনে আগে সেকেন্ড-হ্যান্ড/বাইনোকুলার দিয়ে শুরু করা।', 'open'],
        [21, 'শহরের লাইট পলিউশন ও বর্ষায় মেঘলা আকাশ', 'medium', 'শীতকালে (নভেম্বর-ফেব্রুয়ারি) ও শহরের বাইরে ছাদ/গ্রামে পর্যবেক্ষণ সেশন করা।', 'open'],
        [21, 'নকল বা নিম্নমানের অপটিক্স কেনার ঝুঁকি', 'medium', 'অভিজ্ঞ অ্যাস্ট্রোনমি গ্রুপের রিভিউ দেখে ও ট্রাস্টেড শপ থেকে যাচাই করে কেনা।', 'open'],
        [16, 'বারবার নতুন টুল ও টেকনোলজির কারণে ফোকাস হারানো', 'medium', 'একবারে একটি টপিক (যেমন Web AppSec) ধরে ডিপ ল্যাব ও নোট তৈরি করা।', 'open'],
        [17, 'ঘরে আর্দ্রতা ও ফাঙ্গাল কন্টামিনেশন নিয়ন্ত্রণ', 'medium', 'পরিষ্কার পরিবেশ, নিয়মিত স্প্রে ও বায়ুচলাচল নিশ্চিত করা।', 'open'],
        [18, 'অফ-সিজনে অতিরিক্ত বৃষ্টি বা তাপমাত্রায় ফলন ক্ষতি', 'high', 'উঁচু জমি, ভালো ড্রেনেজ ও সঠিক রোগ প্রতিরোধী জাত নির্বাচন।', 'open'],
        [22, 'একাধিক চ্যানেল একসাথে চালাতে গিয়ে অনিয়মিত আপলোড', 'high', 'একবারে একটি মেইন চ্যানেলে সপ্তাহে ১টি ভিডিও ফোকাস করে ব্যাচ শুটিং করা।', 'open'],
    ];
    $chkOb = $pdo->prepare('SELECT COUNT(*) FROM obstacles WHERE universe_id = ? AND obstacle_title = ?');
    $insOb = $pdo->prepare('INSERT INTO obstacles (universe_id, obstacle_title, severity, solution_plan, status) VALUES (?, ?, ?, ?, ?)');
    foreach ($obSeeds as $ob) {
        $chkOb->execute([$ob[0], $ob[1]]);
        if ((int)$chkOb->fetchColumn() === 0) {
            $insOb->execute($ob);
        }
    }

    // 8. Enrich Universe #5: Friday Morning Gita School (Spirituality Universe)
    $pdo->prepare(
        "UPDATE `universes` SET
          `title_bn` = ?, `title_en` = ?, `universe_type` = 'active_career', `visibility` = 'public',
          `start_date` = '2022-01-01', `end_date` = NULL,
          `description` = ?, `lifestyle_notes` = ?, `risks_and_challenges` = ?, `status` = 'active'
         WHERE `id` = 5"
    )->execute([
        'আধ্যাত্মিকতা ও শুক্রবার সকালের গীতা স্কুল',
        'Spirituality & Friday Gita School',
        'গত ৪ বছর ধরে প্রতি শুক্রবার সকালে নিজের বাড়িতে এলাকার শিক্ষার্থীদের ফ্রিতে গীতা পাঠ, গান, নৈতিক শিক্ষা ও ধর্মগ্রন্থ শেখানোর আজীবন ব্রত। স্কুল, কলেজ ও সামাজিক অনুষ্ঠানে যেভাবে শুদ্ধভাবে গীতা পাঠ করতে হবে তা হাতে-কলমে শেখানো হয় এবং নিজেও নিয়মিত ধর্মগ্রন্থ শেখার চেষ্টা করি। পূর্বের প্রজেক্ট: "Learn English with Gita" এবং নিজের লেখা বই "Learn English with Ashtavakra Gita" (২০২৪ সালে ২০ জন শিক্ষার্থী ভর্তি)। বর্তমান লক্ষ্য: ৳৩০০ ভর্তি ফি ও ডকুমেন্টস (জন্ম নিবন্ধন, বাবা-মায়ের ভোটার আইডি ফটোকপি) সংগ্রহ করে সাউন্ড সিস্টেম কেনা ও সামনে সরস্বতী পূজা আয়োজন করা।',
        'শুক্রবার সকালের পবিত্র ও আনন্দময় রুটিন: ভোরবেলা প্রস্তুতি, বাড়িতে আসা শিক্ষার্থীদের গীতা পাঠ ও গান শেখানো, শেষে ভালোবাসার সাথে খিচুড়ি, চকলেট ও বিস্কুট খাওয়ানো। যতদিন জীবন আছে প্রতি শুক্রবার এটা চালিয়ে যাওয়ার অঙ্গীকার।',
        'নিয়মিত খিচুড়ি/প্রসাদ ও নাস্তার খরচ, সাউন্ড সিস্টেম ও পূজা আয়োজনের বাজেট, শিক্ষার্থীদের উপস্থিতি ও ডকুমেন্টস গুছিয়ে সংরক্ষণ করা।',
    ]);

    foreach ([
        [5, 3, 'ভর্তি ফরম, জন্ম নিবন্ধন ও বাবা-মায়ের এনআইডি ফটোকপি সংগ্রহ', 'প্রতি শিক্ষার্থী ৳৩০০ ভর্তি ফি ও প্রয়োজনীয় ডকুমেন্টস নিয়ে রেজিস্ট্রেশন সম্পন্ন করা।', '2027-01-15', 'in_progress'],
        [5, 4, 'গীতা স্কুলের জন্য সাউন্ড সিস্টেম কেনা', 'স্কুল/কলেজ/সামাজিক অনুষ্ঠানের গীতা পাঠ ও গানের প্র্যাকটিস এবং পূজার জন্য।', '2027-01-25', 'todo'],
        [5, 5, 'সামনের সরস্বতী পূজা আয়োজন', 'শিক্ষার্থীদের অংশগ্রহণ, গীতা পাঠ, সংগীত ও প্রসাদ/খিচুড়ি আয়োজন।', '2027-02-10', 'todo'],
    ] as $gr) {
        $chkRm->execute([$gr[0], $gr[1]]);
        if ((int)$chkRm->fetchColumn() === 0) {
            $insRm->execute($gr);
        }
    }

    foreach ([
        [5, 'হোয়াইটবোর্ড (ধীরে ধীরে সংগৃহীত)', 3500.00, 3500.00, 'purchased', 'high', 'শুক্রবার সকালের গীতা ও ইংরেজি ক্লাসের জন্য আগে থেকেই কেনা হয়েছে। (সঠিক মূল্য এডিট করুন)'],
        [5, 'প্রজেক্টর (ধীরে ধীরে সংগৃহীত)', 15000.00, 15000.00, 'purchased', 'high', 'ভিজ্যুয়াল শিক্ষা ও ধর্মগ্রন্থ ক্লাসের জন্য কেনা হয়েছে। (সঠিক মূল্য এডিট করুন)'],
        [5, 'সাউন্ড সিস্টেম (মাইক ও স্পিকার সেট)', 12000.00, 0.00, 'pending', 'high', 'শিক্ষার্থীদের ৳৩০০ ভর্তি ফি ফান্ড থেকে কেনার পরিকল্পনা।'],
        [5, 'সরস্বতী পূজা আয়োজন ফান্ড', 15000.00, 0.00, 'pending', 'high', 'ভর্তি ফি ও সম্মিলিত উদ্যোগে সামনে সরস্বতী পূজা।'],
        [5, 'সাপ্তাহিক খিচুড়ি, চকলেট ও বিস্কুট ফান্ড (মাসিক)', 3000.00, 0.00, 'pending', 'medium', 'প্রতি শুক্রবার সকালের শিক্ষার্থীদের আতিথেয়তা ও আনন্দ।'],
    ] as $ge) {
        $chkEq->execute([$ge[0], $ge[1]]);
        if ((int)$chkEq->fetchColumn() === 0) {
            $insEq->execute($ge);
        }
    }

    foreach ([
        [5, 'সাউন্ড সিস্টেম ও সরস্বতী পূজার জন্য একসাথে তহবিল সংগ্রহ', 'high', 'স্বচ্ছ হিসাবসহ ৳৩০০ ভর্তি ফি সংগ্রহ ও ধাপে ধাপে বাজেট পরিকল্পনা।', 'open'],
        [5, 'শিক্ষার্থীদের জন্ম নিবন্ধন ও অভিভাবকের এনআইডি ফটোকপি সংরক্ষণ', 'medium', 'প্রতিটি শিক্ষার্থীর জন্য আলাদা ফোল্ডার/ফাইল করে নিরাপদে রাখা।', 'open'],
    ] as $go) {
        $chkOb->execute([$go[0], $go[1]]);
        if ((int)$chkOb->fetchColumn() === 0) {
            $insOb->execute($go);
        }
    }

    $chkPost = $pdo->prepare('SELECT COUNT(*) FROM universe_posts WHERE universe_id = ? AND title = ?');
    $insPost = $pdo->prepare(
        'INSERT INTO universe_posts (universe_id, title, post_type, content, decision_reason, lifestyle_mood, event_date, event_time, tags, video_status, visibility, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ([
        [5, 'শুক্রবার সকালের গীতা স্কুল — ৪ বছরের আজীবন ব্রত', 'history',
         'গত ৪ বছর ধরে প্রতি শুক্রবার সকালে এলাকার শিক্ষার্থীদের আমার বাড়িতে ফ্রিতে পড়াচ্ছি। গীতা পাঠ, গান ও ধর্মগ্রন্থ শেখাই—বিশেষ করে স্কুল, কলেজ ও সামাজিক অনুষ্ঠানে যেভাবে শুদ্ধভাবে গীতা পাঠ করতে হবে। ক্লাস শেষে সবাইকে খিচুড়ি, চকলেট ও বিস্কুট খাওয়াই। নিজেও প্রতিদিন ধর্মগ্রন্থ শেখার চেষ্টা করি। যতদিন জীবন আছে, প্রতি শুক্রবার এই কাজ চালিয়ে যাব।',
         'এলাকার নতুন প্রজন্মের মাঝে নৈতিকতা, সংস্কৃতি ও ধর্মগ্রন্থের আলো ছড়িয়ে দেওয়া।',
         'ভক্তি, আনন্দ ও সেবাভাব', '2022-01-01', '2022-01-01 07:00:00',
         'gita-school,spirituality,friday-morning,free-education', 'idea', 'public', 'published'],
        [5, 'বই ও কোর্স: Learn English with Gita & Ashtavakra Gita (২০২৪ ব্যাচ — ২০ জন)', 'milestone',
         'ধর্মীয় ও শিক্ষাভিত্তিক আমার বিশেষ প্রজেক্ট ছিল "Learn English with Gita" এবং নিজের লেখা বই "Learn English with Ashtavakra Gita"। ২০২৪ সালে সেই কোর্সে ২০ জন শিক্ষার্থী ভর্তি হয়েছিল। ধীরে ধীরে হোয়াইটবোর্ড ও প্রজেক্টর কিনেছি ক্লাসের মান বাড়ানোর জন্য।',
         'ধর্মগ্রন্থের দর্শন ও ইংরেজি শেখাকে একসাথে সহজ ও আনন্দময় করা।',
         'গর্বিত ও অনুপ্রাণিত', '2024-06-01', '2024-06-01 09:00:00',
         'book,ashtavakra-gita,learn-english,2024-batch', 'scripting', 'public', 'published'],
        [5, 'সিদ্ধান্ত: ৳৩০০ ভর্তি ফি ও ডকুমেন্টস নিয়ে সাউন্ড সিস্টেম ও সরস্বতী পূজা', 'decision',
         'এবার শিক্ষার্থীদের কাছ থেকে ৳৩০০ করে ভর্তি ফি এবং প্রয়োজনীয় ডকুমেন্টস (জন্ম নিবন্ধন, বাবা-মায়ের ভোটার আইডি কার্ডের ফটোকপি) নেওয়ার সিদ্ধান্ত নিয়েছি। এই ফান্ড দিয়ে গীতা স্কুলের জন্য একটি সাউন্ড সিস্টেম কিনব এবং সামনে সরস্বতী পূজা আয়োজন করব।',
         'নিয়মশৃঙ্খলা, নিরাপদ শিক্ষার্থী রেকর্ড ও সম্মিলিতভাবে সাউন্ড সিস্টেম ও পূজার খরচ সামলানো।',
         'সংকল্পবদ্ধ ও আশাবাদী', '2026-12-23', '2026-12-23 19:19:00',
         'admission,sound-system,saraswati-puja,decision', 'idea', 'public', 'published'],
    ] as $gp) {
        $chkPost->execute([$gp[0], $gp[1]]);
        if ((int)$chkPost->fetchColumn() === 0) {
            $insPost->execute($gp);
        }
    }

    // 9. Seed child records for #23 (Junior IT Executive) & #24 (Sohoj Web Startup)
    foreach ([
        [23, 1, 'উভয় ইউনিটের পিসি, উইন্ডোজ ও প্রিন্টার মেইনটেন্যান্স চেকলিস্ট তৈরি', 'অভিজাত ফুড অ্যান্ড বেভারেজ ও শামসুল হক অটো রাইস মিলের সাধারণ সমস্যাগুলোর দ্রুত সমাধান গাইড।', '2027-01-20', 'in_progress'],
        [23, 2, 'কোম্পানির কাজের জন্য অভ্যন্তরীণ ওয়েব অ্যাপ মডিউল উন্নয়ন', 'দৈনন্দিন হিসাব ও রিপোর্টিং সহজ করার জন্য কাস্টম ওয়েব টুল।', '2027-03-15', 'in_progress'],
        [24, 1, 'সহজ ওয়েব (Sohoj Web) পোর্টফোলিও সাইট ও সার্ভিস প্যাকেজ চূড়ান্ত করা', 'পূর্বের ওয়েব অ্যাপগুলো শোকেস করে স্থানীয় ও অনলাইন ক্লায়েন্ট ধরা।', '2027-02-01', 'in_progress'],
        [24, 2, 'কৌশিক দাদার সাথে প্রজেক্ট ম্যানেজমেন্ট ও পেমেন্ট শেয়ারিং সিস্টেম ঠিক করা', 'প্রতিটি ক্লায়েন্ট প্রজেক্টের স্কোপ, ডেডলাইন ও স্বচ্ছ হিসাব রাখা।', '2027-02-20', 'todo'],
    ] as $cr) {
        $chkRm->execute([$cr[0], $cr[1]]);
        if ((int)$chkRm->fetchColumn() === 0) {
            $insRm->execute($cr);
        }
    }

    foreach ([
        [23, 'আইটি ট্রাবলশুটিং টুলকিট (বুটএবল USB, নেটওয়ার্ক টেস্টার, স্ক্রুড্রাইভার সেট)', 2500.00, 0.00, 'pending', 'high', 'উইন্ডোজ, পিসি ও প্রিন্টারের দ্রুত সমাধানের জন্য।'],
        [24, 'সহজ ওয়েব ডোমেইন, হোস্টিং ও ক্লায়েন্ট ডেমো সার্ভার', 8500.00, 0.00, 'pending', 'high', 'এজেন্সি পোর্টফোলিও ও ক্লায়েন্ট টেস্ট ডিপ্লয়মেন্ট।'],
    ] as $ce) {
        $chkEq->execute([$ce[0], $ce[1]]);
        if ((int)$chkEq->fetchColumn() === 0) {
            $insEq->execute($ce);
        }
    }

    foreach ([
        [23, 'দুই অফিস (অভিজাত ও রাইস মিল) + প্রাইভেট টিউশনির সময় সমন্বয়', 'medium', 'ফিক্সড টাইম-ব্লক রাখা: দুপুর-বিকেল অফিস, সন্ধ্যা-রাত প্রাইভেট।', 'open'],
        [24, 'পার্টটাইম কাজের পাশাপাশি সহজ ওয়েবের জন্য নিয়মিত ক্লায়েন্ট ও সময় বের করা', 'high', 'সাপ্তাহিক কাজ ভাগ করে নেওয়া ও রিইউজেবল PHP/Web স্টার্টার টেমপ্লেট ব্যবহার।', 'open'],
    ] as $co) {
        $chkOb->execute([$co[0], $co[1]]);
        if ((int)$chkOb->fetchColumn() === 0) {
            $insOb->execute($co);
        }
    }

    foreach ([
        [23, 'বর্তমান রুটিন: বাইক, দুপুরের অফিস, খাবার ও সন্ধ্যায় প্রাইভেট টিউশনি', 'journal',
         'নীলফামারীতে অভিজাত ফুড অ্যান্ড বেভারেজ ইন্ডাস্ট্রিজ এবং শামসুল হক অটো রাইস মিলে পার্টটাইম জুনিয়র আইটি এক্সিকিউটিভ হিসেবে কাজ করছি (কৌশিক দাদার মাধ্যমে যুক্ত হয়েছি)। দুই জায়গাতেই কম্পিউটার সাপোর্ট, ওয়েব অ্যাপ তৈরি, এবং উইন্ডোজ/পিসি/প্রিন্টারের সমস্যা সমাধান করি। বাইকে যাওয়া-আসা করি, দুপুরের খাওয়া অফিসেই করি, আর সন্ধ্যার দিকে প্রাইভেট পড়িয়ে বাড়ি ফিরি।',
         'বাস্তব কর্পোরেট/ইন্ডাস্ট্রিয়াল আইটি অভিজ্ঞতা ও নিয়মিত আয়।',
         'কর্মব্যস্ত ও দায়িত্বশীল', '2026-12-23', '2026-12-23 19:25:00',
         'nilphamari,abhijat,auto-rice-mill,junior-it,routine', 'idea', 'public', 'published'],
        [24, 'সহজ ওয়েব (Sohoj Web): কৌশিক দাদার সাথে ওয়েব অ্যাপ স্টার্টআপ যাত্রা', 'milestone',
         'অভিজাতে ঢোকার মাধ্যম কৌশিক দাদার সাথে মিলে "সহজ ওয়েব" নামে একটি স্টার্টআপের মতো উদ্যোগ দাঁড় করাচ্ছি। অফিসের বাইরে ফাঁকা সময়ে আমরা বিভিন্ন ক্লায়েন্টকে ওয়েব অ্যাপ বানিয়ে সার্ভিস দিচ্ছি এবং ফ্রিল্যান্সিংয়ের মতো টুকটাক আর্নিং করছি।',
         'একসাথে কাজ করে স্বাধীন ও স্কেলেবল সফটওয়্যার/ওয়েব সার্ভিস ব্যবসা গড়ে তোলা।',
         'উদ্যোগী ও আশাবাদী', '2026-12-23', '2026-12-23 19:25:00',
         'sohoj-web,startup,freelancing,kaushik-dada,web-apps', 'idea', 'public', 'published'],
    ] as $cp) {
        $chkPost->execute([$cp[0], $cp[1]]);
        if ((int)$chkPost->fetchColumn() === 0) {
            $insPost->execute($cp);
        }
    }

    // 10. Run v3.0.0 security, Gita School portal, Personal Finance & Multiverse branching upgrade
    foreach (run_v3_migration($pdo) as $v3Log) {
        $logs[] = $v3Log;
    }

    // Recalculate progress for newly seeded & enriched universes
    foreach ([5, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25] as $uid) {
        if ($uid === 19 || $uid === 20) {
            continue;
        }
        recalculate_universe_progress($pdo, $uid);
    }
    $pdo->prepare('INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES ("schema_version", "3.1.0") ON DUPLICATE KEY UPDATE `setting_value` = "3.1.0"')->execute();
    $logs[] = 'Synchronized universes 16–25, Clusters, and Collapse/Void/Abyss states (v3.1.0).';

    return $logs;
}

/**
 * Idempotent v3.0.0 upgrade: Security logs, Gita School Management,
 * Personal Finance Universe (#25), Multiverse branching & demand columns.
 */
function run_v3_migration(PDO $pdo): array
{
    $logs = [];
    $dbName = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `schema_migrations` (
          `version` VARCHAR(32) NOT NULL,
          `description` VARCHAR(255) NOT NULL,
          `applied_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`version`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `login_attempts` (
          `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `ip_address` VARCHAR(45) NOT NULL,
          `email` VARCHAR(190) NOT NULL DEFAULT '',
          `attempted_at` INT UNSIGNED NOT NULL,
          PRIMARY KEY (`id`),
          KEY `idx_login_ip_time` (`ip_address`, `attempted_at`),
          KEY `idx_login_email_time` (`email`, `attempted_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `activity_logs` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `gita_students` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `gita_attendance` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `gita_lessons` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `gita_expenses` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `finance_transactions` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $logs[] = 'Verified v3 tables (security, Gita School, Personal Finance).';

    $colCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = "universes" AND COLUMN_NAME = ?'
    );
    $v3Cols = [
        'parent_universe_id'    => 'ADD COLUMN `parent_universe_id` INT UNSIGNED DEFAULT NULL AFTER `id`',
        'fork_reason'           => 'ADD COLUMN `fork_reason` TEXT DEFAULT NULL AFTER `lifestyle_notes`',
        'fork_date'             => 'ADD COLUMN `fork_date` DATETIME DEFAULT NULL AFTER `fork_reason`',
        'demand_level'          => "ADD COLUMN `demand_level` ENUM('high','medium','low') NOT NULL DEFAULT 'medium' AFTER `monthly_running_cost`",
        'monthly_demand_amount' => 'ADD COLUMN `monthly_demand_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `demand_level`',
        'is_demo'               => 'ADD COLUMN `is_demo` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_idea_spark`',
    ];
    foreach ($v3Cols as $c => $ddl) {
        $colCheck->execute([$dbName, $c]);
        if ((int)$colCheck->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE `universes` {$ddl}");
            $logs[] = "Added column universes.{$c}.";
        }
    }

    $idxCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = "universes" AND INDEX_NAME = "idx_universes_parent"'
    );
    $idxCheck->execute([$dbName]);
    if ((int)$idxCheck->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE `universes` ADD KEY `idx_universes_parent` (`parent_universe_id`)');
    }

    // Tag pure template demo universes (never touching user's real entries!)
    $pdo->exec('UPDATE `universes` SET `is_demo` = 1 WHERE `id` IN (1, 2, 4, 14, 15)');

    // Seed Personal Finance Hub (#25, Private)
    $pdo->prepare(
        'INSERT IGNORE INTO `universes`
         (`id`, `title_bn`, `title_en`, `icon`, `category`, `universe_type`, `visibility`, `start_date`, `end_date`,
          `description`, `plan_b_alternative`, `livelihood_monthly_income`, `monthly_running_cost`,
          `demand_level`, `monthly_demand_amount`, `risks_and_challenges`, `lifestyle_notes`,
          `is_idea_spark`, `is_demo`, `allocated_savings`, `target_budget`, `progress_percent`, `status`)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        25, 'পার্সোনাল ফাইন্যান্স ও বাজেট হাব', 'Personal Finance & Cashflow Hub', '💳', 'Finance', 'active_career', 'private', '2026-12-01', null,
        'স্যালারি (অভিজাত ও শামসুল হক অটো রাইস মিল), প্রাইভেট টিউশনি, সহজ ওয়েব এবং সব প্যারালাল ইউনিভার্সের আয়-ব্যয়, সঞ্চয় ও মাসিক চাহিদার একক প্রাইভেট কন্ট্রোল রুম।',
        'জরুরি ফান্ড (Emergency Fund) তৈরি করে ৬ মাসের খরচ নিরাপদ রাখা।',
        0.00, 0.00, 'high', 0.00,
        'অনিয়মিত আয় ও একাধিক প্রজেক্টে ছড়িয়ে-ছিটিয়ে খরচ হওয়ার ঝুঁকি।',
        'প্রতিটি টাকা কোথা থেকে এলো এবং কোন ইউনিভার্সে কত ব্যয়/চাহিদা আছে তা সাপ্তাহিক ও মাসিকভাবে হিসাব রাখার অভ্যাস।',
        0, 0, 0.00, 0.00, 10, 'active',
    ]);

    // Seed initial multiverse branch relationships (only when parent_universe_id is still NULL)
    $branches = [
        [16, 6,  'কোডিং থেকে সাইবার সিকিউরিটি ও পেনিট্রেশন টেস্টিং শাখা'],
        [13, 6,  'সফটওয়্যার স্কিল থেকে নিজস্ব অ্যাপ স্টুডিও'],
        [24, 6,  'কৌশিক দাদার সাথে সহজ ওয়েব স্টার্টআপ শুরু'],
        [5,  9,  'শিক্ষকতা থেকে শুক্রবার সকালের ফ্রি গীতা স্কুল'],
        [17, 4,  'কৃষি আগ্রহ থেকে মাশরুম চাষের সিজনাল অধ্যায়'],
        [18, 4,  'অফ-সিজনে আলু চাষের পরীক্ষামূলক কৃষি উদ্যোগ'],
        [12, 4,  'স্থানীয় ও বৈশ্বিক কৃষির দীর্ঘমেয়াদী স্বপ্ন'],
        [20, 19, 'কম্পিউটার দোকানের ৬ মাস পর নগদে জবের অধ্যায়'],
        [23, 20, 'কৌশিক দাদার মাধ্যমে অভিজাত ও রাইস মিলে পার্টটাইম আইটি'],
        [22, 10, 'কনটেন্ট ক্রিয়েশন থেকে একাধিক ইউটিউব চ্যানেল হাব'],
    ];
    $brStmt = $pdo->prepare(
        'UPDATE `universes` SET `parent_universe_id` = ?, `fork_reason` = COALESCE(NULLIF(`fork_reason`, ""), ?)
         WHERE `id` = ? AND `parent_universe_id` IS NULL'
    );
    foreach ($branches as [$childId, $parentId, $reason]) {
        $brStmt->execute([$parentId, $reason, $childId]);
    }

    $pdo->prepare(
        'INSERT IGNORE INTO `schema_migrations` (`version`, `description`)
         VALUES ("3.0.0", "Security tables, Gita School portal, Personal Finance Hub (#25), Multiverse branching & demand columns")'
    )->execute();
    $logs[] = 'Completed v3.0.0 schema upgrade and multiverse branch links.';

    foreach (run_v3_1_migration($pdo) as $l) {
        $logs[] = $l;
    }

    return $logs;
}

/**
 * Idempotent v3.1.0 upgrade: Universe Clusters & Collapse/Big Crunch/Void/Abyss states.
 */
function run_v3_1_migration(PDO $pdo): array
{
    $logs = [];
    $dbName = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `universe_clusters` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "ALTER TABLE `universes`
         MODIFY COLUMN `status` ENUM('exploring','active','paused','completed','collapsed','big_crunch','void','abyss') NOT NULL DEFAULT 'exploring'"
    );

    $colCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = "universes" AND COLUMN_NAME = ?'
    );
    foreach ([
        'cluster_id' => 'ADD COLUMN `cluster_id` INT UNSIGNED DEFAULT NULL AFTER `parent_universe_id`',
        'end_reason' => 'ADD COLUMN `end_reason` TEXT DEFAULT NULL AFTER `fork_date`',
        'ended_at'   => 'ADD COLUMN `ended_at` DATETIME DEFAULT NULL AFTER `end_reason`',
    ] as $c => $ddl) {
        $colCheck->execute([$dbName, $c]);
        if ((int)$colCheck->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE `universes` {$ddl}");
            $logs[] = "Added column universes.{$c}.";
        }
    }

    $idxCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = "universes" AND INDEX_NAME = "idx_universes_cluster"'
    );
    $idxCheck->execute([$dbName]);
    if ((int)$idxCheck->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE `universes` ADD KEY `idx_universes_cluster` (`cluster_id`)');
    }

    $seedClusters = [
        [1, 'রানিং ও সক্রিয় ক্লাস্টার',   'Running Core Cluster',    '⚡', 'emerald', 'বর্তমানে চলমান সব মূল কাজ, ক্যারিয়ার ও দায়িত্ব একসাথে।', 1, 0],
        [2, 'স্বপ্ন, লক্ষ্য ও মিশন',       'Dreams & Missions',       '🎯', 'cyan',    'ভবিষ্যৎ স্বপ্ন, টেলিস্কোপ মিশন ও সৃজনশীল প্রজেক্ট।', 2, 0],
        [3, 'সিজনাল ও কৃষি পরীক্ষাগার',    'Seasonal & Agro Lab',     '🌦️', 'amber',   'মৌসুমি চাষাবাদ, মাশরুম, অফ-সিজন আলু ও ফুড ব্যবসা।', 3, 0],
        [4, 'কনটেন্ট ও মিডিয়া নেটওয়ার্ক', 'Media & YouTube Network', '📺', 'rose',    'ইউটিউব চ্যানেল, গেমিং ও সোশ্যাল মিডিয়া হাব।', 4, 0],
        [5, 'অতীতের সম্পন্ন অধ্যায়',      'Completed Chapters',      '🕰️', 'purple',  'শেষ হওয়া সফল কাজ ও অভিজ্ঞতার ইতিহাস।', 5, 0],
        [6, 'কোল্যাপস, ভয়েড ও অ্যাবাইস',  'Collapse, Void & Abyss',  '🕳️', 'slate',   'সিদ্ধান্তে বন্ধ হয়ে যাওয়া, গুটিয়ে নেওয়া বা পরিত্যক্ত ইউনিভার্স।', 6, 1],
    ];
    $insCl = $pdo->prepare(
        'INSERT IGNORE INTO `universe_clusters` (id, name_bn, name_en, icon, color_theme, description, sort_order, is_archive)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($seedClusters as $cl) {
        $insCl->execute($cl);
    }

    $pdo->exec('UPDATE `universes` SET `cluster_id` = 1 WHERE `cluster_id` IS NULL AND `id` IN (5, 6, 9, 16, 23, 24, 25)');
    $pdo->exec('UPDATE `universes` SET `cluster_id` = 2 WHERE `cluster_id` IS NULL AND `id` IN (1, 2, 3, 7, 8, 13, 15, 21)');
    $pdo->exec('UPDATE `universes` SET `cluster_id` = 3 WHERE `cluster_id` IS NULL AND `id` IN (4, 11, 12, 14, 17, 18)');
    $pdo->exec('UPDATE `universes` SET `cluster_id` = 4 WHERE `cluster_id` IS NULL AND `id` IN (10, 22)');
    $pdo->exec('UPDATE `universes` SET `cluster_id` = 5 WHERE `cluster_id` IS NULL AND `id` IN (19, 20)');

    $pdo->prepare('INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES ("schema_version", "3.1.0") ON DUPLICATE KEY UPDATE `setting_value` = "3.1.0"')->execute();
    $pdo->prepare('INSERT IGNORE INTO `schema_migrations` (`version`, `description`) VALUES ("3.1.0", "Universe Clusters & Collapse/Big Crunch/Void/Abyss states")')->execute();
    $logs[] = 'Completed v3.1.0 clusters and Collapse/Void/Abyss migration.';

    return $logs;
}

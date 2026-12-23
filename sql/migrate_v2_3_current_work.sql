-- ============================================================================
-- The Parallel Universes of Atosh — v2.3 Current Work & Sohoj Web Startup
-- Adds Universe #23 (Junior IT Executive — Abhijat & Shamsul Haque Auto Rice Mill)
-- and Universe #24 (Sohoj Web Startup with Kaushik Dada).
-- Non-destructive & idempotent; safe to run after v2.2.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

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
 0, 0.00, 50000.00, 35, 'active')
ON DUPLICATE KEY UPDATE
  `updated_at` = CURRENT_TIMESTAMP;

INSERT INTO `roadmap_steps` (`universe_id`, `step_order`, `title`, `notes`, `target_date`, `status`)
SELECT * FROM (
  SELECT 23 AS uid, 1 AS ord, 'উভয় ইউনিটের পিসি, উইন্ডোজ ও প্রিন্টার মেইনটেন্যান্স চেকলিস্ট তৈরি' AS t, 'অভিজাত ফুড অ্যান্ড বেভারেজ ও শামসুল হক অটো রাইস মিলের সাধারণ সমস্যাগুলোর দ্রুত সমাধান গাইড।' AS n, '2027-01-20' AS d, 'in_progress' AS s
  UNION ALL SELECT 23, 2, 'কোম্পানির কাজের জন্য অভ্যন্তরীণ ওয়েব অ্যাপ মডিউল উন্নয়ন', 'দৈনন্দিন হিসাব ও রিপোর্টিং সহজ করার জন্য কাস্টম ওয়েব টুল।', '2027-03-15', 'in_progress'
  UNION ALL SELECT 24, 1, 'সহজ ওয়েব (Sohoj Web) পোর্টফোলিও সাইট ও সার্ভিস প্যাকেজ চূড়ান্ত করা', 'পূর্বের ওয়েব অ্যাপগুলো শোকেস করে স্থানীয় ও অনলাইন ক্লায়েন্ট ধরা।', '2027-02-01', 'in_progress'
  UNION ALL SELECT 24, 2, 'কৌশিক দাদার সাথে প্রজেক্ট ম্যানেজমেন্ট ও পেমেন্ট শেয়ারিং সিস্টেম ঠিক করা', 'প্রতিটি ক্লায়েন্ট প্রজেক্টের স্কোপ, ডেডলাইন ও স্বচ্ছ হিসাব রাখা।', '2027-02-20', 'todo'
) AS tmp
WHERE NOT EXISTS (
  SELECT 1 FROM `roadmap_steps` r WHERE r.universe_id = tmp.uid AND r.step_order = tmp.ord
);

INSERT INTO `equipment_items` (`universe_id`, `item_name`, `estimated_cost`, `actual_cost`, `status`, `priority`, `notes`)
SELECT * FROM (
  SELECT 23 AS uid, 'আইটি ট্রাবলশুটিং টুলকিট (বুটএবল USB, নেটওয়ার্ক টেস্টার, স্ক্রুড্রাইভার সেট)' AS n, 2500.00 AS e, 0.00 AS a, 'pending' AS s, 'high' AS p, 'উইন্ডোজ, পিসি ও প্রিন্টারের দ্রুত সমাধানের জন্য।' AS nt
  UNION ALL SELECT 24, 'সহজ ওয়েব ডোমেইন, হোস্টিং ও ক্লায়েন্ট ডেমো সার্ভার', 8500.00, 0.00, 'pending', 'high', 'এজেন্সি পোর্টফোলিও ও ক্লায়েন্ট টেস্ট ডিপ্লয়মেন্ট।'
) AS tmp
WHERE NOT EXISTS (
  SELECT 1 FROM `equipment_items` e WHERE e.universe_id = tmp.uid AND e.item_name = tmp.n
);

INSERT INTO `obstacles` (`universe_id`, `obstacle_title`, `severity`, `solution_plan`, `status`)
SELECT * FROM (
  SELECT 23 AS uid, 'দুই অফিস (অভিজাত ও রাইস মিল) + প্রাইভেট টিউশনির সময় সমন্বয়' AS t, 'medium' AS sv, 'ফিক্সড টাইম-ব্লক রাখা: দুপুর-বিকেল অফিস, সন্ধ্যা-রাত প্রাইভেট।' AS sp, 'open' AS st
  UNION ALL SELECT 24, 'পার্টটাইম কাজের পাশাপাশি সহজ ওয়েবের জন্য নিয়মিত ক্লায়েন্ট ও সময় বের করা', 'high', 'সাপ্তাহিক কাজ ভাগ করে নেওয়া ও রিইউজেবল PHP/Web স্টার্টার টেমপ্লেট ব্যবহার।', 'open'
) AS tmp
WHERE NOT EXISTS (
  SELECT 1 FROM `obstacles` o WHERE o.universe_id = tmp.uid AND o.obstacle_title = tmp.t
);

INSERT INTO `universe_posts` (`universe_id`, `title`, `post_type`, `content`, `decision_reason`, `lifestyle_mood`, `event_date`, `event_time`, `tags`, `video_status`, `visibility`, `status`)
SELECT * FROM (
  SELECT 23 AS uid, 'বর্তমান রুটিন: বাইক, দুপুরের অফিস, খাবার ও সন্ধ্যায় প্রাইভেট টিউশনি' AS t, 'journal' AS pt,
    'নীলফামারীতে অভিজাত ফুড অ্যান্ড বেভারেজ ইন্ডাস্ট্রিজ এবং শামসুল হক অটো রাইস মিলে পার্টটাইম জুনিয়র আইটি এক্সিকিউটিভ হিসেবে কাজ করছি (কৌশিক দাদার মাধ্যমে যুক্ত হয়েছি)। দুই জায়গাতেই কম্পিউটার সাপোর্ট, ওয়েব অ্যাপ তৈরি, এবং উইন্ডোজ/পিসি/প্রিন্টারের সমস্যা সমাধান করি। বাইকে যাওয়া-আসা করি, দুপুরের খাওয়া অফিসেই করি, আর সন্ধ্যার দিকে প্রাইভেট পড়িয়ে বাড়ি ফিরি।' AS c,
    'বাস্তব কর্পোরেট/ইন্ডাস্ট্রিয়াল আইটি অভিজ্ঞতা ও নিয়মিত আয়।' AS r,
    'কর্মব্যস্ত ও দায়িত্বশীল' AS m, '2026-12-23' AS ed, '2026-12-23 19:25:00' AS et,
    'nilphamari,abhijat,auto-rice-mill,junior-it,routine' AS tg, 'idea' AS vs, 'public' AS v, 'published' AS st
  UNION ALL SELECT 24, 'সহজ ওয়েব (Sohoj Web): কৌশিক দাদার সাথে ওয়েব অ্যাপ স্টার্টআপ যাত্রা', 'milestone',
    'অভিজাতে ঢোকার মাধ্যম কৌশিক দাদার সাথে মিলে "সহজ ওয়েব" নামে একটি স্টার্টআপের মতো উদ্যোগ দাঁড় করাচ্ছি। অফিসের বাইরে ফাঁকা সময়ে আমরা বিভিন্ন ক্লায়েন্টকে ওয়েব অ্যাপ বানিয়ে সার্ভিস দিচ্ছি এবং ফ্রিল্যান্সিংয়ের মতো টুকটাক আর্নিং করছি।',
    'একসাথে কাজ করে স্বাধীন ও স্কেলেবল সফটওয়্যার/ওয়েব সার্ভিস ব্যবসা গড়ে তোলা।',
    'উদ্যোগী ও আশাবাদী', '2026-12-23', '2026-12-23 19:25:00',
    'sohoj-web,startup,freelancing,kaushik-dada,web-apps', 'idea', 'public', 'published'
) AS tmp
WHERE NOT EXISTS (
  SELECT 1 FROM `universe_posts` p WHERE p.universe_id = tmp.uid AND p.title = tmp.t
);

INSERT INTO `site_settings` (`setting_key`, `setting_value`)
VALUES ('schema_version', '2.3.0')
ON DUPLICATE KEY UPDATE `setting_value` = '2.3.0';

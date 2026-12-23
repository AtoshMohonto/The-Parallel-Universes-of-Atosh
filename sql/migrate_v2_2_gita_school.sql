-- ============================================================================
-- The Parallel Universes of Atosh — v2.2 Gita School (Spirituality Universe #5)
-- Non-destructive update for existing databases. Safe to run after v2.1.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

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

INSERT INTO `roadmap_steps` (`universe_id`, `step_order`, `title`, `notes`, `target_date`, `status`)
SELECT * FROM (
  SELECT 5 AS uid, 3 AS ord, 'ভর্তি ফরম, জন্ম নিবন্ধন ও বাবা-মায়ের এনআইডি ফটোকপি সংগ্রহ' AS t, 'প্রতি শিক্ষার্থী ৳৩০০ ভর্তি ফি ও প্রয়োজনীয় ডকুমেন্টস নিয়ে রেজিস্ট্রেশন সম্পন্ন করা।' AS n, '2027-01-15' AS d, 'in_progress' AS s
  UNION ALL SELECT 5, 4, 'গীতা স্কুলের জন্য সাউন্ড সিস্টেম কেনা', 'স্কুল/কলেজ/সামাজিক অনুষ্ঠানের গীতা পাঠ ও গানের প্র্যাকটিস এবং পূজার জন্য।', '2027-01-25', 'todo'
  UNION ALL SELECT 5, 5, 'সামনের সরস্বতী পূজা আয়োজন', 'শিক্ষার্থীদের অংশগ্রহণ, গীতা পাঠ, সংগীত ও প্রসাদ/খিচুড়ি আয়োজন।', '2027-02-10', 'todo'
) AS tmp
WHERE NOT EXISTS (
  SELECT 1 FROM `roadmap_steps` r WHERE r.universe_id = tmp.uid AND r.step_order = tmp.ord
);

INSERT INTO `equipment_items` (`universe_id`, `item_name`, `estimated_cost`, `actual_cost`, `status`, `priority`, `notes`)
SELECT * FROM (
  SELECT 5 AS uid, 'হোয়াইটবোর্ড (ধীরে ধীরে সংগৃহীত)' AS n, 3500.00 AS e, 3500.00 AS a, 'purchased' AS s, 'high' AS p, 'শুক্রবার সকালের গীতা ও ইংরেজি ক্লাসের জন্য আগে থেকেই কেনা হয়েছে। (সঠিক মূল্য এডিট করুন)' AS nt
  UNION ALL SELECT 5, 'প্রজেক্টর (ধীরে ধীরে সংগৃহীত)', 15000.00, 15000.00, 'purchased', 'high', 'ভিজ্যুয়াল শিক্ষা ও ধর্মগ্রন্থ ক্লাসের জন্য কেনা হয়েছে। (সঠিক মূল্য এডিট করুন)'
  UNION ALL SELECT 5, 'সাউন্ড সিস্টেম (মাইক ও স্পিকার সেট)', 12000.00, 0.00, 'pending', 'high', 'শিক্ষার্থীদের ৳৩০০ ভর্তি ফি ফান্ড থেকে কেনার পরিকল্পনা।'
  UNION ALL SELECT 5, 'সরস্বতী পূজা আয়োজন ফান্ড', 15000.00, 0.00, 'pending', 'high', 'ভর্তি ফি ও সম্মিলিত উদ্যোগে সামনে সরস্বতী পূজা।'
  UNION ALL SELECT 5, 'সাপ্তাহিক খিচুড়ি, চকলেট ও বিস্কুট ফান্ড (মাসিক)', 3000.00, 0.00, 'pending', 'medium', 'প্রতি শুক্রবার সকালের শিক্ষার্থীদের আতিথেয়তা ও আনন্দ।'
) AS tmp
WHERE NOT EXISTS (
  SELECT 1 FROM `equipment_items` e WHERE e.universe_id = tmp.uid AND e.item_name = tmp.n
);

INSERT INTO `obstacles` (`universe_id`, `obstacle_title`, `severity`, `solution_plan`, `status`)
SELECT * FROM (
  SELECT 5 AS uid, 'সাউন্ড সিস্টেম ও সরস্বতী পূজার জন্য একসাথে তহবিল সংগ্রহ' AS t, 'high' AS sv, 'স্বচ্ছ হিসাবসহ ৳৩০০ ভর্তি ফি সংগ্রহ ও ধাপে ধাপে বাজেট পরিকল্পনা।' AS sp, 'open' AS st
  UNION ALL SELECT 5, 'শিক্ষার্থীদের জন্ম নিবন্ধন ও অভিভাবকের এনআইডি ফটোকপি সংরক্ষণ', 'medium', 'প্রতিটি শিক্ষার্থীর জন্য আলাদা ফোল্ডার/ফাইল করে নিরাপদে রাখা।', 'open'
) AS tmp
WHERE NOT EXISTS (
  SELECT 1 FROM `obstacles` o WHERE o.universe_id = tmp.uid AND o.obstacle_title = tmp.t
);

INSERT INTO `universe_posts` (`universe_id`, `title`, `post_type`, `content`, `decision_reason`, `lifestyle_mood`, `event_date`, `event_time`, `tags`, `video_status`, `visibility`, `status`)
SELECT * FROM (
  SELECT 5 AS uid, 'শুক্রবার সকালের গীতা স্কুল — ৪ বছরের আজীবন ব্রত' AS t, 'history' AS pt,
    'গত ৪ বছর ধরে প্রতি শুক্রবার সকালে এলাকার শিক্ষার্থীদের আমার বাড়িতে ফ্রিতে পড়াচ্ছি। গীতা পাঠ, গান ও ধর্মগ্রন্থ শেখাই—বিশেষ করে স্কুল, কলেজ ও সামাজিক অনুষ্ঠানে যেভাবে শুদ্ধভাবে গীতা পাঠ করতে হবে। ক্লাস শেষে সবাইকে খিচুড়ি, চকলেট ও বিস্কুট খাওয়াই। নিজেও প্রতিদিন ধর্মগ্রন্থ শেখার চেষ্টা করি। যতদিন জীবন আছে, প্রতি শুক্রবার এই কাজ চালিয়ে যাব।' AS c,
    'এলাকার নতুন প্রজন্মের মাঝে নৈতিকতা, সংস্কৃতি ও ধর্মগ্রন্থের আলো ছড়িয়ে দেওয়া।' AS r,
    'ভক্তি, আনন্দ ও সেবাভাব' AS m, '2022-01-01' AS ed, '2022-01-01 07:00:00' AS et,
    'gita-school,spirituality,friday-morning,free-education' AS tg, 'idea' AS vs, 'public' AS v, 'published' AS st
  UNION ALL SELECT 5, 'বই ও কোর্স: Learn English with Gita & Ashtavakra Gita (২০২৪ ব্যাচ — ২০ জন)', 'milestone',
    'ধর্মীয় ও শিক্ষাভিত্তিক আমার বিশেষ প্রজেক্ট ছিল "Learn English with Gita" এবং নিজের লেখা বই "Learn English with Ashtavakra Gita"। ২০২৪ সালে সেই কোর্সে ২০ জন শিক্ষার্থী ভর্তি হয়েছিল। ধীরে ধীরে হোয়াইটবোর্ড ও প্রজেক্টর কিনেছি ক্লাসের মান বাড়ানোর জন্য।',
    'ধর্মগ্রন্থের দর্শন ও ইংরেজি শেখাকে একসাথে সহজ ও আনন্দময় করা।',
    'গর্বিত ও অনুপ্রাণিত', '2024-06-01', '2024-06-01 09:00:00',
    'book,ashtavakra-gita,learn-english,2024-batch', 'scripting', 'public', 'published'
  UNION ALL SELECT 5, 'সিদ্ধান্ত: ৳৩০০ ভর্তি ফি ও ডকুমেন্টস নিয়ে সাউন্ড সিস্টেম ও সরস্বতী পূজা', 'decision',
    'এবার শিক্ষার্থীদের কাছ থেকে ৳৩০০ করে ভর্তি ফি এবং প্রয়োজনীয় ডকুমেন্টস (জন্ম নিবন্ধন, বাবা-মায়ের ভোটার আইডি কার্ডের ফটোকপি) নেওয়ার সিদ্ধান্ত নিয়েছি। এই ফান্ড দিয়ে গীতা স্কুলের জন্য একটি সাউন্ড সিস্টেম কিনব এবং সামনে সরস্বতী পূজা আয়োজন করব।',
    'নিয়মশৃঙ্খলা, নিরাপদ শিক্ষার্থী রেকর্ড ও সম্মিলিতভাবে সাউন্ড সিস্টেম ও পূজার খরচ সামলানো।',
    'সংকল্পবদ্ধ ও আশাবাদী', '2026-12-23', '2026-12-23 19:19:00',
    'admission,sound-system,saraswati-puja,decision', 'idea', 'public', 'published'
) AS tmp
WHERE NOT EXISTS (
  SELECT 1 FROM `universe_posts` p WHERE p.universe_id = tmp.uid AND p.title = tmp.t
);

INSERT INTO `site_settings` (`setting_key`, `setting_value`)
VALUES ('schema_version', '2.2.0')
ON DUPLICATE KEY UPDATE `setting_value` = '2.2.0';

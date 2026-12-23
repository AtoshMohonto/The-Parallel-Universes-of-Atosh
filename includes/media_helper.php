<?php
/**
 * Secure Media Upload Handler, Hybrid Embed Parser (YouTube / Google Drive),
 * Post Type / Decision Metadata, and YouTube Video Production Status Helpers.
 */

declare(strict_types=1);

define('MAX_IMAGE_UPLOAD_BYTES', 8 * 1024 * 1024);   // 8 MB
define('MAX_VIDEO_UPLOAD_BYTES', 50 * 1024 * 1024);  // 50 MB

/**
 * Allowed image & video extensions paired with strict MIME types.
 */
function allowed_media_formats(): array
{
    return [
        'images' => [
            'jpg'  => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png'  => ['image/png'],
            'webp' => ['image/webp'],
            'gif'  => ['image/gif'],
        ],
        'videos' => [
            'mp4'  => ['video/mp4', 'application/mp4'],
            'webm' => ['video/webm'],
            'mov'  => ['video/quicktime'],
        ],
    ];
}

/**
 * Handle a single uploaded image or short video securely.
 * Returns ['ok' => true, 'media_type' => ..., 'file_path' => ...] or ['ok' => false, 'error' => ...].
 */
function handle_secure_media_upload(array $file): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Invalid file upload payload.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msg = match ($file['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'ফাইলটি সার্ভারের সর্বোচ্চ আপলোড সাইজের চেয়ে বড়।',
            UPLOAD_ERR_NO_FILE                        => 'কোনো ফাইল নির্বাচন করা হয়নি।',
            default                                   => 'ফাইল আপলোডে ত্রুটি হয়েছে (code ' . (int)$file['error'] . ')।',
        };
        return ['ok' => false, 'error' => $msg];
    }

    $tmpPath = (string)($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'error' => 'Security check failed: invalid uploaded file.'];
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0) {
        return ['ok' => false, 'error' => 'Uploaded file is empty.'];
    }

    $origName = (string)($file['name'] ?? '');
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $formats = allowed_media_formats();

    $kind = null;
    $allowedMimes = [];
    if (isset($formats['images'][$ext])) {
        $kind = 'image';
        $allowedMimes = $formats['images'][$ext];
        if ($size > MAX_IMAGE_UPLOAD_BYTES) {
            return ['ok' => false, 'error' => 'ছবির সাইজ সর্বোচ্চ 8 MB হতে পারবে।'];
        }
    } elseif (isset($formats['videos'][$ext])) {
        $kind = 'video';
        $allowedMimes = $formats['videos'][$ext];
        if ($size > MAX_VIDEO_UPLOAD_BYTES) {
            return ['ok' => false, 'error' => 'ভিডিও ফাইলের সাইজ সর্বোচ্চ 50 MB হতে পারবে। বড় ভিডিওর জন্য YouTube/Drive লিংক ব্যবহার করুন।'];
        }
    } else {
        return ['ok' => false, 'error' => 'অনুমোদিত নয় এমন ফাইল ফরম্যাট। শুধু JPG, PNG, WebP, GIF, MP4, WebM, MOV সাপোর্টেড।'];
    }

    // Verify true MIME type from file bytes (not client header!)
    $detectedMime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string)$finfo->file($tmpPath));
    } elseif (function_exists('mime_content_type')) {
        $detectedMime = strtolower((string)mime_content_type($tmpPath));
    }
    if ($detectedMime === '' || !in_array($detectedMime, $allowedMimes, true)) {
        return ['ok' => false, 'error' => 'ফাইলের আসল কনটেন্ট (MIME: ' . $detectedMime . ') নিরাপদ নয় বা ফরম্যাটের সাথে মেলে না।'];
    }

    // Extra sanity check for images
    if ($kind === 'image' && @getimagesize($tmpPath) === false) {
        return ['ok' => false, 'error' => 'ছবি ফাইলটি সঠিক বা পঠনযোগ্য নয়।'];
    }

    $subDir = $kind === 'image' ? 'uploads/images' : 'uploads/videos';
    $absDir = APP_ROOT . '/' . $subDir;
    if (!is_dir($absDir) && !@mkdir($absDir, 0755, true) && !is_dir($absDir)) {
        return ['ok' => false, 'error' => 'আপলোড ফোল্ডার তৈরি করা যায়নি। পারমিশন চেক করুন।'];
    }

    $safeName = date('Ymd_His') . '_' . bin2hex(random_bytes(12)) . '.' . $ext;
    $destAbs = $absDir . '/' . $safeName;
    if (!move_uploaded_file($tmpPath, $destAbs)) {
        return ['ok' => false, 'error' => 'সার্ভারে ফাইল সংরক্ষণ করা যায়নি।'];
    }
    @chmod($destAbs, 0644);

    return [
        'ok'         => true,
        'media_type' => $kind === 'image' ? 'upload_image' : 'upload_video',
        'file_path'  => $subDir . '/' . $safeName,
    ];
}

/**
 * Safely delete an uploaded file strictly inside APP_ROOT/uploads/.
 */
function delete_local_upload(?string $relativePath): void
{
    if (empty($relativePath)) {
        return;
    }
    $uploadsRoot = realpath(APP_ROOT . '/uploads');
    if ($uploadsRoot === false) {
        return;
    }
    $target = realpath(APP_ROOT . '/' . ltrim($relativePath, '/'));
    if ($target === false) {
        return;
    }
    if (str_starts_with($target, $uploadsRoot . DIRECTORY_SEPARATOR) && is_file($target)) {
        @unlink($target);
    }
}

/**
 * Parse a YouTube, Google Drive, or external media link into a safe embed URL + optional thumbnail.
 */
function parse_media_embed(string $rawUrl, string $requestedType = 'youtube'): array
{
    $safe = safe_url($rawUrl);
    if ($safe === null) {
        return ['ok' => false, 'error' => 'অনুগ্রহ করে একটি সঠিক http:// বা https:// লিংক দিন।'];
    }

    $host = strtolower((string)parse_url($safe, PHP_URL_HOST));
    $path = (string)(parse_url($safe, PHP_URL_PATH) ?? '');
    parse_str((string)(parse_url($safe, PHP_URL_QUERY) ?? ''), $query);

    // YouTube detection (watch, youtu.be, shorts, embed, playlist)
    if (str_contains($host, 'youtube.com') || str_contains($host, 'youtu.be')) {
        $videoId = '';
        if (str_contains($host, 'youtu.be')) {
            $videoId = trim($path, '/');
            $videoId = explode('/', $videoId)[0];
        } elseif (!empty($query['v'])) {
            $videoId = (string)$query['v'];
        } elseif (preg_match('#^/(shorts|embed|live)/([A-Za-z0-9_-]{6,})#', $path, $m)) {
            $videoId = $m[2];
        }

        if ($videoId !== '' && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $videoId)) {
            return [
                'ok'            => true,
                'media_type'    => 'youtube',
                'embed_url'     => 'https://www.youtube-nocookie.com/embed/' . $videoId . '?rel=0',
                'thumbnail_url' => 'https://img.youtube.com/vi/' . $videoId . '/hqdefault.jpg',
            ];
        }

        if (!empty($query['list']) && preg_match('/^[A-Za-z0-9_-]{6,64}$/', (string)$query['list'])) {
            return [
                'ok'            => true,
                'media_type'    => 'youtube',
                'embed_url'     => 'https://www.youtube-nocookie.com/embed/videoseries?list=' . $query['list'],
                'thumbnail_url' => null,
            ];
        }

        return [
            'ok'            => true,
            'media_type'    => 'external',
            'embed_url'     => $safe,
            'thumbnail_url' => null,
        ];
    }

    // Google Drive file preview detection
    if (str_contains($host, 'drive.google.com')) {
        if (preg_match('#/file/d/([A-Za-z0-9_-]+)#', $path, $m)) {
            return [
                'ok'            => true,
                'media_type'    => 'drive',
                'embed_url'     => 'https://drive.google.com/file/d/' . $m[1] . '/preview',
                'thumbnail_url' => null,
            ];
        }
        if (!empty($query['id']) && preg_match('/^[A-Za-z0-9_-]+$/', (string)$query['id'])) {
            return [
                'ok'            => true,
                'media_type'    => 'drive',
                'embed_url'     => 'https://drive.google.com/file/d/' . $query['id'] . '/preview',
                'thumbnail_url' => null,
            ];
        }
    }

    return [
        'ok'            => true,
        'media_type'    => $requestedType === 'drive' ? 'drive' : 'external',
        'embed_url'     => $safe,
        'thumbnail_url' => null,
    ];
}

function get_post_types_list(): array
{
    return [
        'blog'      => ['icon' => '📝', 'class' => 'badge-indigo',  'bn' => 'ব্লগ পোস্ট',        'en' => 'Blog Post'],
        'history'   => ['icon' => '🕰️', 'class' => 'badge-purple',  'bn' => 'হিস্ট্রি / অধ্যায়', 'en' => 'History Chapter'],
        'journal'   => ['icon' => '📔', 'class' => 'badge-cyan',    'bn' => 'দৈনিক / রুটিন নোট', 'en' => 'Journal Note'],
        'milestone' => ['icon' => '🏆', 'class' => 'badge-emerald', 'bn' => 'মাইলস্টোন',        'en' => 'Milestone'],
        'decision'  => ['icon' => '⚡', 'class' => 'badge-amber',   'bn' => 'সিদ্ধান্ত ও মুহূর্ত', 'en' => 'Decision / Moment'],
    ];
}

function render_post_type_badge(string $type): string
{
    $list = get_post_types_list();
    $m = $list[$type] ?? $list['blog'];
    return sprintf(
        '<span class="glass-badge %s" data-bn="%s" data-en="%s">%s</span>',
        e($m['class']),
        e($m['icon'] . ' ' . $m['bn']),
        e($m['icon'] . ' ' . $m['en']),
        e($m['icon'] . ' ' . (current_lang() === 'en' ? $m['en'] : $m['bn']))
    );
}

function get_video_statuses_list(): array
{
    return [
        'none'      => ['class' => 'badge-slate',   'bn' => 'ভিডিও নেই',       'en' => 'No Video'],
        'idea'      => ['class' => 'badge-cyan',    'bn' => '💡 আইডিয়া',       'en' => '💡 Idea'],
        'scripting' => ['class' => 'badge-indigo',  'bn' => '✍️ স্ক্রিপ্টিং',   'en' => '✍️ Scripting'],
        'filming'   => ['class' => 'badge-amber',   'bn' => '🎬 শুটিং চলছে',   'en' => '🎬 Filming'],
        'editing'   => ['class' => 'badge-purple',  'bn' => '✂️ এডিটিং',       'en' => '✂️ Editing'],
        'published' => ['class' => 'badge-emerald', 'bn' => '📺 পাবলিশড',      'en' => '📺 Published'],
    ];
}

function video_status_meta(string $status): array
{
    $list = get_video_statuses_list();
    return $list[$status] ?? $list['none'];
}

function render_video_status_badge(string $status): string
{
    $m = video_status_meta($status);
    return sprintf(
        '<span class="glass-badge %s" data-bn="%s" data-en="%s">%s</span>',
        e($m['class']),
        e($m['bn']),
        e($m['en']),
        e(current_lang() === 'en' ? $m['en'] : $m['bn'])
    );
}

function get_media_type_meta(string $type): array
{
    return match ($type) {
        'upload_image' => ['icon' => '🖼️', 'class' => 'badge-emerald', 'bn' => 'ছবি',          'en' => 'Photo'],
        'upload_video' => ['icon' => '🎞️', 'class' => 'badge-indigo',  'bn' => 'ভিডিও ফাইল',   'en' => 'Video File'],
        'youtube'      => ['icon' => '▶️', 'class' => 'badge-rose',    'bn' => 'YouTube',      'en' => 'YouTube'],
        'drive'        => ['icon' => '☁️', 'class' => 'badge-cyan',    'bn' => 'Google Drive', 'en' => 'Google Drive'],
        default        => ['icon' => '🔗', 'class' => 'badge-slate',   'bn' => 'লিংক',         'en' => 'External'],
    };
}

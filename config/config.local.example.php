<?php
/**
 * Local / Production Secret Override Template
 * Copy this file to `config/config.local.php` on Hostinger or local PC
 * and fill in your real credentials. `config.local.php` is gitignored!
 */

declare(strict_types=1);

return [
    'APP_ENV'            => 'production', // 'local' or 'production'
    'APP_DEBUG'          => false,
    'DB_HOST'            => 'localhost',
    'DB_PORT'            => '3306',
    'DB_NAME'            => 'u123456789_parallel_univ',
    'DB_USER'            => 'u123456789_atosh_user',
    'DB_PASS'            => 'REPLACE_WITH_STRONG_PASSWORD',
    'DEFAULT_ADMIN_EMAIL'=> 'admin@atosh.universe',
    'DEFAULT_ADMIN_PASS' => 'REPLACE_WITH_STRONG_ADMIN_PASSWORD',
    'SITE_CANONICAL_URL' => 'https://yourdomain.com', // No trailing slash
];

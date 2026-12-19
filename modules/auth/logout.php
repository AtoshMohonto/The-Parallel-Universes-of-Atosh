<?php
/**
 * Logout Handler
 */
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}
session_destroy();
session_start();
set_flash('info', 'সফলভাবে লগআউট হয়েছে। / You have been signed out.');
redirect(route_url('dashboard'));

<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    $segura = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    if (!$segura && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') $segura = true;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => $segura,
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_start();
}

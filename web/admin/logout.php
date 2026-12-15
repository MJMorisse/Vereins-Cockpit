<?php
declare(strict_types=1);

require_once __DIR__ . '/anmeldung_lib.php';

vc_admin_sitzung_starten();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $p['path'],
        'domain' => $p['domain'],
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
session_destroy();
vc_admin_weiterleiten('login.php');

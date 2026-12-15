<?php
declare(strict_types=1);

require_once __DIR__ . '/anmeldung_lib.php';

vc_admin_sitzung_starten();
$methode = (string) ($_SERVER['REQUEST_METHOD'] ?? '');

// GET und andere Methoden: 405, Sitzung bleibt bestehen.
if ($methode !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$erwartet = isset($_SESSION['csrf_token']) && is_string($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : null;
if (!vc_admin_logout_erlaubt($methode, vc_admin_post_text('csrf_token', 200), $erwartet)) {
    // Ungueltiger Token: keine Abmeldung.
    http_response_code(403);
    exit;
}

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

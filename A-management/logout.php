<?php

declare(strict_types=1);

require_once __DIR__.'/includes/functions.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Use the sign-out button to end your session.');
}

logoutManagement();

$cookieParameters = session_get_cookie_params();
foreach (['motobook_sso_session', motobookLaravelSessionCookieName()] as $sessionName) {
    setcookie($sessionName, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => $cookieParameters['secure'],
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

header('Location: '.ADMIN_URL.'/login.php?from=signedout', true, 303);
exit;

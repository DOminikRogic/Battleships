<?php

declare(strict_types=1);

require __DIR__ . '/auth.php';

// Logging out changes the session and requires an explicit form submission.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

startAuthSession();

if (!isset($_SESSION['user'])) {
    redirectTo('index.html');
}

// Check that the logout request comes from a form issued for this session.
if (!validCsrfToken()) {
    http_response_code(403);
    exit('Your session has changed. Go back and reopen the profile menu to log out.');
}

// Invalidate the stored session and expire its cookie with the original scope.
$cookie = session_get_cookie_params();
unset($cookie['lifetime']);
$_SESSION = [];
session_destroy();
setcookie(session_name(), '', ['expires' => time() - 3600] + $cookie);

redirectTo('index.html');

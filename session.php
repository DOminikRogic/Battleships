<?php

declare(strict_types=1);

require __DIR__ . '/auth.php';

// The shared header reads this endpoint when a player opens the profile menu.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

startAuthSession();

header('Content-Type: application/json; charset=utf-8');

// Signed-in players receive the token required by the logout form.
echo json_encode([
    'loggedIn' => isset($_SESSION['user']),
    'csrfToken' => isset($_SESSION['user']) ? csrfToken() : null,
]);

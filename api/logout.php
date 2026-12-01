<?php
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/respond.php';
require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Auth.php';

/**
 * 200	Logout successful
 * 401	Unauthenticated
 * 405	Invalid request method
 * 500	Unexpected server error
 */

// Start/resume the session so the auth cookie is available.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Logout requires an authenticated session.
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(
        [
            'success' => false,
            'error' => 'Authentication required.'
        ],
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

// only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');

    respond(405, [
        'success' => false,
        'error' => 'Only POST requests are allowed.'
    ]);
}

try {

    $database = new Database();
    $auth = new Auth($database->getConnection());

    $auth->logout();

    respond(200, [
        'success' => true,
        'message' => 'Logout successful.'
    ]);

} catch (Throwable $exception) {

    error_log('Logout failed: ' . $exception->getMessage());

    respond(500, [
        'success' => false,
        'error' => 'Logout failed.'
    ]);
}
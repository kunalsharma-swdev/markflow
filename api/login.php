<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/respond.php';
require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Auth.php';

/**
 * 200	Login successful
 * 400	Invalid JSON request
 * 401	Invalid credentials
 * 422	Invalid user input
 * 500	Unexpected server error
 */

// only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');

    respond(405, [
        'success' => false,
        'error' => 'Only POST requests are allowed.'
    ]);
}

$body = file_get_contents('php://input');
$data = json_decode($body, true);

## see if the json is valid
if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
    respond(400, [
        'success' => false,
        'error' => 'Invalid JSON request.'
    ]);
}

$requiredFields = ['email', 'password'];

foreach ($requiredFields as $field) {

    if (!isset($data[$field]) || !is_string($data[$field])) {

        respond(422, [
            'success' => false,
            'error' => "Invalid or missing field: $field"
        ]);
    }
}

// get the values from the request
$email = trim($data['email']);
$password = $data['password'];

## Validate the input
if ($email === '' || $password === '') {
    respond(422, [
        'success' => false,
        'error' => 'All fields are required.'
    ]);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(422, [
        'success' => false,
        'error' => 'Invalid email format.'
    ]);
}

try {

    $database = new Database();
    $auth = new Auth($database->getConnection());

    if (!$auth->login($email, $password)) {
        respond(401, [
            'success' => false,
            'error' => 'Invalid email or password.'
        ]);
    }

    respond(200, [
        'success' => true,
        'message' => 'Login successful.'
    ]);

} catch (Throwable $exception) {

    error_log('Login failed: ' . $exception->getMessage());

    respond(500, [
        'success' => false,
        'error' => 'Login failed.'
    ]);
}
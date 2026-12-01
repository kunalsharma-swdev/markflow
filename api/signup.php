<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/respond.php';
require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Auth.php';

// only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');

    respond(405, [
        'success' => false,
        'error' => 'Only POST requests are allowed.'
    ]);
}

/**
 * 201	Account successfully created
 * 400	Invalid request
 * 409	Username or email already exists
 * 422	Invalid user input
 * 500	Unexpected server error
 */

$body = file_get_contents('php://input');
$data = json_decode($body, true);

## see if the json is valid 
if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
    respond(400, [
        'success' => false,
        'error' => 'Invalid JSON request.'
    ]);
}

$requiredFields = ['username', 'email', 'password'];

foreach ($requiredFields as $field) {

    if (!isset($data[$field]) || !is_string($data[$field])) {

        respond(422, [
            'success' => false,
            'error' => "Invalid or missing field: $field"
        ]);
    }
}

// get the values from the request
$username = trim($data['username']);
$email = trim($data['email']);
$password = $data['password'];

## Validate the input
if ($username === '' || $email === '' || $password === '') {
    respond(422, [
        'success' => false,
        'error' => 'All fields are required.'
    ]);
}

if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
    respond(422, [
        'success' => false,
        'error' => 'Username must be 3–50 characters and contain only letters, numbers or underscores.'
    ]);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(422, [
        'success' => false,
        'error' => 'Invalid email format.'
    ]);
}

if (strlen($password) < 8) {
    respond(422, [
        'success' => false,
        'error' => 'Password must contain at least 8 characters.'
    ]);
}

try {

    $database = new Database();
    $auth = new Auth($database->getConnection());

    // Check if the username or email already exists
    $auth->register(
        $username,
        $email,
        $password
    );

    respond(201, [
        'success' => true,
        'message' => 'Account created successfully.'
    ]);

} catch (PDOException $exception) {

    // 23000 = integrity constraint violation (duplicate username/email)
    if ($exception->getCode() === '23000') {
        respond(409, [
            'success' => false,
            'error' => 'Username or email already exists.'
        ]);
    }

    error_log('Signup failed: ' . $exception->getMessage());

    respond(500, [
        'success' => false,
        'error' => 'Account creation failed.'
    ]);
}


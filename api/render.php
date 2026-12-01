<?php

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Start/resume the session so the auth cookie is available.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// The render API must not be accessible to unauthenticated clients.
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(
        [
            'success' => false,
            'error' => 'Authentication required. Please log in before rendering.'
        ],
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

// return a JSON response
function respond(int $status, array $data): void
{
    http_response_code($status);

    echo json_encode(
        $data,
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

// Maximum Markdown input size: 1 MB
$maxSize = 1024 * 1024;

$contentType = $_SERVER['CONTENT_TYPE'] ?? ''; // ge teh content type header
$mediaType = strtolower(trim(explode(';', $contentType)[0]));

// Input: JSON containing Markdown text
if ($mediaType === 'application/json') {

    // extract the body and the req
    $body = file_get_contents('php://input');
    $request = json_decode($body, true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($request)) {
        respond(400, [
            'success' => false,
            'error' => 'Invalid JSON request.'
        ]);
    }

    if (
        !array_key_exists('markdown', $request) ||
        !is_string($request['markdown'])
    ) {
        respond(400, [
            'success' => false,
            'error' => 'A Markdown string is required.'
        ]);
    }

    $markdown = $request['markdown'];
}

// Input: Uploaded Markdown file
elseif ($mediaType === 'multipart/form-data') {

    if (!isset($_FILES['file'])) {
        respond(400, [
            'success' => false,
            'error' => 'No file was uploaded.'
        ]);
    }

    $file = $_FILES['file'];

    // Handle PHP upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {

        $status = in_array(
            $file['error'],
            [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE],
            true
        ) ? 413 : 400;

        respond($status, [
            'success' => false,
            'error' => 'File upload failed. Error code: ' . $file['error']
        ]);
    }

    // Validate file extension
    $extension = strtolower(
        pathinfo($file['name'], PATHINFO_EXTENSION)
    );

    if ($extension !== 'md') {
        respond(415, [
            'success' => false,
            'error' => 'Only .md files are supported.'
        ]);
    }

    // Validate that PHP received an actual uploaded file
    if (!is_uploaded_file($file['tmp_name'])) {
        respond(400, [
            'success' => false,
            'error' => 'Invalid uploaded file.'
        ]);
    }

    // Check file size
    if ($file['size'] > $maxSize) {
        respond(413, [
            'success' => false,
            'error' => 'File exceeds the 1 MB limit.'
        ]);
    }

    // Read Markdown content
    $markdown = file_get_contents($file['tmp_name']);

    if ($markdown === false) {
        respond(500, [
            'success' => false,
            'error' => 'Could not read the uploaded file.'
        ]);
    }
}

// Unsupported content type
else {
    respond(415, [
        'success' => false,
        'error' => 'Supported content types: application/json and multipart/form-data.'
    ]);
}

// Common size validation for both input methods
if (strlen($markdown) > $maxSize) {
    respond(413, [
        'success' => false,
        'error' => 'Markdown input exceeds the 1 MB limit.'
    ]);
}

// Load the rendering engine
require_once __DIR__ . '/../app/Renderer.php';

try {

    // Initialize the renderer
    $renderer = new Renderer();

    // Generate HTML
    $html = $renderer->render($markdown);

    // Return successful response
    respond(200, [
        'success' => true,
        'html' => $html
    ]);

} catch (Throwable $exception) {

    // Log the actual error for debugging
    error_log('Markdown rendering failed: ' . $exception->getMessage());

    respond(500, [
        'success' => false,
        'error' => 'Markdown rendering failed.'
    ]);
}

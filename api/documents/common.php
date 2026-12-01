<?php

/**
 * Shared helpers for the document API endpoints.
 *
 * Centralises the boilerplate that every endpoint in this directory needs:
 * JSON headers, session authentication, request-method guards, JSON body
 * parsing, input-field validation and constructing the Document service.
 */

require_once __DIR__ . '/../respond.php';
require_once __DIR__ . '/../../app/Database.php';
require_once __DIR__ . '/../../app/document.php';

/**
 * Send the common JSON response headers.
 */
function send_json_headers(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
}

/**
 * Require an authenticated session and return the authenticated user ID.
 *
 * Responds with 401 and exits when no user is logged in.
 */
function require_authentication(): int
{
    // Start/resume the session so the auth cookie is available.
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (!isset($_SESSION['user_id'])) {
        respond(401, [
            'success' => false,
            'error' => 'Authentication required.'
        ]);
    }

    return (int) $_SESSION['user_id'];
}

/**
 * Guard the request method.
 *
 * Responds with 405 (and an Allow header) and exits on a mismatch.
 */
function require_method(string $method): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        header('Allow: ' . $method);

        respond(405, [
            'success' => false,
            'error' => 'Only ' . $method . ' requests are allowed.'
        ]);
    }
}

/**
 * Read and decode the JSON request body.
 *
 * Responds with 400 and exits when the body is not valid JSON.
 */
function read_json_body(): array
{
    $body = file_get_contents('php://input');
    $data = json_decode($body, true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        respond(400, [
            'success' => false,
            'error' => 'Invalid JSON request.'
        ]);
    }

    return $data;
}

/**
 * Ensure every required field is present in the request data.
 *
 * Responds with 422 and exits when a field is missing.
 */
function require_fields(array $data, array $fields): void
{
    foreach ($fields as $field) {
        if (!isset($data[$field])) {
            respond(422, [
                'success' => false,
                'error' => "Invalid or missing field: $field"
            ]);
        }
    }
}

/**
 * Build a Document service backed by a fresh database connection.
 */
function document_service(): Document
{
    $database = new Database();

    return new Document($database->getConnection());
}
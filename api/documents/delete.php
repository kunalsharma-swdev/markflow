<?php

require_once __DIR__ . '/common.php';

/**
 * 200	Document deleted
 * 400	Invalid JSON request
 * 401	Unauthenticated
 * 404	Document not found
 * 405	Invalid request method
 * 422	Invalid document input
 * 500	Unexpected server error
 */

send_json_headers();

$userId = require_authentication();
require_method('POST');

$data = read_json_body();
require_fields($data, ['id']);

$documentId = filter_var($data['id'], FILTER_VALIDATE_INT);

if ($documentId === false || $documentId === null) {
    respond(422, [
        'success' => false,
        'error' => 'Invalid or missing field: id'
    ]);
}

try {

    $document = document_service();

    $deleted = $document->delete($documentId, $userId);

    if (!$deleted) {
        respond(404, [
            'success' => false,
            'error' => 'Document not found.'
        ]);
    }

    respond(200, [
        'success' => true,
        'message' => 'Document deleted successfully.'
    ]);

} catch (Throwable $exception) {

    error_log('Document deletion failed: ' . $exception->getMessage());

    respond(500, [
        'success' => false,
        'error' => 'Document deletion failed.'
    ]);
}
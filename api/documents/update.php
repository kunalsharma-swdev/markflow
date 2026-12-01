<?php

require_once __DIR__ . '/common.php';

/**
 * 200	Document updated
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
require_fields($data, ['id', 'title', 'markdown_content']);

// get the values from the request
$documentId = filter_var($data['id'], FILTER_VALIDATE_INT);
$title = $data['title'];
$markdownContent = $data['markdown_content'];

## Validate the input
if ($documentId === false || $documentId === null) {
    respond(422, [
        'success' => false,
        'error' => 'Invalid or missing field: id'
    ]);
}

if (!is_string($title) || !is_string($markdownContent)) {
    respond(422, [
        'success' => false,
        'error' => 'Title and markdown_content must be strings.'
    ]);
}

if (trim($title) === '') {
    respond(422, [
        'success' => false,
        'error' => 'A document title is required.'
    ]);
}

try {

    $document = document_service();

    $updated = $document->update(
        $documentId,
        $userId,
        trim($title),
        $markdownContent
    );

    if (!$updated) {
        respond(404, [
            'success' => false,
            'error' => 'Document not found.'
        ]);
    }

    respond(200, [
        'success' => true,
        'message' => 'Document updated successfully.'
    ]);

} catch (Throwable $exception) {

    error_log('Document update failed: ' . $exception->getMessage());

    respond(500, [
        'success' => false,
        'error' => 'Document update failed.'
    ]);
}
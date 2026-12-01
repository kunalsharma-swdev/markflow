<?php

require_once __DIR__ . '/common.php';

/**
 * 201	Document saved
 * 400	Invalid JSON request
 * 401	Unauthenticated
 * 405	Invalid request method
 * 422	Invalid document input
 * 500	Unexpected server error
 */

send_json_headers();

$userId = require_authentication();
require_method('POST');

$data = read_json_body();
require_fields($data, ['title', 'markdown_content']);

// get the values from the request
$title = trim($data['title']);
$markdownContent = $data['markdown_content'];
$originalFilename = $data['original_filename'] ?? null;

## Validate the input
if (!is_string($title) || $title === '') {
    respond(422, [
        'success' => false,
        'error' => 'A document title is required.'
    ]);
}

if (!is_string($markdownContent)) {
    respond(422, [
        'success' => false,
        'error' => 'Invalid or missing field: markdown_content'
    ]);
}

if ($originalFilename !== null && !is_string($originalFilename)) {
    respond(422, [
        'success' => false,
        'error' => 'Invalid or missing field: original_filename'
    ]);
}

try {

    $document = document_service();

    $documentId = $document->save(
        $userId,
        $title,
        $markdownContent,
        $originalFilename
    );

    respond(201, [
        'success' => true,
        'message' => 'Document saved successfully.',
        'document' => [
            'id' => $documentId,
            'title' => $title,
            'original_filename' => $originalFilename
        ]
    ]);

} catch (Throwable $exception) {

    error_log('Document save failed: ' . $exception->getMessage());

    respond(500, [
        'success' => false,
        'error' => 'Document save failed.'
    ]);
}
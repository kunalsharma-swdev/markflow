<?php

require_once __DIR__ . '/common.php';

/**
 * 200	Document retrieved
 * 400	Missing document ID
 * 401	Unauthenticated
 * 404	Document not found
 * 405	Invalid request method
 * 500	Unexpected server error
 */

send_json_headers();

$userId = require_authentication();
require_method('GET');

// the document ID is supplied via the query string
$documentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($documentId === false || $documentId === null) {
    respond(400, [
        'success' => false,
        'error' => 'A valid document ID is required.'
    ]);
}

try {

    $document = document_service();

    $retrieved = $document->retrieveDocument($documentId, $userId);

    if ($retrieved === null) {
        respond(404, [
            'success' => false,
            'error' => 'Document not found.'
        ]);
    }

    respond(200, [
        'success' => true,
        'document' => $retrieved
    ]);

} catch (Throwable $exception) {

    error_log('Document retrieval failed: ' . $exception->getMessage());

    respond(500, [
        'success' => false,
        'error' => 'Document retrieval failed.'
    ]);
}
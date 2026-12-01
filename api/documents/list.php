<?php

require_once __DIR__ . '/common.php';

/**
 * 200	Documents listed
 * 401	Unauthenticated
 * 405	Invalid request method
 * 500	Unexpected server error
 */

send_json_headers();

$userId = require_authentication();
require_method('GET');

try {

    $document = document_service();

    $documents = $document->listDocuments($userId);

    respond(200, [
        'success' => true,
        'documents' => $documents
    ]);

} catch (Throwable $exception) {

    error_log('Document listing failed: ' . $exception->getMessage());

    respond(500, [
        'success' => false,
        'error' => 'Document listing failed.'
    ]);
}
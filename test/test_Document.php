<?php

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/document.php';

$passed = 0;
$failed = 0;
$pdo = null;

echo "=== MARKBASE DOCUMENT TESTS ===\n\n";

try {

    // Test 1: Initialize database connection
    $database = new Database();
    $pdo = $database->getConnection();

    if (!$pdo instanceof PDO) {
        throw new RuntimeException('Invalid database connection.');
    }

    echo "[PASS] Database connection established\n";
    $passed++;

    // Test 2: Initialize Document object
    $document = new Document($pdo);

    if (!($document instanceof Document)) {
        throw new RuntimeException('Document object could not be initialized.');
    }

    echo "[PASS] Document object initialized\n";
    $passed++;

    // Start a transaction so test data can be rolled back
    $pdo->beginTransaction();

    // Test 3: Insert a test user (documents.user_id references users.id)
    $username = 'doc_user_' . bin2hex(random_bytes(4));
    $email = $username . '@example.test';
    $passwordHash = password_hash('TestPassword123!', PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        "INSERT INTO users (username, email, password_hash)
         VALUES (:username, :email, :password_hash)"
    );

    $stmt->execute([
        'username' => $username,
        'email' => $email,
        'password_hash' => $passwordHash,
    ]);

    $userId = (int) $pdo->lastInsertId();

    if ($userId <= 0) {
        throw new RuntimeException('Test user was not inserted.');
    }

    echo "[PASS] Test user created\n";
    $passed++;

    // Test 4: Save a document
    $title = 'Test Document ' . bin2hex(random_bytes(4));
    $markdownContent = '# Hello World\n\nThis is a test document.';
    $originalFilename = 'test_document.md';

    $documentId = $document->save(
        $userId,
        $title,
        $markdownContent,
        $originalFilename
    );

    if (!is_int($documentId) || $documentId <= 0) {
        throw new RuntimeException(
            'save() did not return a valid document ID: ' . var_export($documentId, true)
        );
    }

    echo "[PASS] Document saved with ID $documentId\n";
    $passed++;

    // Test 5: Verify the document row was stored correctly
    $stmt = $pdo->prepare(
        "SELECT id, user_id, title, original_filename, markdown_content
         FROM documents
         WHERE id = :id"
    );

    $stmt->execute(['id' => $documentId]);
    $stored = $stmt->fetch();

    if (!$stored) {
        throw new RuntimeException('Saved document not found in database.');
    }

    if ((int) $stored['user_id'] !== $userId) {
        throw new RuntimeException('Stored user_id does not match.');
    }

    if ($stored['title'] !== $title) {
        throw new RuntimeException('Stored title does not match.');
    }

    if ($stored['original_filename'] !== $originalFilename) {
        throw new RuntimeException('Stored original_filename does not match.');
    }

    if ($stored['markdown_content'] !== $markdownContent) {
        throw new RuntimeException('Stored markdown_content does not match.');
    }

    echo "[PASS] Document data stored correctly\n";
    $passed++;

    // Test 6: Save a document without an original filename
    $titleNoFile = 'Document Without File ' . bin2hex(random_bytes(4));
    $documentIdNoFile = $document->save(
        $userId,
        $titleNoFile,
        $markdownContent
    );

    if ($documentIdNoFile <= 0) {
        throw new RuntimeException('save() without filename did not return a valid ID.');
    }

    $stmt = $pdo->prepare(
        "SELECT original_filename FROM documents WHERE id = :id"
    );
    $stmt->execute(['id' => $documentIdNoFile]);
    $storedNoFile = $stmt->fetchColumn();

    if ($storedNoFile !== false && $storedNoFile !== null) {
        throw new RuntimeException('Expected original_filename to be NULL.');
    }

    echo "[PASS] Document saved without original filename\n";
    $passed++;

    // Test 7: listDocuments() returns only this user's documents
    $documents = $document->listDocuments($userId);

    if (!is_array($documents)) {
        throw new RuntimeException('listDocuments() did not return an array.');
    }

    if (count($documents) !== 2) {
        throw new RuntimeException(
            'listDocuments() returned an unexpected count: ' . count($documents)
        );
    }

    $listedIds = array_map(static fn($row) => (int) $row['id'], $documents);

    if (!in_array($documentId, $listedIds, true) || !in_array($documentIdNoFile, $listedIds, true)) {
        throw new RuntimeException('listDocuments() did not return the saved documents.');
    }

    // listDocuments() must not leak the markdown_content column
    if (array_key_exists('markdown_content', $documents[0])) {
        throw new RuntimeException('listDocuments() exposed markdown_content.');
    }

    echo "[PASS] listDocuments() returns the user's documents\n";
    $passed++;

    // Test 8: listDocuments() returns an empty array for a user with no documents
    $emptyDocuments = $document->listDocuments($userId + 1);

    if ($emptyDocuments !== []) {
        throw new RuntimeException('listDocuments() should return an empty array.');
    }

    echo "[PASS] listDocuments() returns an empty array for another user\n";
    $passed++;

    // Test 9: retrieveDocument() returns the stored document
    $retrieved = $document->retrieveDocument($documentId, $userId);

    if ($retrieved === null) {
        throw new RuntimeException('retrieveDocument() did not return the document.');
    }

    if ((int) $retrieved['id'] !== $documentId) {
        throw new RuntimeException('retrieveDocument() returned the wrong document ID.');
    }

    if ((int) $retrieved['user_id'] !== $userId) {
        throw new RuntimeException('retrieveDocument() returned the wrong user ID.');
    }

    if ($retrieved['title'] !== $title) {
        throw new RuntimeException('retrieveDocument() returned the wrong title.');
    }

    if ($retrieved['markdown_content'] !== $markdownContent) {
        throw new RuntimeException('retrieveDocument() returned the wrong markdown content.');
    }

    echo "[PASS] retrieveDocument() returns the stored document\n";
    $passed++;

    // Test 10: retrieveDocument() returns null for a document that does not belong to the user
    $otherUserId = $userId + 1;
    $retrievedWrongUser = $document->retrieveDocument($documentId, $otherUserId);

    if ($retrievedWrongUser !== null) {
        throw new RuntimeException('retrieveDocument() returned a document belonging to another user.');
    }

    echo "[PASS] retrieveDocument() returns null for another user's document\n";
    $passed++;

    // Test 11: update() modifies the title and markdown content
    $updatedTitle = 'Updated Title ' . bin2hex(random_bytes(4));
    $updatedContent = '# Updated\n\nNew content.';

    $updated = $document->update(
        $documentId,
        $userId,
        $updatedTitle,
        $updatedContent
    );

    if ($updated !== true) {
        throw new RuntimeException('update() did not report success.');
    }

    $stmt = $pdo->prepare(
        "SELECT title, markdown_content FROM documents WHERE id = :id"
    );
    $stmt->execute(['id' => $documentId]);
    $storedUpdate = $stmt->fetch();

    if ($storedUpdate['title'] !== $updatedTitle) {
        throw new RuntimeException('update() did not persist the new title.');
    }

    if ($storedUpdate['markdown_content'] !== $updatedContent) {
        throw new RuntimeException('update() did not persist the new markdown content.');
    }

    echo "[PASS] update() modifies the document\n";
    $passed++;

    // Test 12: update() returns false when the document does not belong to the user
    $updateWrongUser = $document->update(
        $documentId,
        $otherUserId,
        'Should Not Apply',
        'Should not apply'
    );

    if ($updateWrongUser !== false) {
        throw new RuntimeException('update() succeeded for another user\'s document.');
    }

    $stmt = $pdo->prepare(
        "SELECT title FROM documents WHERE id = :id"
    );
    $stmt->execute(['id' => $documentId]);
    $titleAfterWrongUpdate = $stmt->fetchColumn();

    if ($titleAfterWrongUpdate !== $updatedTitle) {
        throw new RuntimeException('update() modified a document belonging to another user.');
    }

    echo "[PASS] update() returns false for another user's document\n";
    $passed++;

} catch (Throwable $error) {

    echo "[FAIL] " . $error->getMessage() . "\n";
    $failed++;

} finally {

    // Roll back temporary database changes
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

}

// Final summary
echo "\n================================\n";
echo "Document Test Summary\n";
echo "================================\n";

echo "Passed: $passed\n";
echo "Failed: $failed\n";
echo "Total:  " . ($passed + $failed) . "\n";

if ($failed > 0) {
    exit(1);
}

echo "\nAll document tests passed!\n";
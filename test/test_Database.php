<?php

require_once __DIR__ . '/../app/Database.php';

$passed = 0;
$failed = 0;

echo "=== MARKBASE DATABASE TESTS ===\n\n";

try {

    // Test 1: Initialize Database
    $database = new Database();

    echo "[PASS] Database object initialized\n";
    $passed++;

    // Test 2: Retrieve PDO connection
    $pdo = $database->getConnection();

    if (!$pdo instanceof PDO) {
        throw new RuntimeException("Invalid database connection.");
    }

    echo "[PASS] PDO connection established\n";
    $passed++;

    // Test 3: Verify connected database
    $databaseName = $pdo->query('SELECT DATABASE()')->fetchColumn();

    if ($databaseName !== 'markbase_db') {
        throw new RuntimeException(
            "Connected to unexpected database: " . $databaseName
        );
    }

    echo "[PASS] Connected to database: $databaseName\n";
    $passed++;

    // Test 4: Execute a simple query
    $result = $pdo->query('SELECT 1')->fetchColumn();

    if ((int) $result !== 1) {
        throw new RuntimeException("Database query returned an unexpected result.");
    }

    echo "[PASS] SQL query execution\n";
    $passed++;

    // Test 5: Verify users table
    $result = $pdo->query('SHOW TABLES LIKE "users"')->fetchColumn();

    if ($result !== 'users') {
        throw new RuntimeException("Users table does not exist.");
    }

    echo "[PASS] Users table exists\n";
    $passed++;

    // Test 6: Verify documents table
    $result = $pdo->query('SHOW TABLES LIKE "documents"')->fetchColumn();

    if ($result !== 'documents') {
        throw new RuntimeException("Documents table does not exist.");
    }

    echo "[PASS] Documents table exists\n";
    $passed++;


} catch (Throwable $error) {

    echo "[FAIL] " . $error->getMessage() . "\n";
    $failed++;

}


// Final summary
echo "\n================================\n";
echo "Database Test Summary\n";
echo "================================\n";

echo "Passed: $passed\n";
echo "Failed: $failed\n";
echo "Total:  " . ($passed + $failed) . "\n";

if ($failed > 0) {
    exit(1);
}

echo "\nAll database tests passed!\n";

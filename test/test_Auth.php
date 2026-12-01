<?php

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Auth.php';

$database = new Database();
$pdo = $database->getConnection();

$auth = new Auth($pdo);

// Generate unique test credentials
$username = 'test_' . bin2hex(random_bytes(4));
$email = $username . '@example.test';
$password = 'TestPassword123!';

try {
    // Start a transaction so test data can be rolled back
    $pdo->beginTransaction();

    // Test registration
    $registered = $auth->register(
        $username,
        $email,
        $password
    );

    if (!$registered) {
        throw new RuntimeException('Registration failed.');
    }

    echo "[PASS] User registration\n";

    // Retrieve the newly registered user
    $stmt = $pdo->prepare(
        "SELECT * FROM users WHERE email = :email"
    );

    $stmt->execute(['email' => $email]);

    $user = $stmt->fetch();

    if (!$user) {
        throw new RuntimeException('User not found in database.');
    }

    echo "[PASS] User stored in database\n";

    // Verify password is hashed
    if (
        $user['password_hash'] === $password ||
        !password_verify($password, $user['password_hash'])
    ) {
        throw new RuntimeException('Password hashing verification failed.');
    }

    echo "[PASS] Password hashing\n";

} catch (Throwable $error) {

    echo "[FAIL] " . $error->getMessage() . "\n";

} finally {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

}

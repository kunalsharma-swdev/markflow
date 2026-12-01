<?php

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Auth.php';

$passedTests = [];
$failure = null;
$pdo = null;

try {

    // Start session before producing any output
    if (
        session_status() !== PHP_SESSION_ACTIVE &&
        !session_start()
    ) {
        throw new RuntimeException('Could not start session.');
    }

    // Initialize database and Auth
    $database = new Database();
    $pdo = $database->getConnection();

    $auth = new Auth($pdo);

    // Start transaction to avoid permanent test data
    $pdo->beginTransaction();


    // Generate unique test credentials
    $username = 'login_' . bin2hex(random_bytes(4));
    $email = $username . '@example.test';
    $password = 'TestPassword123!';


    // TEST 1: User registration
    $registered = $auth->register(
        $username,
        $email,
        $password
    );

    if (!$registered) {
        throw new RuntimeException('User registration failed.');
    }

    $passedTests[] = 'Test account registered';


    // TEST 2: Incorrect password
    if ($auth->login($email, 'WrongPassword123!')) {
        throw new RuntimeException('Incorrect password was accepted.');
    }

    $passedTests[] = 'Incorrect password rejected';


    // Save the initial session ID
    $oldSessionId = session_id();


    // TEST 3: Successful login
    if (!$auth->login($email, $password)) {
        throw new RuntimeException('Valid login failed.');
    }

    $passedTests[] = 'Valid login accepted';


    // Save the authenticated session ID
    $authenticatedSessionId = session_id();


    // TEST 4: Verify session information
    if (
        !isset($_SESSION['user_id']) ||
        $_SESSION['username'] !== $username ||
        $_SESSION['email'] !== $email
    ) {
        throw new RuntimeException('Session data is incorrect.');
    }

    $passedTests[] = 'User session created';


    // TEST 5: Session ID regeneration
    if ($oldSessionId === $authenticatedSessionId) {
        throw new RuntimeException('Session ID was not regenerated.');
    }

    $passedTests[] = 'Session ID regenerated';


    // TEST 6: Logout
    $auth->logout();

    if (!empty($_SESSION)) {
        throw new RuntimeException('Session data was not cleared.');
    }

    $passedTests[] = 'Session data cleared';


    // Verify the session was destroyed
    if (session_status() !== PHP_SESSION_NONE) {
        throw new RuntimeException('Session was not destroyed.');
    }

    $passedTests[] = 'Session destroyed';


    // TEST 7: Verify the old session cannot restore authentication
    session_id($authenticatedSessionId);

    if (!session_start()) {
        throw new RuntimeException('Could not restart session for testing.');
    }

    if (isset($_SESSION['user_id'])) {
        throw new RuntimeException('Old session restored authenticated user.');
    }

    $passedTests[] = 'Previous session cannot restore authentication';


} catch (Throwable $error) {

    $failure = $error->getMessage();

} finally {

    // Roll back temporary database changes
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Clean up any active test session
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];
        session_destroy();
    }

}


// Display results after session operations
echo "=== MARKBASE AUTHENTICATION TESTS ===\n\n";

foreach ($passedTests as $test) {
    echo "[PASS] $test\n";
}

if ($failure !== null) {
    echo "[FAIL] $failure\n";
}

$passed = count($passedTests);
$failed = ($failure !== null) ? 1 : 0;

echo "\n================================\n";
echo "Authentication Test Summary\n";
echo "================================\n";

echo "Passed: $passed\n";
echo "Failed: $failed\n";
echo "Total:  " . ($passed + $failed) . "\n";

if ($failed > 0) {
    exit(1);
}

echo "\nAll authentication tests passed!\n";

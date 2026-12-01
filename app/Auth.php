<?php

class Auth
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        // setup the conne $this->connection = $connection;
        $this->connection = $connection;
    }

    public function register(
        string $username,
        string $email,
        string $password
    ): bool {

        // hash the password before storing it
        // inbuilt PHP function to hash the password
        //
        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        // prepare the SQL query
        $stmt = $this->connection->prepare(
            "INSERT INTO users (username, email, password_hash)
         VALUES (:username, :email, :password_hash)"
        );

        // Execute with the supplied values
        return $stmt->execute([
            'username' => $username,
            'email' => $email,
            'password_hash' => $passwordHash
        ]);
    }

    public function login(string $email, string $password): bool
    {
        // Find user by email
        $stmt = $this->connection->prepare(
            "
                SELECT * 
                FROM users 
                WHERE email = :email 
                LIMIT 1
            "
        );

        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        //verify the user
        if (!$user) {
            return false; // User not found
        }

        // Verify the password
        if (password_verify($password, $user['password_hash'])) {
            // Password is correct

            // start the session if not already started 
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }

            // Regenerate session ID to prevent session fixation
            session_regenerate_id(true);

            // Store authenticated user information
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];

            return true;
        } else {
            return false; // Invalid password
        }
    }

    public function logout(): void
    {
        // Start the session if it isn't already active
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        // cls session data
        $_SESSION = [];

        // Remove the session cookie from the browser
        if (ini_get('session.use_cookies')) {

            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax'
            ]);
        }
        // Destroy the server-side session
        session_destroy();
    }

    public function isAuthenticated(): bool
    {
        // Start or resume the session
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        // Check whether a user ID exists in the session
        return isset($_SESSION['user_id']);
    }
}

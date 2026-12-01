<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';

class Database
{
    // inbuit obj to interact with the database
    // PDO :- PHP Data Objects
    private PDO $connection;

    public function __construct()
    {
        // load environment variables from .env file
        $dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
        $dotenv->load();

        // get the database connection details from environment variables
        $host = $_ENV['DB_HOST'];
        $port = $_ENV['DB_PORT'] ?? 3306;
        $databaseName = $_ENV['DB_NAME'];
        $username = $_ENV['DB_USER'];
        $password = $_ENV['DB_PASSWORD'];

        // data source name (dsn) is a string that contains the information required to connect to the database
        $dsn = "mysql:host=$host;port=$port;dbname=$databaseName;charset=utf8mb4";

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ];
        // better errro handlind
        try {
            $this->connection = new PDO(
                $dsn,
                $username,
                $password,
                // PDO options (GPT GAVE ME THIS)
                $options
            );
        } catch (PDOException $e) {
            throw new PDOException("Database connection failed: " . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    // directly get the connection 
    public function getConnection(): PDO
    {
        return $this->connection;
    }
}

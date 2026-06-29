<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';

class Database {
    private static $instance = null;
    private $conn;

    // Private constructor to prevent multiple instances
    private function __construct() {
        $this->conn = new mysqli(
            DB_HOST,
            DB_USER,
            DB_PASS,
            DB_NAME,
            intval(DB_PORT)
        );

        if ($this->conn->connect_error) {
            error_log("Database connection failed: " . $this->conn->connect_error);
            die("An error occurred. Please try again later.");
        }

        // Set charset to UTF-8
        $this->conn->set_charset("utf8mb4");
    }

    // Prevent cloning the instance
    private function __clone() {}

    // Return the single instance of the database connection
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    // Get the connection object
    public function getConnection() {
        return $this->conn;
    }

    // Close the connection
    public function closeConnection() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}
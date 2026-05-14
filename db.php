<?php
// session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

class Database {
    private static $instance = null;
    private $conn;

    // Private constructor to prevent multiple instances
    private function __construct() {
        $config = parse_ini_file('/var/www/private/db-config.ini');
        
        if (!$config) {
            die("Failed to read database config file.");
        }

        // Create a connection only if it doesn't already exist
        $this->conn = new mysqli(
            $config['servername'],
            $config['username'],
            $config['password'],
            $config['dbname'],
            // intval($config['port'])
        );

        if ($this->conn->connect_error) {
            die("Connection failed: " . $this->conn->connect_error);
        }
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
        $this->conn->close();
    }
}
?>
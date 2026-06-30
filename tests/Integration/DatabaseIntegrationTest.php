<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../config.php';

final class DatabaseIntegrationTest extends TestCase
{
    private mysqli $conn;

    protected function setUp(): void
    {
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int) DB_PORT);

        if ($this->conn->connect_error) {
            $this->fail('Database connection failed: ' . $this->conn->connect_error);
        }
    }

    public function testDatabaseConnectionWorks(): void
    {
       $this->assertNull($this->conn->connect_error);
    }

    public function testUsersTableExists(): void
    {
        $result = $this->conn->query("SHOW TABLES LIKE 'users'");
        $this->assertSame(1, $result->num_rows);
    }

    public function testProductTableExists(): void
    {
        $result = $this->conn->query("SHOW TABLES LIKE 'product'");
        $this->assertSame(1, $result->num_rows);
    }

    public function testSeededAdminAccountExists(): void
    {
        $stmt = $this->conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $email = 'admin@example.com';
        $stmt->bind_param('s', $email);
        $stmt->execute();

        $result = $stmt->get_result();

        $this->assertGreaterThanOrEqual(1, $result->num_rows);
    }

    protected function tearDown(): void
    {
        $this->conn->close();
    }
}
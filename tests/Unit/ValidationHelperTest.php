<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../validation_helper.php';

final class FakeResult
{
    private array $rows;

    public function __construct(array $rows)
    {
        $this->rows = $rows;
    }

    public function fetch_assoc(): ?array
    {
        return array_shift($this->rows);
    }
}

final class FakeStatement
{
    private FakeResult $result;

    public function __construct(FakeResult $result)
    {
        $this->result = $result;
    }

    public function bind_param(...$args): bool
    {
        return true;
    }

    public function execute(): bool
    {
        return true;
    }

    public function get_result(): FakeResult
    {
        return $this->result;
    }

    public function close(): void
    {
    }
}

final class FakeConnection
{
    private array $rows;

    public function __construct(array $rows = [])
    {
        $this->rows = $rows;
    }

    public function prepare(string $sql): FakeStatement
    {
        return new FakeStatement(new FakeResult($this->rows));
    }
}

final class ValidationHelperTest extends TestCase
{
    public function testValidEmailPasses(): void
    {
        $this->assertSame('user@example.com', validateEmail('user@example.com'));
    }

    public function testInvalidEmailThrowsException(): void
    {
        $this->expectException(Exception::class);
        validateEmail('not-an-email');
    }

    public function testValidNamePasses(): void
    {
        $this->assertSame('John Doe', validateName('John Doe'));
    }

    public function testInvalidNameThrowsException(): void
    {
        $this->expectException(Exception::class);
        validateName('John123');
    }

    public function testStrongPasswordPasses(): void
    {
        $this->assertSame('Test1234', validatePassword('Test1234'));
    }

    public function testWeakPasswordThrowsException(): void
    {
        $this->expectException(Exception::class);
        validatePassword('weak');
    }

    public function testValidRolePasses(): void
    {
        $this->assertSame('admin', validateRole('admin'));
    }

    public function testInvalidRoleThrowsException(): void
    {
        $this->expectException(Exception::class);
        validateRole('superadmin');
    }

    public function testGetClientIpUsesForwardedHeader(): void
    {
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.9, 10.0.0.5';
        $this->assertSame('203.0.113.9', getClientIp());
    }

    public function testIsIpRateLimitedReturnsTrueWhenThresholdExceeded(): void
    {
        $conn = new FakeConnection([
            ['attempt_count' => 25],
        ]);

        $this->assertTrue(isIpRateLimited($conn, '203.0.113.9', 20, 3600));
    }
}
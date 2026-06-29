<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../validation_helper.php';

final class ValidationHelperTest extends TestCase
{
    public function testValidEmailPasses(): void
    {
        $this->assertSame('user@example.com', validateEmail('user@example.com'));
    }

    public function testInvalidEmailThrowsException(): void
    {
        $this->expectException(Exception::class);
        validateEmail('invalid-email');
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
}
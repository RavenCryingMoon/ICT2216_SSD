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

    //validate phone
    public function testValidPhonePasses(): void
    {
        $this->assertSame('81234567', validatePhone('81234567'));
    }

    public function testInvalidPhoneThrowsException(): void
    {
        $this->expectException(Exception::class);
        validatePhone('invalid-phone');
    }

    public function testValidIdPasses(): void
    {
        $this->assertSame(42, validateId('42'));
    }

    public function testInvalidIdThrowsException(): void
    {
        $this->expectException(Exception::class);
        // IDs should be strictly positive integers; text should fail
        validateId('drop table users');
    }
}
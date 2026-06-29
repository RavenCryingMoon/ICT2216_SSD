<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../csrf_helper.php';

final class CsrfHelperTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testGenerateCsrfTokenCreatesToken(): void
    {
        $token = generateCsrfToken();

        $this->assertNotEmpty($token);
        $this->assertSame(64, strlen($token));
        $this->assertSame($token, $_SESSION['csrf_token']);
    }

    public function testValidateCsrfTokenAcceptsCorrectToken(): void
    {
        $token = generateCsrfToken();

        $this->assertTrue(validateCsrfToken($token));
    }

    public function testValidateCsrfTokenRejectsWrongToken(): void
    {
        generateCsrfToken();

        $this->assertFalse(validateCsrfToken('wrong-token'));
    }
}
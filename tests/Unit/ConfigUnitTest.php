<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../config.php';

final class ConfigUnitTest extends TestCase
{
    public function testStripeIsNotConfiguredWhenSecretKeyIsEmpty(): void
    {
        $this->assertFalse(isStripeConfigured());
    }

    public function testDatabaseConstantsAreDefined(): void
    {
        $this->assertTrue(defined('DB_HOST'));
        $this->assertTrue(defined('DB_USER'));
        $this->assertTrue(defined('DB_NAME'));
        $this->assertTrue(defined('DB_PORT'));
    }
}
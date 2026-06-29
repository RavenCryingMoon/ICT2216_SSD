<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../session_manager.php';

final class SessionManagerTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testUserIsNotLoggedInByDefault(): void
    {
        $this->assertFalse(isLoggedIn());
    }

    public function testUserIsLoggedInWhenUserIdExists(): void
    {
        $_SESSION['user_id'] = 1;

        $this->assertTrue(isLoggedIn());
        $this->assertSame(1, getCurrentUserId());
    }

    public function testCurrentUserRoleReturnsRole(): void
    {
        $_SESSION['user_role'] = 'admin';

        $this->assertSame('admin', getCurrentUserRole());
    }
}
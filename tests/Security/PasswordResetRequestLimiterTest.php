<?php

namespace App\Tests\Security;

use App\Security\PasswordResetRequestLimiter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

final class PasswordResetRequestLimiterTest extends TestCase
{
    public function testEmailLimitIsSharedAcrossIpsAndNormalizesEmail(): void
    {
        $limiter = $this->limiter();
        self::assertTrue($limiter->accept('192.0.2.1', ' User@example.com '));
        self::assertTrue($limiter->accept('192.0.2.2', 'user@example.com'));
        self::assertTrue($limiter->accept('192.0.2.3', 'USER@example.com'));
        self::assertFalse($limiter->accept('192.0.2.4', 'user@example.com'));
        self::assertTrue($limiter->accept('192.0.2.4', 'other@example.com'));
    }

    public function testIpLimitIsSharedAcrossEmailAddresses(): void
    {
        $limiter = $this->limiter();
        for ($i = 0; $i < 10; ++$i) {
            self::assertTrue($limiter->accept('192.0.2.1', "user$i@example.com"));
        }
        self::assertFalse($limiter->accept('192.0.2.1', 'another@example.com'));
    }

    private function limiter(): PasswordResetRequestLimiter
    {
        return new PasswordResetRequestLimiter(
            new RateLimiterFactory(['id' => 'ip', 'policy' => 'sliding_window', 'limit' => 10, 'interval' => '15 minutes'], new InMemoryStorage()),
            new RateLimiterFactory(['id' => 'email', 'policy' => 'sliding_window', 'limit' => 3, 'interval' => '30 minutes'], new InMemoryStorage()),
            'test-secret',
        );
    }
}

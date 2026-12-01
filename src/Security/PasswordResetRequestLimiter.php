<?php

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactory;

final class PasswordResetRequestLimiter
{
    public function __construct(
        #[Autowire(service: 'limiter.password_reset_ip')] private readonly RateLimiterFactory $ipLimiter,
        #[Autowire(service: 'limiter.password_reset_email')] private readonly RateLimiterFactory $emailLimiter,
        #[Autowire('%kernel.secret%')] private readonly string $secret,
    ) {
    }

    public function accept(string $ip, string $email): bool
    {
        if (!$this->ipLimiter->create(hash_hmac('sha256', $ip, $this->secret))->consume()->isAccepted()) {
            return false;
        }

        return $this->emailLimiter->create(hash_hmac('sha256', mb_strtolower(trim($email)), $this->secret))->consume()->isAccepted();
    }
}

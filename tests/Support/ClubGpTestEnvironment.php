<?php

declare(strict_types=1);
namespace App\Tests\Support;

final class ClubGpTestEnvironment
{
    public static function assertDisposable(string $url, ?string $applicationUrl = null): void
    {
        $name = basename((string) parse_url($url, PHP_URL_PATH));
        if (!str_ends_with($name, '_test') || $url === $applicationUrl) {
            throw new \RuntimeException('Refusing destructive operations outside a separate *_test database.');
        }
    }
}

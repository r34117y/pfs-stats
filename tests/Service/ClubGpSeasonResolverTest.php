<?php

declare(strict_types=1);
namespace App\Tests\Service;
use App\Service\ClubGp\GpSeasonResolver;
use PHPUnit\Framework\TestCase;
final class ClubGpSeasonResolverTest extends TestCase
{
    public function testDateBoundariesAndValidation(): void
    {
        $r = new GpSeasonResolver();
        self::assertSame('2026-2027', $r->resolve(20261124));
        self::assertSame('2025-2026', $r->resolve(20260831));
        self::assertSame('2026-2027', $r->resolve(20260901));
        self::assertSame('2026-2027', $r->resolve(20270101));
        $this->expectException(\InvalidArgumentException::class);
        $r->resolve(20260230);
    }
}

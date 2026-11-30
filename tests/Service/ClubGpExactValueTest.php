<?php

declare(strict_types=1);
namespace App\Tests\Service;
use App\ClubGp\ExactValue;
use PHPUnit\Framework\TestCase;
final class ClubGpExactValueTest extends TestCase
{
    public function testExactComparisonsDoNotUsePresentationRounding(): void
    {
        $a = ExactValue::fraction('22505',146);
        self::assertSame('154.14', $a->jsonSerialize()['display']);
        self::assertTrue($a->number()->isGreaterThan('154.14'));
        self::assertSame('1.01', ExactValue::decimal('1.005')->jsonSerialize()['display']);
        self::assertSame('22505', $a->jsonSerialize()['numerator']);
        $this->expectException(\InvalidArgumentException::class);
        ExactValue::fraction('1',0);
    }
}

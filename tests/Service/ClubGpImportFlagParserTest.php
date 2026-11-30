<?php

declare(strict_types=1);
namespace App\Tests\Service;
use PHPUnit\Framework\TestCase;
use App\Service\ClubGp\GpImportFlagParser;
final class ClubGpImportFlagParserTest extends TestCase
{
    public function testStrictBooleans(): void
    {
        $p=new GpImportFlagParser();foreach([null,false,0,'0','false'] as $v){self::assertFalse($p->parse($v));}foreach([true,1,'1','true'] as $v){self::assertTrue($p->parse($v));}
        $this->expectException(\InvalidArgumentException::class);$p->parse('yes');
    }
}

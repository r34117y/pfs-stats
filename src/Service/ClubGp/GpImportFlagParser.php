<?php

declare(strict_types=1);
namespace App\Service\ClubGp;
final readonly class GpImportFlagParser
{
    public function parse(mixed $value): bool
    {
        return match($value){null,false,0,'0','false'=>false,true,1,'1','true'=>true,default=>throw new \InvalidArgumentException('isGp must be true, false, 1 or 0.')};
    }
}

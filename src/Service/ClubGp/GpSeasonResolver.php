<?php

declare(strict_types=1);
namespace App\Service\ClubGp;
final readonly class GpSeasonResolver
{
    public function resolve(int $date): string
    {
        $d = \DateTimeImmutable::createFromFormat('!Ymd',(string)$date);
        if (!$d || $d->format('Ymd') !== (string)$date) { throw new \InvalidArgumentException('Invalid tournament date.'); }
        $year=(int)$d->format('Y')-((int)$d->format('n')<9 ? 1:0);
        return $year.'-'.($year+1);
    }
    public function validate(string $season): void
    {
        if (!preg_match('/^(\d{4})-(\d{4})$/D',$season,$m) || (int)$m[2] !== (int)$m[1]+1) { throw new \InvalidArgumentException('Invalid GP season.'); }
    }
}

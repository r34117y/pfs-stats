<?php

declare(strict_types=1);
namespace App\ClubGp;
use Brick\Math\BigRational;
use Brick\Math\RoundingMode;
final readonly class ExactValue implements \JsonSerializable
{
    private function __construct(private BigRational $value) {}
    public static function decimal(string $value): self { return new self(BigRational::of($value)); }
    public static function fraction(string $numerator, int $denominator): self
    {
        if ($denominator <= 0) { throw new \InvalidArgumentException('Denominator must be positive.'); }
        return new self(BigRational::of($numerator)->dividedBy($denominator));
    }
    public static function of(BigRational $value): self { return new self($value); }
    public function number(): BigRational { return $this->value; }
    public function jsonSerialize(): array
    {
        $v = $this->value;
        return ['numerator'=>(string)$v->getNumerator(), 'denominator'=>(string)$v->getDenominator(), 'display'=>(string)$v->toScale(2, RoundingMode::HalfUp)];
    }
}

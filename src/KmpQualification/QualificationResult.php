<?php

declare(strict_types=1);
namespace App\KmpQualification;
final readonly class QualificationResult implements \JsonSerializable
{
    public function __construct(public array $rows,public array $allocation,public array $completeness){}
    public function jsonSerialize():array{return ['rows'=>$this->rows]+$this->allocation+['completeness'=>$this->completeness];}
}

<?php

declare(strict_types=1);
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name:'pfs_source_coverage')]
final class PfsSourceCoverage
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id=null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable:false,onDelete:'CASCADE')] private Organization $organization;
    #[ORM\Column(type:'date_immutable')] private \DateTimeImmutable $dateFrom;
    #[ORM\Column(type:'date_immutable')] private \DateTimeImmutable $dateTo;
    #[ORM\Column(type:'datetime_immutable')] private \DateTimeImmutable $verifiedAt;
    #[ORM\Column(type:'date_immutable')] private \DateTimeImmutable $verifiedThroughDate;
    #[ORM\Column(type:'string',length:64)] private string $manifestSha256;
    #[ORM\Column(type:'json',options:['jsonb'=>true])] private array $manifest;
    #[ORM\Column(type:'integer')] private int $verifierVersion;
    public function getId(): ?int { return $this->id; }
}

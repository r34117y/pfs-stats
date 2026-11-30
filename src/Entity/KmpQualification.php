<?php

declare(strict_types=1);
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name:'kmp_qualification')]
final class KmpQualification
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id=null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable:false,onDelete:'CASCADE')] private Organization $organization;
    #[ORM\Column(type:'string',length:120)] private string $name;
    #[ORM\Column(type:'date_immutable')] private \DateTimeImmutable $gpFrom;
    #[ORM\Column(type:'date_immutable')] private \DateTimeImmutable $gpTo;
    #[ORM\Column(type:'date_immutable')] private \DateTimeImmutable $pfsFrom;
    #[ORM\Column(type:'date_immutable')] private \DateTimeImmutable $pfsTo;
    #[ORM\Column(type:'date_immutable')] private \DateTimeImmutable $clubGamesFrom;
    #[ORM\Column(type:'date_immutable')] private \DateTimeImmutable $clubGamesTo;
    #[ORM\Column(type:'integer')] private int $minClubGames;
    #[ORM\Column(type:'json',options:['jsonb'=>true])] private array $teamSizes;
    #[ORM\Column(type:'integer')] private int $revision;
    #[ORM\Column(type:'datetime_immutable')] private \DateTimeImmutable $createdAt;
    #[ORM\Column(type:'datetime_immutable')] private \DateTimeImmutable $updatedAt;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable:true,onDelete:'SET NULL')] private ?User $createdByUser;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable:true,onDelete:'SET NULL')] private ?User $updatedByUser;
    public function getId(): ?int { return $this->id; }
}

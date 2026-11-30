<?php

declare(strict_types=1);
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name:'kmp_availability')]
final class KmpAvailability
{
    #[ORM\Id, ORM\ManyToOne, ORM\JoinColumn(nullable:false,onDelete:'CASCADE')] private KmpQualification $qualification;
    #[ORM\Id, ORM\ManyToOne, ORM\JoinColumn(nullable:false,onDelete:'CASCADE')] private Player $player;
    #[ORM\Column] private bool $unavailable;
    #[ORM\Column(type:'datetime_immutable')] private \DateTimeImmutable $updatedAt;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable:true,onDelete:'SET NULL')] private ?User $updatedByUser=null;
}

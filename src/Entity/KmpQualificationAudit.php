<?php

declare(strict_types=1);
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name:'kmp_qualification_audit')]
final class KmpQualificationAudit
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id=null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable:false,onDelete:'CASCADE')] private KmpQualification $qualification;
    #[ORM\Column(type:'integer')] private int $revisionBefore;
    #[ORM\Column(type:'integer')] private int $revisionAfter;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable:true,onDelete:'SET NULL')] private ?User $actorUser;
    #[ORM\Column(type:'datetime_immutable')] private \DateTimeImmutable $changedAt;
    #[ORM\Column(type:'string',length:40)] private string $action;
    #[ORM\Column(type:'json',options:['jsonb'=>true])] private array $beforeData;
    #[ORM\Column(type:'json',options:['jsonb'=>true])] private array $afterData;
    public function getId(): ?int { return $this->id; }
}

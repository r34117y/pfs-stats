<?php

declare(strict_types=1);
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name:'club_gp_season')]
#[ORM\UniqueConstraint(name:'uniq_gp_season_org_year',columns:['organization_id','start_year'])]
#[ORM\UniqueConstraint(name:'uniq_gp_season_id_org',columns:['id','organization_id'])]
final class ClubGpSeason
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id=null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable:false,onDelete:'CASCADE')] private Organization $organization;
    #[ORM\Column] private int $startYear;
    #[ORM\Column(type:'datetime_immutable')] private \DateTimeImmutable $createdAt;
    public function __construct(Organization $organization,int $startYear) { $this->organization=$organization; $this->startYear=$startYear; $this->createdAt=new \DateTimeImmutable(); }
    public function getId(): ?int { return $this->id; }
    public function getStartYear(): int { return $this->startYear; }
}

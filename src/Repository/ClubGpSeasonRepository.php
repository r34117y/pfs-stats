<?php

declare(strict_types=1);
namespace App\Repository;
use App\Service\ClubGp\GpSeasonResolver;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
final readonly class ClubGpSeasonRepository
{
    public function __construct(private Connection $connection) {}
    public function lock(int $organizationId): void { $this->connection->executeStatement('SELECT pg_advisory_xact_lock(73673, ?)',[$organizationId]); }
    public function assignableSeason(int $organizationId,int $date): int
    {
        $year=(int)substr((new GpSeasonResolver())->resolve($date),0,4);
        $this->connection->executeStatement('INSERT INTO club_gp_season(organization_id,start_year) VALUES(?,?) ON CONFLICT(organization_id,start_year) DO NOTHING',[$organizationId,$year]);
        $id=(int)$this->connection->fetchOne('SELECT id FROM club_gp_season WHERE organization_id=? AND start_year=?',[$organizationId,$year]);
        if ((int)$this->connection->fetchOne('SELECT COUNT(*) FROM tournament WHERE gp_season_id=?',[$id])>=9) { throw new ConflictHttpException('Season already contains nine GP tournaments.'); }
        return $id;
    }
}

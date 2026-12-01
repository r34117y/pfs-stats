<?php

declare(strict_types=1);

namespace App\Service;

use Doctrine\DBAL\Connection;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class ClubTournamentRankingCalculator
{
    public const int AUDIT_RESOURCE_TYPE = 9006;

    public function __construct(
        #[Autowire(service: 'doctrine.dbal.default_connection')]
        private Connection $connection,
    ) {
    }

    /** @return list<array{player_id:int,position:int,rank:float,games:int}> */
    public function calculate(int $organizationId, int $tournamentId): array
    {
        $history = (new BlubryRankingGameCountService($this->connection))->statisticsAfterTournament($organizationId, $tournamentId);
        $rows = [];
        foreach ($history as $playerId => $stats) {
            if ($stats['games'] < BlubryRankingGameCountService::MIN_GAMES) {
                continue;
            }
            $rows[] = ['player_id' => $playerId, 'position' => 0, 'rank' => round($stats['scalps'] / $stats['games'], 2), 'games' => $stats['games']];
        }
        // Equal ranking values use a stable alphabetical order, then profile id.
        $names = $this->connection->fetchAllKeyValue('SELECT p.id,p.name_alph FROM player p JOIN player_organization po ON po.player_id=p.id WHERE po.organization_id=?', [$organizationId]);
        usort($rows, static fn (array $a, array $b): int => ($b['rank'] <=> $a['rank']) ?: (strcmp($names[$a['player_id']] ?? '', $names[$b['player_id']] ?? '') ?: ($a['player_id'] <=> $b['player_id'])));
        foreach ($rows as $index => &$row) {
            $row['position'] = $index + 1;
        }
        unset($row);
        return $rows;
    }

    /** Returns the number of rows for the imported event; later snapshots also stay consistent. */
    public function recalculateFromTournament(int $organizationId, int $tournamentId): int
    {
        return $this->connection->transactional(function () use ($organizationId, $tournamentId): int {
            $this->connection->executeStatement('SELECT pg_advisory_xact_lock(73673, ?)', [$organizationId]);
            $date = $this->connection->fetchOne('SELECT dt FROM tournament WHERE organization_id=? AND id=?', [$organizationId, $tournamentId]);
            if ($date === false) {
                throw new RuntimeException('Cannot calculate ranking for a missing tournament.');
            }
            $tournaments = $this->connection->fetchFirstColumn('SELECT id FROM tournament WHERE organization_id=? AND (dt,id)>=(?,?) ORDER BY dt,id', [$organizationId, $date, $tournamentId]);
            $count = 0;
            foreach ($tournaments as $id) {
                $rows = $this->calculate($organizationId, (int) $id);
                $this->store($organizationId, (int) $id, $rows);
                if ((int) $id === $tournamentId) {
                    $count = count($rows);
                }
            }
            return $count;
        });
    }

    /** @param list<array{player_id:int,position:int,rank:float,games:int}> $rows */
    public function store(int $organizationId, int $tournamentId, array $rows): bool
    {
        return $this->connection->transactional(function () use ($organizationId, $tournamentId, $rows): bool {
            $this->connection->executeStatement('SELECT pg_advisory_xact_lock(73673, ?)', [$organizationId]);
            $this->connection->executeStatement('SELECT pg_advisory_xact_lock(73674, ?)', [$organizationId]);
            $audit = $this->connection->fetchAssociative("SELECT id,data FROM text_resource WHERE organization_id=? AND resource_type=? AND data::jsonb->>'tournamentDbId'=? ORDER BY id DESC LIMIT 1", [$organizationId, self::AUDIT_RESOURCE_TYPE, (string) $tournamentId]);
            $actual = $this->connection->fetchAllAssociative("SELECT player_id,position,rank,games FROM ranking WHERE organization_id=? AND tournament_id=? AND rtype='f' ORDER BY position", [$organizationId, $tournamentId]);
            if ($audit && (json_decode($audit['data'], true, flags: JSON_THROW_ON_ERROR)['calculation'] ?? false)) {
                if ($actual == $rows) {
                    return false;
                }
            }
            $this->connection->executeStatement("DELETE FROM ranking WHERE organization_id=? AND tournament_id=? AND rtype='f'", [$organizationId, $tournamentId]);
            foreach ($rows as $row) {
                $this->connection->insert('ranking', ['organization_id' => $organizationId, 'tournament_id' => $tournamentId, 'rtype' => 'f'] + $row);
            }
            // The marker also makes a valid empty ranking visible to navigation and KMP.
            // Existing source audits are retained; the newest local snapshot takes precedence.
            $this->connection->insert('text_resource', ['organization_id' => $organizationId, 'resource_type' => self::AUDIT_RESOURCE_TYPE, 'data' => json_encode([
                'tournamentDbId' => $tournamentId,
                'calculation' => 'club-six-months-v1',
                'gameCountsAvailable' => true,
                'rankingRows' => $rows,
                'calculatedAt' => gmdate(DATE_ATOM),
            ], JSON_THROW_ON_ERROR)]);
            return true;
        });
    }
}

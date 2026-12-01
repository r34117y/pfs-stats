<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Command\ImportClubRankingsCommand;
use App\Service\ClubTournamentRankingCalculator;
use App\Service\DatasetVersionService;
use App\Service\Ranking\RankingServicePostgres;
use App\Service\RankingSnapshot\RankingSnapshotServicePostgres;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Console\Tester\CommandTester;

final class ClubTournamentRankingCalculatorTest extends PfsImportDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->db->update('organization', ['code' => 'BLUBRY'], ['id' => 21]);
        foreach ([10 => 'Anna', 11 => 'Beata', 12 => 'Celina'] as $id => $name) {
            $this->db->insert('player', ['id' => $id, 'name_show' => $name, 'name_alph' => $name, 'slug' => strtolower($name)]);
            $this->db->insert('player_organization', ['player_id' => $id, 'organization_id' => 21]);
        }
    }

    private function event(int $id, int $date, int $player, int $games, int $opponentRank): void
    {
        $this->db->executeStatement('INSERT INTO tournament(id,organization_id,dt,fullname) VALUES(?,21,?,?) ON CONFLICT DO NOTHING', [$id, $date, 'Event '.$id]);
        $this->db->insert('tournament_result', ['organization_id' => 21, 'tournament_id' => $id, 'player_id' => $player, 'place' => 1, 'trank' => $opponentRank + 50, 'games' => $games]);
        for ($round = 1; $round <= $games; ++$round) {
            $this->db->insert('tournament_game', ['organization_id' => 21, 'tournament_id' => $id, 'player1_id' => $player, 'player2_id' => $player === 10 ? 11 : 10, 'round_no' => $round, 'result1' => 350, 'result2' => 300, 'ranko' => $opponentRank]);
        }
    }

    private function calculator(): ClubTournamentRankingCalculator
    {
        return new ClubTournamentRankingCalculator($this->db);
    }

    public function testWeightedExactScalpsAndMinimumIncludeInactivePlayers(): void
    {
        $this->event(100, 20260601, 10, 7, 100); // 7*150
        $this->event(101, 20260602, 10, 3, 151); // 3*201 => 165.30, not mean of performances
        $this->event(102, 20261117, 11, 9, 200); // insufficient games
        self::assertSame([['player_id' => 10, 'position' => 1, 'rank' => 165.30, 'games' => 10]], $this->calculator()->calculate(21, 102));
    }

    public function testDropsWholeWorstTournamentsAtSixtyGames(): void
    {
        $this->event(100, 20260601, 10, 59, 150);
        $this->event(101, 20261101, 10, 4, 100);
        $this->event(102, 20261117, 10, 1, 50);
        self::assertSame([['player_id' => 10, 'position' => 1, 'rank' => 200.0, 'games' => 59]], $this->calculator()->calculate(21, 102));
    }

    public function testLossDrawAndExclusionsUseRecordedGameData(): void
    {
        $this->event(100, 20261117, 10, 14, 100);
        $this->db->update('tournament_game', ['result1' => 200, 'result2' => 300], ['tournament_id' => 100, 'round_no' => 1]);
        $this->db->update('tournament_game', ['result1' => 300, 'result2' => 300], ['tournament_id' => 100, 'round_no' => 2]);
        $this->db->update('tournament_game', ['player2_id' => null], ['tournament_id' => 100, 'round_no' => 11]);
        $this->db->update('tournament_game', ['result1' => 400, 'result2' => 0], ['tournament_id' => 100, 'round_no' => 12]);
        $this->db->update('tournament_game', ['result1' => 0, 'result2' => 400], ['tournament_id' => 100, 'round_no' => 13]);
        $this->db->update('tournament_game', ['ranko' => null], ['tournament_id' => 100, 'round_no' => 14]);
        self::assertSame([['player_id' => 10, 'position' => 1, 'rank' => 135.0, 'games' => 10]], $this->calculator()->calculate(21, 100));
    }

    public function testExpiryAndFutureGamesCannotLeakIntoSnapshot(): void
    {
        $this->event(100, 20260516, 10, 10, 200);
        $this->event(101, 20260517, 11, 10, 100);
        $this->event(102, 20261117, 12, 0, 100);
        $this->event(103, 20261117, 10, 10, 200);
        self::assertSame([11], array_column($this->calculator()->calculate(21, 102), 'player_id'));
    }

    public function testBackdatedImportRecalculatesLaterRankingsAndNavigation(): void
    {
        $this->event(100, 20261101, 10, 5, 100);
        $this->event(101, 20261117, 10, 5, 200);
        $this->calculator()->recalculateFromTournament(21, 100);
        $ranking = new RankingServicePostgres($this->db, new RankingSnapshotServicePostgres($this->db));
        self::assertSame('200.00', $ranking->getRanking(21)->rows[0]->rank);
        $this->event(102, 20261110, 10, 5, 150);
        $this->calculator()->recalculateFromTournament(21, 102);
        $latest = $ranking->getRanking(21);
        self::assertSame(101, $latest->lastTournamentId);
        self::assertSame(102, $latest->previousTournamentId);
        self::assertSame('175.00', $ranking->getRanking(21, 'f', 102)->rows[0]->rank);
        self::assertSame('200.00', $latest->rows[0]->rank);
        self::assertSame('25.00', $latest->rows[0]->rankDelta);
        self::assertSame(15, $latest->rows[0]->numberOfGames);
    }

    public function testExternalRankingDownloadsAreDisabled(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('External club ranking downloads are disabled');
        (new \App\Service\ClubTournamentRankingImportService($this->db, new \App\Service\ClubTournamentRankingParser()))->fetchSnapshot(21, 20261117);
    }

    public function testLocalBackfillDryRunAndIdempotencePublishOnlyChanges(): void
    {
        $this->event(100, 20261117, 10, 10, 100);
        $version = new DatasetVersionService(new ArrayAdapter());
        $command = new CommandTester(new ImportClubRankingsCommand($this->db, $this->calculator(), $version));
        $args = ['organization-id' => 21, '--from' => '2026-11-17', '--to' => '2026-11-17'];
        self::assertSame(0, $command->execute($args + ['--dry-run' => true]));
        self::assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM ranking'));
        self::assertSame(0, $command->execute($args));
        $published = $version->getVersion();
        self::assertSame(0, $command->execute($args));
        self::assertSame($published, $version->getVersion());
        self::assertSame(1, (int) $this->db->fetchOne('SELECT COUNT(*) FROM text_resource'));
        self::assertSame(2, $command->execute(['organization-id' => 21, '--from' => '2026-02-30', '--to' => '2026-11-17']));
    }
}

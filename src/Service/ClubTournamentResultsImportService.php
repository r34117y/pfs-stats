<?php

declare(strict_types=1);

namespace App\Service;

use App\ClubTournamentImport\ClubTournamentImportResult;
use App\ClubTournamentImport\ClubTournamentRankingUnavailable;
use App\ClubTournamentImport\ParsedClubGame;
use App\ClubTournamentImport\ParsedClubPlayer;
use App\ClubTournamentImport\ParsedClubTournamentResults;
use DateTimeImmutable;
use DateTimeInterface;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use LogicException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\String\Slugger\AsciiSlugger;

final readonly class ClubTournamentResultsImportService
{
    public const int AUDIT_RESOURCE_TYPE = 9002;

    public function __construct(
        #[Autowire(service: 'doctrine.dbal.default_connection')]
        private Connection $connection,
        private PfsNameNormalizer $nameNormalizer,
        private ClubTournamentStandingsBuilder $standingsBuilder,
        private ClubTournamentExistingTournamentFinder $existingTournamentFinder,
        private PlayerCatalogService $playerCatalogService,
        private ?ClubTournamentRankingImportService $rankingImport = null,
    ) {
    }

    /**
     * @throws Exception
     */
    public function import(ParsedClubTournamentResults $results, int $organizationId, bool $isGp = false): ClubTournamentImportResult
    {
        if ($organizationId <= 0) {
            throw new BadRequestHttpException('Organization id must be a positive integer.');
        }

        if ($results->players === []) {
            throw new BadRequestHttpException('Parsed tournament has no players.');
        }

        $organization = $this->fetchOrganization($organizationId);
        if ($organization === null) {
            throw new BadRequestHttpException(sprintf('Organization id %d was not found.', $organizationId));
        }

        $dateCode = $results->getDateCode();
        $fullname = $this->trimToLength($results->name, 80);
        $existingTournamentId = $this->existingTournamentFinder->findExistingTournamentId($organizationId, $dateCode, $results->name);
        if ($existingTournamentId !== null) {
            throw new ConflictHttpException(sprintf('Tournament already exists with id %d.', $existingTournamentId));
        }

        $rankingWarning = null;
        try {
            $rankingSnapshot = $this->rankingImport?->fetchSnapshot($organizationId, $dateCode);
        } catch (ClubTournamentRankingUnavailable) {
            $rankingSnapshot = null;
            $rankingWarning = 'Wyniki są zapisane, ale pełny ranking po tym turnieju nie jest jeszcze dostępny. Strona główna pokazuje ostatni dostępny ranking.';
        }

        if ($rankingSnapshot !== null && !$rankingSnapshot->hasGameCounts()) {
            $rankingWarning = 'Źródło udostępnia ranking i pozycje bez liczby partii. Brakujące liczby partii są oznaczone kreską.';
        }

        return $this->connection->transactional(function (Connection $connection) use ($results, $organizationId, $dateCode, $fullname, $rankingSnapshot, $rankingWarning, $isGp): ClubTournamentImportResult {
            $gpRepository = new \App\Repository\ClubGpSeasonRepository($connection);
            $gpRepository->lock($organizationId);
            if ($this->existingTournamentFinder->findExistingTournamentId($organizationId, $dateCode, $results->name) !== null) {
                throw new ConflictHttpException('Tournament already exists after acquiring import lock.');
            }
            $gpSeasonId = $isGp ? $gpRepository->assignableSeason($organizationId, $dateCode) : null;
            $catalog = $this->playerCatalogService->loadClubImportPlayerCatalog($organizationId);

            $createdPlayerIds = [];
            $linkedPlayerIds = [];
            $playersByPosition = [];

            foreach ($results->players as $player) {
                if (isset($playersByPosition[$player->position])) {
                    throw new BadRequestHttpException(sprintf('Duplicate player position %d.', $player->position));
                }

                $resolved = $this->resolvePlayer($catalog, $player->name);
                if ($resolved === null) {
                    $resolved = $this->createPlayer($connection, $organizationId, $player->name, $player->city);
                    $catalog[] = $resolved;
                    $createdPlayerIds[] = $resolved['playerId'];
                } else {
                    if (!$resolved['isInOrganization']) {
                        $this->linkPlayerToOrganization($connection, $resolved['playerId'], $organizationId);
                        $resolved['isInOrganization'] = true;
                        $linkedPlayerIds[] = $resolved['playerId'];
                    }
                }

                $playersByPosition[$player->position] = [
                    'source' => $player,
                    'playerId' => $resolved['playerId'],
                    'nameShow' => $resolved['nameShow'],
                    'nameAlph' => $resolved['nameAlph'],
                ];
            }

            $standings = $this->standingsBuilder->buildStandings($playersByPosition);
            $winner = $standings[0];
            $rounds = $this->maxRound($results->players);

            $tournamentId = (int) $connection->fetchOne(
                'INSERT INTO tournament (
                    organization_id, dt, name, fullname, winner_player_id,
                    trank, players_count, rounds, rrecreated, team, mcategory, wksum, series_id,
                    start_round, referee, place, organizer, urlid
                ) VALUES (
                    :organizationId, :dt, :name, :fullname, :winnerPlayerId,
                    :trank, :playersCount, :rounds, :rrecreated, :team, :mcategory, :wksum, :seriesId,
                    :startRound, :referee, :place, :organizer, :urlid
                ) RETURNING id',
                [
                    'organizationId' => $organizationId,
                    'dt' => $dateCode,
                    'name' => $this->trimToLength($results->name, 40),
                    'fullname' => $fullname,
                    'winnerPlayerId' => $winner['playerId'],
                    'trank' => $this->averageInitialRank($results->players),
                    'playersCount' => count($results->players),
                    'rounds' => $rounds,
                    'rrecreated' => '',
                    'team' => null,
                    'mcategory' => null,
                    'wksum' => 0.0,
                    'seriesId' => null,
                    'startRound' => $dateCode,
                    'referee' => null,
                    'place' => null,
                    'organizer' => null,
                    'urlid' => null,
                ],
            );

            if ($gpSeasonId !== null) { $connection->update('tournament', ['gp_season_id'=>$gpSeasonId], ['id'=>$tournamentId]); }

            $gamesCount = $this->insertTournamentGames($connection, $organizationId, $tournamentId, $playersByPosition);

            foreach ($standings as $index => $standing) {
                $games = $standing['games'];
                $connection->insert('tournament_result', [
                    'organization_id' => $organizationId,
                    'tournament_id' => $tournamentId,
                    'player_id' => $standing['playerId'],
                    'place' => $index + 1,
                    'gwin' => $standing['wins'],
                    'glost' => $standing['losses'],
                    'gdraw' => $standing['draws'],
                    'games' => $games,
                    'trank' => $standing['achievedRank'],
                    'brank' => $standing['initialRank'],
                    'points' => $games > 0 ? round($standing['pointsFor'] / $games, 3) : null,
                    'pointo' => $games > 0 ? round($standing['pointsAgainst'] / $games, 3) : null,
                    'hostgames' => 0,
                    'hostwin' => 0,
                    'masters' => null,
                ]);
            }

            if ($rankingSnapshot !== null) {
                $this->rankingImport->store($rankingSnapshot, $organizationId, $tournamentId);
            }

            $connection->insert('text_resource', [
                'organization_id' => $organizationId,
                'resource_type' => self::AUDIT_RESOURCE_TYPE,
                'data' => json_encode([
                    'tournamentDbId' => $tournamentId,
                    'sourceDirectory' => $results->sourceDirectory,
                    'isGp' => $isGp,
                    'gpSeason' => $isGp ? (new \App\Service\ClubGp\GpSeasonResolver())->resolve($dateCode) : null,
                    'rankingRowsCount' => count($rankingSnapshot?->rows ?? []),
                    'rankingWarning' => $rankingWarning,
                    'byesWithoutKnownRound' => $this->byesWithoutKnownRound($playersByPosition),
                    'createdPlayerIds' => array_values(array_unique($createdPlayerIds)),
                    'linkedPlayerIds' => array_values(array_unique($linkedPlayerIds)),
                    'importedAt' => (new DateTimeImmutable())->format(DateTimeInterface::ATOM),
                ], JSON_THROW_ON_ERROR),
            ]);

            return new ClubTournamentImportResult(
                tournamentId: $tournamentId,
                playersCount: count($results->players),
                gamesCount: $gamesCount,
                createdPlayerIds: array_values(array_unique($createdPlayerIds)),
                linkedPlayerIds: array_values(array_unique($linkedPlayerIds)),
                rankingRowsCount: count($rankingSnapshot?->rows ?? []),
                rankingWarning: $rankingWarning,
                isGp: $isGp,
                gpSeason: $isGp ? (new \App\Service\ClubGp\GpSeasonResolver())->resolve($dateCode) : null,
            );
        });
    }

    /**
     * @param array<int, array{source:ParsedClubPlayer,playerId:int,nameShow:string,nameAlph:string}> $playersByPosition
     * @throws Exception
     */
    private function insertTournamentGames(
        Connection $connection,
        int $organizationId,
        int $tournamentId,
        array $playersByPosition,
    ): int {
        $seenGames = [];
        $inserted = 0;

        foreach ($playersByPosition as $position => $player) {
            foreach ($player['source']->games as $game) {
                if ($game->isBye) {
                    // Final standings prove the points, but HH does not always
                    // identify the awarded round. Keep those byes in standings
                    // and the audit instead of inventing a tournament game round.
                    if ($game->round === null) {
                        continue;
                    }
                    $this->insertGameRow(
                        $connection,
                        $organizationId,
                        $tournamentId,
                        $game,
                        $player,
                        null,
                        350,
                        0,
                    );
                    $inserted++;
                    continue;
                }

                $opponentPosition = $game->opponentPosition;
                if ($opponentPosition === null || !isset($playersByPosition[$opponentPosition])) {
                    throw new BadRequestHttpException(sprintf('Could not resolve opponent "%s" in round %d.', $game->opponentName, $game->round));
                }

                $key = sprintf('%d|%d|%d|%d', $game->round, $game->table ?? 0, min($position, $opponentPosition), max($position, $opponentPosition));
                if (isset($seenGames[$key])) {
                    continue;
                }
                $seenGames[$key] = true;

                $opponent = $playersByPosition[$opponentPosition];
                $player1 = $position < $opponentPosition ? $player : $opponent;
                $player2 = $position < $opponentPosition ? $opponent : $player;
                $score1 = $position < $opponentPosition ? $game->pointsFor : $game->pointsAgainst;
                $score2 = $position < $opponentPosition ? $game->pointsAgainst : $game->pointsFor;

                if ($score1 === null || $score2 === null) {
                    throw new BadRequestHttpException(sprintf('Missing score in round %d table %d.', $game->round, $game->table ?? 0));
                }

                $this->insertGameRow($connection, $organizationId, $tournamentId, $game, $player1, $player2, $score1, $score2);
                $this->insertGameRow($connection, $organizationId, $tournamentId, $game, $player2, $player1, $score2, $score1);
                $inserted++;
            }
        }

        return $inserted;
    }

    /**
     * @param array{source:ParsedClubPlayer,playerId:int,nameShow:string,nameAlph:string} $player1
     * @param array{source:ParsedClubPlayer,playerId:int,nameShow:string,nameAlph:string}|null $player2
     * @throws Exception
     */
    private function insertGameRow(
        Connection     $connection,
        int            $organizationId,
        int            $tournamentId,
        ParsedClubGame $game,
        array          $player1,
        ?array         $player2,
        int            $score1,
        int            $score2,
    ): void {
        $connection->insert('tournament_game', [
            'organization_id' => $organizationId,
            'tournament_id' => $tournamentId,
            'player1_id' => $player1['playerId'],
            'player2_id' => $player2['playerId'] ?? null,
            'round_no' => $game->round,
            'table_no' => $game->table,
            'result1' => $score1,
            'result2' => $score2,
            'ranko' => $player2 !== null ? $player2['source']->initialRank : null,
            // HH does not identify the starting player.
            'host' => null,
            'gcg' => null,
            'gcg_updated_at' => null,
        ]);
    }

    /**
     * @param array<int, array{source:ParsedClubPlayer,playerId:int,nameShow:string,nameAlph:string}> $playersByPosition
     * @return list<array{playerId:int,count:int}>
     */
    private function byesWithoutKnownRound(array $playersByPosition): array
    {
        $byes = [];
        foreach ($playersByPosition as $player) {
            $count = count(array_filter(
                $player['source']->games,
                static fn (ParsedClubGame $game): bool => $game->isBye && $game->round === null,
            ));
            if ($count > 0) {
                $byes[] = ['playerId' => $player['playerId'], 'count' => $count];
            }
        }

        return $byes;
    }

    /**
     * @param list<ParsedClubPlayer> $players
     */
    private function maxRound(array $players): int
    {
        $maxRound = 0;
        foreach ($players as $player) {
            foreach ($player->games as $game) {
                $maxRound = max($maxRound, $game->round);
            }
        }

        return $maxRound;
    }

    /**
     * @param list<ParsedClubPlayer> $players
     */
    private function averageInitialRank(array $players): float
    {
        $sum = 0;
        foreach ($players as $player) {
            $sum += $player->initialRank;
        }

        return round($sum / max(1, count($players)), 3);
    }

    /**
     * @return array{id:int}|null
     * @throws Exception
     */
    private function fetchOrganization(int $organizationId): ?array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT id FROM organization WHERE id = :organizationId',
            ['organizationId' => $organizationId],
        );

        return $row === false ? null : ['id' => (int) $row['id']];
    }

    /**
     * @param list<array{playerId:int,nameShow:string,nameAlph:string,normalized:string,isInOrganization:bool}> $catalog
     * @return array{playerId:int,nameShow:string,nameAlph:string,normalized:string,isInOrganization:bool}|null
     */
    private function resolvePlayer(array $catalog, string $playerName): ?array
    {
        $organizationCatalog = array_values(array_filter($catalog, static fn (array $candidate): bool => $candidate['isInOrganization']));
        if ($organizationCatalog !== []) {
            $match = $this->matchPlayer($organizationCatalog, $playerName);
            if ($match !== null) {
                return $match;
            }
        }

        return $this->matchPlayer($catalog, $playerName);
    }

    /**
     * @param list<array{playerId:int,nameShow:string,nameAlph:string,normalized:string,isInOrganization:bool}> $catalog
     * @return array{playerId:int,nameShow:string,nameAlph:string,normalized:string,isInOrganization:bool}|null
     */
    private function matchPlayer(array $catalog, string $playerName): ?array
    {
        $exactMatches = array_values(array_filter(
            $catalog,
            static fn (array $candidate): bool => $candidate['nameShow'] === $playerName,
        ));
        if (count($exactMatches) === 1) {
            return $exactMatches[0];
        }
        if (count($exactMatches) > 1) {
            throw new LogicException('More than one player matches for ' . $playerName);
        }

        $normalizedName = $this->nameNormalizer->normalizeForMatch($playerName);
        $normalizedMatches = array_values(array_filter(
            $catalog,
            static fn (array $candidate): bool => $candidate['normalized'] === $normalizedName,
        ));

        if (count($normalizedMatches) === 1) {
            return $normalizedMatches[0];
        }

        if (count($normalizedMatches) > 1) {
            throw new LogicException('More than one player matches for ' . $playerName);
        }

        // Verified source spelling for this named player; never infer nicknames globally.
        $alias = ['Bartek Bartczak'=>'Bartosz Bartczak', 'Bartosz Bartczak'=>'Bartek Bartczak'][$playerName] ?? null;
        if ($alias !== null) {
            $matches = array_values(array_filter($catalog, fn(array $candidate): bool => $candidate['normalized'] === $this->nameNormalizer->normalizeForMatch($alias)));
            if (count($matches) > 1) { throw new LogicException('More than one player matches verified alias for '.$playerName); }
            return $matches[0] ?? null;
        }
        return null;
    }

    /**
     * @return array{playerId:int,nameShow:string,nameAlph:string,normalized:string,isInOrganization:bool}
     * @throws Exception
     */
    private function createPlayer(Connection $connection, int $organizationId, string $nameShow, string $city): array
    {
        $nameShow = $this->trimToLength($nameShow, 40);
        $nameAlph = $this->trimToLength($this->nameNormalizer->toAlphabeticalName($nameShow), 40);
        $parts = explode(' ', $nameShow);
        $playerId = (int) $connection->fetchOne(
            'INSERT INTO player (name_show, name_alph, city, first_name, last_name, slug)
             VALUES (:nameShow, :nameAlph, :city, :firstName, :lastName, :slug)
             RETURNING id',
            [
                'nameShow' => $nameShow,
                'nameAlph' => $nameAlph,
                'city' => $this->trimToLength($city, 256),
                'firstName' => count($parts) === 2 ? $parts[0] : null,
                'lastName' => count($parts) === 2 ? $parts[1] : null,
                'slug' => (new AsciiSlugger('pl'))->slug($nameShow)->lower()->toString(),
            ],
        );

        $this->linkPlayerToOrganization($connection, $playerId, $organizationId);

        return [
            'playerId' => $playerId,
            'nameShow' => $nameShow,
            'nameAlph' => $nameAlph,
            'normalized' => $this->nameNormalizer->normalizeForMatch($nameShow),
            'isInOrganization' => true,
        ];
    }

    /**
     * @throws Exception
     */
    private function linkPlayerToOrganization(Connection $connection, int $playerId, int $organizationId): void
    {
        $connection->executeStatement(
            'INSERT INTO player_organization (player_id, organization_id)
             VALUES (:playerId, :organizationId)
             ON CONFLICT DO NOTHING',
            [
                'playerId' => $playerId,
                'organizationId' => $organizationId,
            ],
        );
    }

    private function trimToLength(string $value, int $limit): string
    {
        $value = trim($value);

        return mb_strlen($value) <= $limit ? $value : mb_substr($value, 0, $limit);
    }
}

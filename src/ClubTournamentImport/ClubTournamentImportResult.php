<?php

declare(strict_types=1);

namespace App\ClubTournamentImport;

final readonly class ClubTournamentImportResult
{
    /**
     * @param list<int> $createdPlayerIds
     * @param list<int> $linkedPlayerIds
     */
    public function __construct(
        public int $tournamentId,
        public int $playersCount,
        public int $gamesCount,
        public array $createdPlayerIds,
        public array $linkedPlayerIds,
        public int $rankingRowsCount = 0,
        public ?string $rankingWarning = null,
        public bool $isGp = false,
        public ?string $gpSeason = null,
    ) {
    }
}

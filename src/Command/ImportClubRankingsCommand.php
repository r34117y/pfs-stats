<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\ClubTournamentRankingCalculator;
use App\Service\DatasetVersionService;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:clubs:rankings:import', description: 'Calculate club ranking snapshots from local games for an explicit date range.')]
final class ImportClubRankingsCommand extends Command
{
    public function __construct(
        #[Autowire(service: 'doctrine.dbal.default_connection')]
        private readonly Connection $connection,
        private readonly ClubTournamentRankingCalculator $calculator,
        private readonly DatasetVersionService $datasetVersion,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('organization-id', InputArgument::REQUIRED)
            ->addOption('from', null, InputOption::VALUE_REQUIRED, 'First tournament date, YYYY-MM-DD (required).')
            ->addOption('to', null, InputOption::VALUE_REQUIRED, 'Last tournament date, YYYY-MM-DD (required).')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Calculate all rankings without database writes.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $org = filter_var($input->getArgument('organization-id'), FILTER_VALIDATE_INT);
        $from = $this->dateCode($input->getOption('from'));
        $to = $this->dateCode($input->getOption('to'));
        if (!$org || $org < 1 || $from === null || $to === null || $from > $to) {
            $io->error('Provide a positive organization id and a valid --from / --to date range.');
            return Command::INVALID;
        }
        try {
            $tournaments = $this->connection->fetchAllAssociative('SELECT id,dt,COALESCE(fullname,name) AS name FROM tournament WHERE organization_id=? AND dt BETWEEN ? AND ? ORDER BY dt,id', [$org, $from, $to]);
            if ($tournaments === []) {
                throw new \RuntimeException('No tournaments in the requested organization/date range.');
            }
            $inserted = $this->connection->transactional(function () use ($org, $tournaments, $input, $io): int {
                $this->connection->executeStatement('SELECT pg_advisory_xact_lock(73673, ?)', [$org]);
                $changed = 0;
                foreach ($tournaments as $tournament) {
                    $rows = $this->calculator->calculate($org, (int) $tournament['id']);
                    $io->writeln(sprintf('Calculated %s: %d ranking rows.', $tournament['name'], count($rows)));
                    if (!$input->getOption('dry-run')) {
                        $changed += (int) $this->calculator->store($org, (int) $tournament['id'], $rows);
                    }
                }
                return $changed;
            });

        } catch (\Throwable $exception) {
            $io->error('Could not calculate club rankings: '.$exception->getMessage());
            return Command::FAILURE;
        }
        if ($inserted > 0) {
            try {
                $this->datasetVersion->bumpVersion();
            } catch (\Throwable $exception) {
                $io->warning('Rankings are saved; cache publication failed. Run app:cache:refresh-after-import. '.$exception->getMessage());
            }
        }
        $io->success(sprintf('Processed %d snapshots, changed %d%s.', count($tournaments), $inserted, $input->getOption('dry-run') ? '; no database writes' : ''));
        return Command::SUCCESS;
    }

    private function dateCode(mixed $value): ?int
    {
        if (!is_string($value)) return null;
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? (int) $date->format('Ymd') : null;
    }
}

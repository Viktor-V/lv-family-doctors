<?php

declare(strict_types=1);

namespace App\Infrastructure\Delivery\Cli;

use App\Application\Import\ImportDownloadedFiles;
use App\Application\Import\ImportResult;
use App\Domain\Import\ImportVersion;
use App\Domain\Import\ImportVersionRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

#[AsCommand(
    name: 'app:import:parse',
    description: 'Parse staged VMNVD spreadsheets and activate their import versions.',
)]
final class ParseImportFilesCommand extends Command
{
    use RegionOption;

    public function __construct(
        private readonly ImportDownloadedFiles $importDownloadedFiles,
        private readonly ImportVersionRepository $versions,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('region', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Only process the given region; may be repeated.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $regions = $this->requestedRegions($input, $io);

        if ($regions === null) {
            return Command::INVALID;
        }

        $versions = $this->versions->findCandidates();

        if ($regions !== []) {
            $versions = array_values(array_filter(
                $versions,
                static fn (ImportVersion $version): bool => \in_array($version->region, $regions, true),
            ));
        }

        if ($versions === []) {
            $io->success('No pending import files.');

            return Command::SUCCESS;
        }

        $rows = [];
        $failed = false;

        foreach ($versions as $version) {
            try {
                $result = $this->importDownloadedFiles->import($version);
                $rows[] = $this->resultRow($result, 'imported');
            } catch (Throwable $exception) {
                $failed = true;
                $rows[] = [
                    $version->region->value,
                    'failed',
                    '',
                    '',
                    '',
                    '',
                    $exception->getMessage(),
                ];
            }
        }

        $io->table(
            ['Region', 'Status', 'Rows', 'Imported', 'Skipped', 'Warnings', 'Message'],
            $rows,
        );

        if ($failed) {
            $io->error('Some import files could not be parsed.');

            return Command::FAILURE;
        }

        $io->success('Import files parsed.');

        return Command::SUCCESS;
    }

    /**
     * @return array{0: string, 1: string, 2: int, 3: int, 4: int, 5: int, 6: string}
     */
    private function resultRow(ImportResult $result, string $status): array
    {
        return [
            $result->region->value,
            $status,
            $result->rowsTotal,
            $result->rowsImported,
            $result->rowsSkipped,
            \count($result->warnings),
            '',
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Infrastructure\Delivery\Cli;

use App\Application\Import\DownloadImportFiles;
use App\Application\Import\DownloadResult;
use App\Application\Import\DownloadStatus;
use App\Application\Import\ImportSource;
use App\Application\Import\ImportSourceProvider;
use App\Domain\Region;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;
use ValueError;

#[AsCommand(
    name: 'app:import:download',
    description: 'Download and stage the VMNVD family doctor spreadsheets.',
)]
final class DownloadImportFilesCommand extends Command
{
    public function __construct(
        private readonly DownloadImportFiles $downloadImportFiles,
        private readonly ImportSourceProvider $sourceProvider,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('region', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Only process the given region; may be repeated.')
            ->addOption('source-dir', null, InputOption::VALUE_REQUIRED, 'Read files from a local directory instead of downloading them.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $sources = $this->selectedSources($input, $io);

        if ($sources === null) {
            return Command::INVALID;
        }

        $results = $this->downloadImportFiles->download($sources);

        return $this->renderResults($io, $results);
    }

    /**
     * @return list<ImportSource>|null
     */
    private function selectedSources(InputInterface $input, SymfonyStyle $io): ?array
    {
        $requestedRegions = $this->requestedRegions($input, $io);

        if ($requestedRegions === null) {
            return null;
        }

        try {
            $sources = $this->sourceProvider->provide($this->sourceDir($input));
        } catch (Throwable $exception) {
            $io->error(\sprintf('Unable to discover import sources: %s', $exception->getMessage()));

            return null;
        }

        $selected = [];

        foreach ($sources as $source) {
            if ($requestedRegions === [] || \in_array($source->region, $requestedRegions, true)) {
                $selected[] = $source;
            }
        }

        if ($selected === []) {
            $io->error('No import sources selected.');

            return null;
        }

        return $selected;
    }

    /**
     * @return list<Region>|null
     */
    private function requestedRegions(InputInterface $input, SymfonyStyle $io): ?array
    {
        $regions = [];
        $values = $input->getOption('region');

        foreach (\is_array($values) ? $values : [] as $value) {
            if (!\is_string($value)) {
                continue;
            }

            try {
                $regions[] = Region::from($value);
            } catch (ValueError) {
                $io->error(\sprintf('Unknown region: %s', $value));

                return null;
            }
        }

        return $regions;
    }

    private function sourceDir(InputInterface $input): ?string
    {
        $sourceDir = $input->getOption('source-dir');

        return \is_string($sourceDir) && $sourceDir !== '' ? $sourceDir : null;
    }

    /**
     * @param list<DownloadResult> $results
     */
    private function renderResults(SymfonyStyle $io, array $results): int
    {
        $rows = [];
        $hasFailures = false;

        foreach ($results as $result) {
            $hasFailures = $hasFailures || $result->status === DownloadStatus::Failed;
            $rows[] = [
                $result->region->value,
                $result->status->value,
                $result->fileHash === null ? '' : substr($result->fileHash, 0, 12),
                $result->message ?? '',
            ];
        }

        $io->table(['Region', 'Status', 'Hash', 'Message'], $rows);

        if ($hasFailures) {
            $io->error('Some import files could not be downloaded or staged.');

            return Command::FAILURE;
        }

        $io->success('Import files are staged.');

        return Command::SUCCESS;
    }
}

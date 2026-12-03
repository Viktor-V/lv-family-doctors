<?php

declare(strict_types=1);

namespace App\Infrastructure\Delivery\Cli;

use App\Application\Geocoding\GeocodeAddresses;
use App\Application\Geocoding\GeocodeReport;
use App\Domain\Address\Address;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:geocode',
    description: 'Resolve coordinates for imported addresses using VZD and Photon.',
)]
final class GeocodeAddressesCommand extends Command
{
    public function __construct(private readonly GeocodeAddresses $geocodeAddresses)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('force', null, InputOption::VALUE_NONE, 'Geocode all addresses, including already mappable ones.')
            ->addOption('refresh', null, InputOption::VALUE_NONE, 'Download fresh VZD source files.')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Only process the first N addresses.')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Resolve coordinates without saving them.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $limit = $this->limit($input);

        if ($limit === false) {
            $io->error('The --limit option must be a positive integer.');

            return Command::INVALID;
        }

        $report = $this->geocodeAddresses->geocode(
            (bool) $input->getOption('force'),
            $limit,
            (bool) $input->getOption('dry-run'),
            (bool) $input->getOption('refresh'),
        );

        $this->renderSummary($io, $report);

        return Command::SUCCESS;
    }

    private function limit(InputInterface $input): int|false|null
    {
        $value = $input->getOption('limit');

        if ($value === null) {
            return null;
        }

        if (!\is_string($value) || preg_match('/^\d+$/', $value) !== 1 || (int) $value <= 0) {
            return false;
        }

        return (int) $value;
    }

    private function renderSummary(SymfonyStyle $io, GeocodeReport $report): void
    {
        if ($report->total === 0) {
            $io->success('No addresses need geocoding.');

            return;
        }

        $rows = [];

        foreach ($report->statusCounts as $status => $count) {
            $rows[] = [$status, $count];
        }

        $io->table(['Status', 'Addresses'], $rows);
        $io->text(\sprintf('Processed: %d%s', $report->total, $report->dryRun ? ' (dry run)' : ''));

        if ($report->failed !== []) {
            $io->warning(\sprintf('%d addresses could not be geocoded.', \count($report->failed)));
            $io->listing(array_map(
                static fn (Address $address): string => $address->rawAddress,
                \array_slice($report->failed, 0, 20),
            ));
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Application\Import;

use App\Application\TransactionManager;
use App\Domain\Address\Address;
use App\Domain\Address\AddressRepository;
use App\Domain\Address\GeocodeStatus;
use App\Domain\Import\ImportVersion;
use App\Domain\Import\ImportVersionActivator;
use App\Domain\Import\ImportVersionRepository;
use App\Domain\Practice\Practice;
use App\Domain\Practice\PracticeRepository;
use App\Domain\Region;
use RuntimeException;

final readonly class ImportDownloadedFiles
{
    public function __construct(
        private ImportVersionRepository $versions,
        private ImportVersionActivator $activator,
        private PracticeRepository $practices,
        private AddressRepository $addresses,
        private DoctorListReader $reader,
        private HoursNormalizer $hours,
        private ImportFileStorage $storage,
        private TransactionManager $transactions,
    ) {
    }

    public function import(ImportVersion $version): ImportResult
    {
        if ($version->id === null) {
            throw new RuntimeException('Only a saved import version can be parsed.');
        }

        if (!$this->storage->exists($version->region, $version->fileHash)) {
            throw new RuntimeException('The staged import file is missing.');
        }

        $rows = $this->reader->read($this->storage->path($version->region, $version->fileHash));

        $result = $this->transactions->transactional(fn (): ImportResult => $this->importRows($version, $rows));

        $this->storage->delete($version->region, $version->fileHash);

        return $result;
    }

    /**
     * @param list<DoctorRow> $rows
     */
    private function importRows(ImportVersion $version, array $rows): ImportResult
    {
        $versionId = $version->id;

        if ($versionId === null) {
            throw new RuntimeException('Only a saved import version can be parsed.');
        }

        $this->practices->deleteByVersionId($versionId);

        $addressCache = [];
        $warnings = [];
        $imported = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $doctorName = trim($row->doctorName);
            $addressText = trim((string) $row->address);

            if ($doctorName === '' || $addressText === '') {
                $warnings[] = ['row' => $row->rowNumber, 'message' => 'Doctor name or address is empty.'];
                ++$skipped;

                continue;
            }

            $counts = $this->patientCounts($row->patients);

            if ($counts['warning'] !== null) {
                $warnings[] = ['row' => $row->rowNumber, 'message' => $counts['warning']];
            }

            $address = $addressCache[$addressText] ?? $this->findOrCreateAddress($addressText, $version->region);
            $addressCache[$addressText] = $address;

            $this->practices->save(new Practice(
                null,
                $versionId,
                $address->id,
                $doctorName,
                $row->specialty,
                $row->institutionCode,
                $row->institutionName,
                $this->parsePhones($row->phones),
                $this->parseEmails($row->emails),
                $row->territory,
                $counts['total'],
                $counts['children'],
                $this->hours->schedule($row->practiceHours),
                $this->hours->schedule($row->receptionHours),
                $row->rawData,
            ));

            ++$imported;
        }

        $updated = $version->withResult(\count($rows), [
            'rows_total' => \count($rows),
            'rows_imported' => $imported,
            'rows_skipped' => $skipped,
            'warnings' => $warnings,
        ]);

        $this->versions->save($updated);
        $this->activator->activate($updated);

        return new ImportResult($version->region, \count($rows), $imported, $skipped, $warnings);
    }

    private function findOrCreateAddress(string $address, Region $region): Address
    {
        $existing = $this->addresses->findByNormalizedAddress($address);

        if ($existing instanceof Address) {
            return $existing;
        }

        return $this->addresses->save(new Address(
            null,
            $address,
            $address,
            $region,
            null,
            null,
            GeocodeStatus::Pending,
            null,
            null,
            null,
        ));
    }

    /**
     * @return array{total: ?int, children: ?int, warning: ?string}
     */
    private function patientCounts(?string $value): array
    {
        $value = trim((string) $value);

        if ($value === '' || preg_match('/^\s*(\d+)\s*\/\s*(\d+)\s*$/u', $value, $matches) !== 1) {
            return [
                'total' => null,
                'children' => null,
                'warning' => 'Patient count is missing or invalid.',
            ];
        }

        return [
            'total' => (int) $matches[1],
            'children' => (int) $matches[2],
            'warning' => null,
        ];
    }

    /**
     * @return list<string>
     */
    private function parsePhones(?string $value): array
    {
        $value = trim((string) $value);

        if ($value === '' || \in_array($value, ['–', '—', '-'], true)) {
            return [];
        }

        $parts = preg_split('/[;\n,]+/u', $value);

        if ($parts === false) {
            return [];
        }

        $phones = [];

        foreach ($parts as $part) {
            $phone = trim(preg_replace('/\s*\([^)]*\)\s*$/u', '', $part) ?? $part);

            if ($phone === '' || \in_array($phone, ['–', '—', '-'], true)) {
                continue;
            }

            if (!\in_array($phone, $phones, true)) {
                $phones[] = $phone;
            }
        }

        return $phones;
    }

    /**
     * @return list<string>
     */
    private function parseEmails(?string $value): array
    {
        $value = trim((string) $value);

        if ($value === '' || \in_array($value, ['–', '—', '-'], true)) {
            return [];
        }

        $matched = preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/iu', $value, $matches);

        if ($matched === false || $matched === 0) {
            return [];
        }

        $emails = [];
        $seen = [];

        foreach ($matches[0] as $email) {
            $key = strtolower($email);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $emails[] = $email;
        }

        return $emails;
    }
}

<?php

declare(strict_types=1);

namespace App\Infrastructure\Import;

use App\Application\Import\DoctorListReader;
use App\Application\Import\DoctorRow;
use App\Application\Import\HoursNormalizer;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;

final readonly class OpenSpoutDoctorListReader implements DoctorListReader
{
    public function read(string $path): array
    {
        $reader = new Reader(new Options(SHOULD_PRESERVE_EMPTY_ROWS: true));

        try {
            $reader->open($path);

            $sheetIterator = $reader->getSheetIterator();
            $sheetIterator->rewind();

            if (!$sheetIterator->valid()) {
                throw new RuntimeException('The import file does not contain any sheets.');
            }

            $rows = [];

            foreach ($sheetIterator->current()->getRowIterator() as $rowNumber => $row) {
                if (!\is_int($rowNumber)) {
                    throw new RuntimeException('Unexpected row index in the import file.');
                }

                $rows[$rowNumber] = $this->rowValues($row);
            }
        } finally {
            $reader->close();
        }

        return $this->readRows($rows);
    }

    /**
     * @param array<int, array<int, string>> $rows
     *
     * @return list<DoctorRow>
     */
    private function readRows(array $rows): array
    {
        $headerRow = $this->findHeaderRow($rows);
        $headers = array_map(
            $this->normalize(...),
            $rows[$headerRow] ?? [],
        );

        $doctorIndex = $this->headerIndex($headers, 'Ģimenes ārsta vārds, uzvārds');
        $codeIndex = $this->headerIndex($headers, 'Ārstniecības iestādes kods');
        $institutionIndex = $this->headerIndex($headers, 'Ārstniecības iestādes nosaukums');
        $specialtyIndex = $this->headerIndex($headers, 'Ārsta PVA specialitātes nosaukums');
        $addressIndex = $this->headerIndex($headers, 'Ārstniecības iestādes adrese');
        $territoryIndex = $this->headerIndex($headers, 'Pamatdarbības teritorija');
        $phoneIndex = $this->headerIndex($headers, 'Tālruņa numurs', true);
        $emailIndex = $this->headerIndex($headers, 'Elektroniskā pasta adrese', true);
        $patientIndex = $this->headerIndex($headers, 'Reģistrēto pacientu', true);
        $practiceHoursStart = $this->headerIndex($headers, 'Prakses darba laiks');
        $receptionHoursStart = $this->headerIndex($headers, 'Ģimenes ārsta pieņemšanas laiks');
        $this->assertDayHeaders($rows[$headerRow + 1] ?? [], $practiceHoursStart, $receptionHoursStart);

        $doctorRows = [];

        foreach ($rows as $rowNumber => $values) {
            if ($rowNumber <= $headerRow + 1) {
                continue;
            }

            $doctor = $this->value($values, $doctorIndex);
            $address = $this->value($values, $addressIndex);
            $institution = $this->value($values, $institutionIndex);

            if ($doctor === '' && $address === '' && $institution === '') {
                continue;
            }

            $doctorRows[] = new DoctorRow(
                $rowNumber,
                $doctor,
                $this->nullableValue($values, $codeIndex),
                $this->nullableValue($values, $institutionIndex),
                $this->nullableValue($values, $specialtyIndex),
                $this->nullableValue($values, $addressIndex),
                $this->nullableValue($values, $phoneIndex),
                $this->nullableValue($values, $emailIndex),
                $this->nullableValue($values, $territoryIndex),
                $this->nullableValue($values, $patientIndex),
                $this->hours($values, $practiceHoursStart),
                $this->hours($values, $receptionHoursStart),
                [
                    'row' => $rowNumber,
                    'values' => $this->rawValues($headers, $values),
                ],
            );
        }

        return $doctorRows;
    }

    /**
     * @param array<int, array<int, string>> $rows
     */
    private function findHeaderRow(array $rows): int
    {
        foreach ($rows as $rowNumber => $values) {
            if (trim($values[0] ?? '') === 'Teritoriālā nodaļa') {
                return $rowNumber;
            }
        }

        throw new RuntimeException('Unable to find the doctor list header row.');
    }

    /**
     * @param array<int, string> $dayRow
     */
    private function assertDayHeaders(array $dayRow, int $practiceStart, int $receptionStart): void
    {
        $labels = ['Pr', 'O', 'T', 'C', 'Pk', 'S', 'Sv'];

        foreach ($labels as $offset => $label) {
            if ($this->value($dayRow, $practiceStart + $offset) !== $label
                || $this->value($dayRow, $receptionStart + $offset) !== $label) {
                throw new RuntimeException('Unexpected weekday layout in the import file.');
            }
        }
    }

    /**
     * @param array<int, string> $values
     *
     * @return array<string, ?string>
     */
    private function hours(array $values, int $start): array
    {
        $hours = [];

        foreach (HoursNormalizer::DAYS as $offset => $day) {
            $hours[$day] = $this->nullableValue($values, $start + $offset);
        }

        return $hours;
    }

    /**
     * @param array<int, string> $headers
     */
    private function headerIndex(array $headers, string $needle, bool $contains = false): int
    {
        foreach ($headers as $index => $header) {
            if ($contains ? str_contains($header, $needle) : $header === $needle) {
                return $index;
            }
        }

        throw new RuntimeException(\sprintf('Missing expected column: %s', $needle));
    }

    /**
     * @param array<int, string> $values
     */
    private function value(array $values, int $index): string
    {
        return trim($values[$index] ?? '');
    }

    /**
     * @param array<int, string> $values
     */
    private function nullableValue(array $values, int $index): ?string
    {
        $value = $this->value($values, $index);

        return $value === '' ? null : $value;
    }

    /**
     * @param array<int, string> $headers
     * @param array<int, string> $values
     *
     * @return array<string, string>
     */
    private function rawValues(array $headers, array $values): array
    {
        $raw = [];
        $seen = [];

        foreach ($values as $index => $value) {
            if ($value === '') {
                continue;
            }

            $header = $headers[$index] ?? '';
            $key = $header === '' ? 'column_'.$index : $header;

            if (isset($seen[$key])) {
                ++$seen[$key];
                $key .= ' #'.$seen[$key];
            } else {
                $seen[$key] = 1;
            }

            $raw[$key] = $value;
        }

        return $raw;
    }

    /**
     * @return array<int, string>
     */
    private function rowValues(Row $row): array
    {
        $values = [];

        foreach ($row->cells as $index => $cell) {
            $values[$index] = OpenSpoutCellValue::convert($cell->getValue());
        }

        return $values;
    }

    private function normalize(string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $value)) ?? $value);
    }
}

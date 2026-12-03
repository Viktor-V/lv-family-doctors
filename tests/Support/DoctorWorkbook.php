<?php

declare(strict_types=1);

namespace App\Tests\Support;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

final class DoctorWorkbook
{
    private function __construct()
    {
    }

    public static function write(string $path, bool $riga = false): void
    {
        $patientIndex = $riga ? 14 : 13;
        $practiceStart = $riga ? 15 : 14;
        $receptionStart = $riga ? 22 : 21;
        $width = $receptionStart + 7;

        $headers = array_fill(0, $receptionStart + 1, '');
        $headers[0] = 'Teritoriālā nodaļa';
        $headers[1] = 'Ārstniecības iestādes kods';
        $headers[2] = 'Ārstniecības iestādes nosaukums';
        $headers[3] = 'Ģimenes ārsta vārds, uzvārds';
        $headers[4] = 'Vakcinācijas pakalpojumi tiek nodrošināti';
        $headers[5] = 'Ārsta PVA specialitātes kods';
        $headers[6] = 'Ārsta PVA specialitātes nosaukums';
        $headers[7] = 'Ārsta otras PVA specialitātes kods';
        $headers[8] = 'Ārsta otras PVA specialitātes nosaukums';
        $headers[9] = 'Ārstniecības iestādes adrese';
        $headers[10] = 'Tālruņa numurs, kas iesniegts NVD publicēšanai mājaslapā';
        $headers[11] = 'Elektroniskā pasta adrese saziņai ar pacientiem, ja iestāde tādu ir norādījusi';
        $headers[12] = 'Pamatdarbības teritorija';

        if ($riga) {
            $headers[13] = 'Pamatdarbības teritorija';
        }

        $headers[$patientIndex] = 'Reģistrēto pacientu skaits/t.sk. bērni';
        $headers[$practiceStart] = 'Prakses darba laiks';
        $headers[$receptionStart] = 'Ģimenes ārsta pieņemšanas laiks';

        $days = ['Pr', 'O', 'T', 'C', 'Pk', 'S', 'Sv'];
        $dayRow = array_fill(0, $width, '');

        foreach ($days as $offset => $day) {
            $dayRow[$practiceStart + $offset] = $day;
            $dayRow[$receptionStart + $offset] = $day;
        }

        $rows = [
            ['Ģimenes ārstu saraksts'],
            [''],
            ['Paskaidrojums'],
            ['Paskaidrojums'],
            ['Paskaidrojums'],
            $headers,
            $dayRow,
            self::dataRow('Anna Bērziņa', 'Address 1', '123; 456', 'a@example.com b@example.com', '100/5', $riga, $width, $practiceStart, $receptionStart, $patientIndex),
            self::dataRow('Jānis Kalniņš', 'Address 2', '', '', '', $riga, $width, $practiceStart, $receptionStart, $patientIndex),
        ];

        $writer = new Writer();
        $writer->openToFile($path);

        foreach ($rows as $values) {
            $writer->addRow(Row::fromValues($values));
        }

        $writer->close();
    }

    /**
     * @return array<int, string>
     */
    private static function dataRow(
        string $doctor,
        string $address,
        string $phones,
        string $emails,
        string $patients,
        bool $riga,
        int $width,
        int $practiceStart,
        int $receptionStart,
        int $patientIndex,
    ): array {
        $row = array_fill(0, $width, '');
        $row[0] = $riga ? 'Rīga' : 'Kurzeme';
        $row[1] = '12345';
        $row[2] = 'Test practice';
        $row[3] = $doctor;
        $row[4] = 'Jā';
        $row[5] = 'P02';
        $row[6] = 'ģimenes (vispārējās prakses) ārsts';
        $row[7] = 'P15';
        $row[8] = 'pediatrs';
        $row[9] = $address;
        $row[10] = $phones;
        $row[11] = $emails;
        $row[12] = 'Test territory';

        if ($riga) {
            $row[13] = '10-AB; 10-C';
        }

        $row[$patientIndex] = $patients;

        for ($offset = 0; $offset < 7; ++$offset) {
            $row[$practiceStart + $offset] = '8-16';
            $row[$receptionStart + $offset] = '9-13';
        }

        return $row;
    }
}

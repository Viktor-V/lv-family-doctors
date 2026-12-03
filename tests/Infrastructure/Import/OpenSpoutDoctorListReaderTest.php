<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Import;

use App\Infrastructure\Import\OpenSpoutDoctorListReader;
use App\Tests\Support\DoctorWorkbook;
use App\Tests\Support\TemporaryDirectory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class OpenSpoutDoctorListReaderTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = TemporaryDirectory::create('doctor-workbook-');
    }

    protected function tearDown(): void
    {
        TemporaryDirectory::remove($this->directory);
    }

    #[Test]
    public function itReadsTheStandardRegionalLayout(): void
    {
        $path = $this->directory.'/kurzeme.xlsx';
        DoctorWorkbook::write($path);

        $rows = new OpenSpoutDoctorListReader()->read($path);

        self::assertCount(2, $rows);
        self::assertSame(8, $rows[0]->rowNumber);
        self::assertSame('Anna Bērziņa', $rows[0]->doctorName);
        self::assertSame('12345', $rows[0]->institutionCode);
        self::assertSame('Test practice', $rows[0]->institutionName);
        self::assertSame('ģimenes (vispārējās prakses) ārsts', $rows[0]->specialty);
        self::assertSame('Address 1', $rows[0]->address);
        self::assertSame('123; 456', $rows[0]->phones);
        self::assertSame('a@example.com b@example.com', $rows[0]->emails);
        self::assertSame('Test territory', $rows[0]->territory);
        self::assertSame('100/5', $rows[0]->patients);
        self::assertSame('8-16', $rows[0]->rawData['values']['Prakses darba laiks'] ?? null);
        self::assertSame('8-16', $rows[0]->practiceHours['mon']);
        self::assertSame('8-16', $rows[0]->practiceHours['sun']);
        self::assertSame('9-13', $rows[0]->receptionHours['mon']);
        self::assertSame('9-13', $rows[0]->receptionHours['sun']);
        self::assertNull($rows[1]->patients);
    }

    #[Test]
    public function itReadsTheRigaLayoutWithTheExtraTerritoryColumn(): void
    {
        $path = $this->directory.'/riga.xlsx';
        DoctorWorkbook::write($path, true);

        $rows = new OpenSpoutDoctorListReader()->read($path);

        self::assertCount(2, $rows);
        self::assertSame('Anna Bērziņa', $rows[0]->doctorName);
        self::assertSame('100/5', $rows[0]->patients);
        self::assertSame('10-AB; 10-C', $rows[0]->rawData['values']['Pamatdarbības teritorija #2'] ?? null);
    }
}

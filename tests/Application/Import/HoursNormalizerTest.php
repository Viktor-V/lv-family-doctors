<?php

declare(strict_types=1);

namespace App\Tests\Application\Import;

use App\Application\Import\HoursNormalizer;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class HoursNormalizerTest extends TestCase
{
    private HoursNormalizer $normalizer;

    protected function setUp(): void
    {
        $this->normalizer = new HoursNormalizer();
    }

    #[Test]
    public function itNormalizesAnHourRange(): void
    {
        self::assertSame('08:00–16:00', $this->normalizer->normalize('8-16'));
        self::assertSame('08:00–16:00', $this->normalizer->normalize(' 8 — 16 '));
    }

    #[Test]
    public function itNormalizesMinutes(): void
    {
        self::assertSame('08:15–16:15', $this->normalizer->normalize('8.15—16.15'));
        self::assertSame('14:30–17:00', $this->normalizer->normalize('14:30-17.00'));
    }

    #[Test]
    public function itNormalizesSeveralRanges(): void
    {
        self::assertSame('09:00–11:00; 14:00–19:00', $this->normalizer->normalize('9-11; 14-19'));
    }

    #[Test]
    public function itNormalizesRangesSeparatedBySpacesOrCommas(): void
    {
        self::assertSame('08:00–13:00; 15:00–19:00', $this->normalizer->normalize('08:00–13:00 15:00–19:00'));
        self::assertSame('11:00–13:00; 15:00–19:00', $this->normalizer->normalize('11-13, 15-19'));
        self::assertSame(
            '08:00–12:00*; 14:00–18:00**',
            $this->normalizer->normalize('08:00–12:00* 14:00–18:00**'),
        );
    }

    #[Test]
    public function itTreatsDashesAndPracticeMarkersAsClosed(): void
    {
        self::assertNull($this->normalizer->normalize(''));
        self::assertNull($this->normalizer->normalize('–'));
        self::assertNull($this->normalizer->normalize('—'));
        self::assertNull($this->normalizer->normalize('-'));
        self::assertNull($this->normalizer->normalize('_'));
        self::assertNull($this->normalizer->normalize('2.prakses vieta'));
    }

    #[Test]
    public function itKeepsFreeTextAsIs(): void
    {
        self::assertSame(
            '10:00–12:00 (2x mēnesī katru otro ceturtdienu)',
            $this->normalizer->normalize('10–12 (2x mēnesī katru otro ceturtdienu)'),
        );
    }

    #[Test]
    public function itBuildsAWeeklySchedule(): void
    {
        $schedule = $this->normalizer->schedule([
            'mon' => '8-16',
            'tue' => '8-16',
            'wed' => '8-16',
            'thu' => '8-16',
            'fri' => '8-16',
            'sat' => '–',
            'sun' => null,
        ]);

        self::assertSame([
            'mon' => '08:00–16:00',
            'tue' => '08:00–16:00',
            'wed' => '08:00–16:00',
            'thu' => '08:00–16:00',
            'fri' => '08:00–16:00',
            'sat' => null,
            'sun' => null,
        ], $schedule);
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Domain\Import;

use App\Domain\Import\ImportVersion;
use App\Domain\Import\ImportVersionStatus;
use App\Domain\Region;
use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ImportVersionTest extends TestCase
{
    #[Test]
    public function itActivatesACandidateVersion(): void
    {
        $candidate = $this->createVersion(ImportVersionStatus::Candidate);

        $active = $candidate->activate();

        self::assertSame($candidate->id, $active->id);
        self::assertSame(ImportVersionStatus::Active, $active->status);
        self::assertSame(ImportVersionStatus::Candidate, $candidate->status);
    }

    #[Test]
    public function itKeepsAnActiveVersionActive(): void
    {
        $active = $this->createVersion(ImportVersionStatus::Active);

        self::assertSame($active, $active->activate());
    }

    #[Test]
    #[DataProvider('nonCandidateStatuses')]
    public function itCannotActivateANonCandidateVersion(ImportVersionStatus $status): void
    {
        $this->expectException(DomainException::class);

        $this->createVersion($status)->activate();
    }

    /**
     * @return iterable<string, array{ImportVersionStatus}>
     */
    public static function nonCandidateStatuses(): iterable
    {
        yield 'superseded' => [ImportVersionStatus::Superseded];
        yield 'rejected' => [ImportVersionStatus::Rejected];
    }

    #[Test]
    public function itSupersedesAnActiveVersion(): void
    {
        $active = $this->createVersion(ImportVersionStatus::Active);

        $superseded = $active->markSuperseded();

        self::assertSame(ImportVersionStatus::Superseded, $superseded->status);
        self::assertSame(ImportVersionStatus::Active, $active->status);
    }

    #[Test]
    public function itKeepsASupersededVersionSuperseded(): void
    {
        $superseded = $this->createVersion(ImportVersionStatus::Superseded);

        self::assertSame($superseded, $superseded->markSuperseded());
    }

    #[Test]
    #[DataProvider('nonActiveStatuses')]
    public function itCannotSupersedeANonActiveVersion(ImportVersionStatus $status): void
    {
        $this->expectException(DomainException::class);

        $this->createVersion($status)->markSuperseded();
    }

    /**
     * @return iterable<string, array{ImportVersionStatus}>
     */
    public static function nonActiveStatuses(): iterable
    {
        yield 'candidate' => [ImportVersionStatus::Candidate];
        yield 'rejected' => [ImportVersionStatus::Rejected];
    }

    #[Test]
    public function itReopensAnActiveVersionAsCandidate(): void
    {
        $active = $this->createVersion(ImportVersionStatus::Active);

        $reopened = $active->reopen();

        self::assertSame(ImportVersionStatus::Candidate, $reopened->status);
        self::assertSame(ImportVersionStatus::Active, $active->status);
    }

    #[Test]
    public function itKeepsACandidateVersionAsCandidate(): void
    {
        $candidate = $this->createVersion(ImportVersionStatus::Candidate);

        self::assertSame($candidate, $candidate->reopen());
    }

    #[Test]
    public function itRejectsACandidateVersion(): void
    {
        $candidate = $this->createVersion(ImportVersionStatus::Candidate);

        $rejected = $candidate->reject();

        self::assertSame(ImportVersionStatus::Rejected, $rejected->status);
        self::assertSame(ImportVersionStatus::Candidate, $candidate->status);
    }

    #[Test]
    public function itKeepsARejectedVersionRejected(): void
    {
        $rejected = $this->createVersion(ImportVersionStatus::Rejected);

        self::assertSame($rejected, $rejected->reject());
    }

    #[Test]
    #[DataProvider('nonCandidateStatusesForReject')]
    public function itCannotRejectANonCandidateVersion(ImportVersionStatus $status): void
    {
        $this->expectException(DomainException::class);

        $this->createVersion($status)->reject();
    }

    /**
     * @return iterable<string, array{ImportVersionStatus}>
     */
    public static function nonCandidateStatusesForReject(): iterable
    {
        yield 'active' => [ImportVersionStatus::Active];
        yield 'superseded' => [ImportVersionStatus::Superseded];
    }

    private function createVersion(ImportVersionStatus $status): ImportVersion
    {
        return new ImportVersion(
            null,
            Region::Riga,
            'riga.xlsx',
            str_repeat('a', 64),
            new DateTimeImmutable('2026-12-02 10:00:00'),
            null,
            $status,
            12,
            ['warnings' => 1],
        );
    }
}

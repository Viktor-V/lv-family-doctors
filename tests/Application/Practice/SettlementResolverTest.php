<?php

declare(strict_types=1);

namespace App\Tests\Application\Practice;

use App\Application\Practice\SettlementResolver;
use App\Domain\Region;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SettlementResolverTest extends TestCase
{
    private SettlementResolver $resolver;

    protected function setUp(): void
    {
        $this->resolver = new SettlementResolver();
    }

    #[Test]
    public function itUsesTheTerritoryForRiga(): void
    {
        self::assertSame(
            'Centra rajons',
            $this->resolver->label(Region::Riga, 'Bruņinieku iela 5, Rīga, LV-1001', 'Centra rajons'),
        );
    }

    #[Test]
    public function itExtractsTheSettlementFromAnAddress(): void
    {
        self::assertSame(
            'Skrunda',
            $this->resolver->resolve('Kuldīgas iela 2, Skrunda, Kuldīgas novads, LV–3326', null),
        );
    }

    #[Test]
    public function itKeepsAParishWhenThereIsNoCity(): void
    {
        self::assertSame(
            'Liepas pagasts',
            $this->resolver->resolve('Doktorāts, Liepas pagasts, Cēsu novads, LV-4131', null),
        );
    }

    #[Test]
    public function itSkipsAnAbbreviatedMunicipality(): void
    {
        self::assertSame(
            'Naujenes pag.',
            $this->resolver->resolve('Vienības iela 5-17, Lociki, Naujenes pag., Augšdaugavas nov., LV-5458', null),
        );
    }

    #[Test]
    public function itFallsBackToTheTerritory(): void
    {
        self::assertSame(
            'Test territory',
            $this->resolver->resolve('Nezināma iela 1', 'Test territory'),
        );
    }
}

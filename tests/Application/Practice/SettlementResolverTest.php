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
    public function itBuildsTheRigaTitleAndSubtitle(): void
    {
        $address = 'Bruņinieku iela 5, Rīga, LV-1001';

        self::assertSame('Rīga', $this->resolver->title($address, 'Centra rajons'));
        self::assertSame('Centra rajons', $this->resolver->subtitle(Region::Riga, $address, 'Centra rajons'));
    }

    #[Test]
    public function itBuildsTheJurmalaTitleAndSubtitle(): void
    {
        $address = 'Raiņa iela 98A, Jūrmala, LV-2016';

        self::assertSame('Jūrmala', $this->resolver->title($address, 'Kauguri'));
        self::assertSame('Kauguri', $this->resolver->subtitle(Region::Riga, $address, 'Kauguri'));
    }

    #[Test]
    public function itExtractsTheSettlementFromAnAddress(): void
    {
        self::assertSame(
            'Skrunda',
            $this->resolver->settlement('Kuldīgas iela 2, Skrunda, Kuldīgas novads, LV–3326'),
        );
    }

    #[Test]
    public function itKeepsAParishWhenThereIsNoCity(): void
    {
        self::assertSame(
            'Liepas pagasts',
            $this->resolver->settlement('Doktorāts, Liepas pagasts, Cēsu novads, LV-4131'),
        );
    }

    #[Test]
    public function itSkipsAnAbbreviatedMunicipality(): void
    {
        $address = 'Vienības iela 5-17, Lociki, Naujenes pag., Augšdaugavas nov., LV-5458';

        self::assertSame('Naujenes pag.', $this->resolver->settlement($address));
        self::assertSame('Augšdaugavas novads', $this->resolver->municipality($address));
    }

    #[Test]
    public function itFallsBackToTheTerritory(): void
    {
        self::assertSame(
            'Test territory',
            $this->resolver->title('Nezināma iela 1', 'Test territory'),
        );
    }
}

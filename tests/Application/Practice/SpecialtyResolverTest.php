<?php

declare(strict_types=1);

namespace App\Tests\Application\Practice;

use App\Application\Practice\SpecialtyResolver;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SpecialtyResolverTest extends TestCase
{
    private SpecialtyResolver $resolver;

    protected function setUp(): void
    {
        $this->resolver = new SpecialtyResolver();
    }

    #[Test]
    public function itNormalizesFamilyDoctorNames(): void
    {
        self::assertSame('family', $this->resolver->key('ģimenes (vispārējās prakses) ārsts'));
        self::assertSame('family', $this->resolver->key('Ģimenes ārsts'));
    }

    #[Test]
    public function itNormalizesOtherSpecialties(): void
    {
        self::assertSame('pediatrician', $this->resolver->key('pediatrs'));
        self::assertSame('internist', $this->resolver->key('Internists'));
        self::assertNull($this->resolver->key('unknown specialty'));
        self::assertNull($this->resolver->key(null));
    }
}

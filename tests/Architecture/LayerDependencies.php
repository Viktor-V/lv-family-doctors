<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class LayerDependencies
{
    public function testDomainDependsOnlyOnItselfAndPhpBuiltIns(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Domain'))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::AllOf(
                Selector::Not(Selector::inNamespace('App\Domain')),
                Selector::Not(Selector::isStandardClass()),
            ))
            ->because('the domain model may only depend on itself and PHP built-ins');
    }

    public function testApplicationDependsOnlyOnDomainAndPhpBuiltIns(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Application'))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::AllOf(
                Selector::Not(Selector::inNamespace('App\Application')),
                Selector::Not(Selector::inNamespace('App\Domain')),
                Selector::Not(Selector::isStandardClass()),
            ))
            ->because('application services may only depend on themselves, the domain and PHP built-ins');
    }

    public function testDomainClassesAreFinal(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::AllOf(
                Selector::inNamespace('App\Domain'),
                Selector::Not(Selector::isInterface()),
                Selector::Not(Selector::isEnum()),
                Selector::Not(Selector::isTrait()),
            ))
            ->should()
            ->beFinal()
            ->because('domain classes must be final');
    }

    public function testDomainClassesAreReadonly(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::AllOf(
                Selector::inNamespace('App\Domain'),
                Selector::Not(Selector::isInterface()),
                Selector::Not(Selector::isEnum()),
                Selector::Not(Selector::isTrait()),
            ))
            ->should()
            ->beReadonly()
            ->because('domain classes must be readonly');
    }

    public function testPersistenceDoesNotDependOnDeliveryFixturesMigrationsOrTests(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Infrastructure\Persistence'))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::AnyOf(
                Selector::inNamespace('App\Infrastructure\Delivery'),
                Selector::inNamespace('App\Data'),
                Selector::inNamespace('App\Migrations'),
                Selector::inNamespace('App\Tests'),
            ))
            ->because('persistence must not depend on delivery adapters, fixtures, migrations or tests');
    }

    /**
     * Controllers and commands are inbound adapters themselves. They may use
     * infrastructure services, but must not bypass application/domain ports
     * to access persistence directly.
     */
    public function testDeliveryDoesNotDependOnPersistenceOrDoctrine(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::AnyOf(
                Selector::inNamespace('App\Infrastructure\Delivery\Http'),
                Selector::inNamespace('App\Infrastructure\Delivery\Cli'),
            ))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::AnyOf(
                Selector::inNamespace('App\Infrastructure\Persistence'),
                Selector::inNamespace('Doctrine\DBAL'),
                Selector::inNamespace('Doctrine\Migrations'),
                Selector::inNamespace('Doctrine\ORM'),
            ))
            ->because('delivery adapters must use application services instead of persistence adapters or the database');
    }

    public function testProductionCodeDoesNotDependOnTests(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::AnyOf(
                Selector::inNamespace('App\Domain'),
                Selector::inNamespace('App\Application'),
                Selector::inNamespace('App\Infrastructure'),
                Selector::inNamespace('App\Data'),
                Selector::inNamespace('App\Migrations'),
            ))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::inNamespace('App\Tests'))
            ->because('production code must not depend on tests');
    }

    public function testMigrationsDoNotDependOnApplicationCode(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Migrations'))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::AnyOf(
                Selector::inNamespace('App\Application'),
                Selector::inNamespace('App\Data'),
                Selector::inNamespace('App\Domain'),
                Selector::inNamespace('App\Infrastructure'),
                Selector::inNamespace('App\Tests'),
            ))
            ->because('migrations must stay independent of application code');
    }
}

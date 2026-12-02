<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Selector\SelectorInterface;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class LayerDependencies
{
    public function testDomainDoesNotDependOnOuterLayers(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Domain'))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::AnyOf(
                Selector::inNamespace('App\Application'),
                Selector::inNamespace('App\Infrastructure'),
                $this->vendorClasses(),
            ))
            ->because('the domain model must not depend on application, infrastructure or vendor code');
    }

    public function testApplicationDoesNotDependOnOuterLayers(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Application'))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::AnyOf(
                Selector::inNamespace('App\Infrastructure'),
                $this->vendorClasses(),
            ))
            ->because('application services must not depend on infrastructure or vendor code');
    }

    private function vendorClasses(): SelectorInterface
    {
        return Selector::AllOf(
            Selector::Not(Selector::inNamespace('App')),
            Selector::Not(Selector::isStandardClass()),
        );
    }
}

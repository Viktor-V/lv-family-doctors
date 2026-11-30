<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class LayerDependenciesTest
{
    public function testControllersDoNotDependOnCommands(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Controller'))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::inNamespace('App\Command'))
            ->because('controllers and console commands are separate entry points');
    }

    public function testCommandsDoNotDependOnControllers(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Command'))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::inNamespace('App\Controller'))
            ->because('console commands must not depend on HTTP controllers');
    }

    public function testDataLayerDoesNotDependOnGeocoding(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Data'))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::inNamespace('App\Geocoding'))
            ->because('importing and geocoding are separate steps');
    }
}

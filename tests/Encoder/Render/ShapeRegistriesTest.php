<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Generator;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\Encoder\Render\Eyes;
use DefectiveCode\QrCode\Encoder\Render\Modules;
use DefectiveCode\QrCode\Encoder\Render\StarModule;
use DefectiveCode\QrCode\Encoder\Render\RoundedFrame;
use DefectiveCode\QrCode\Encoder\Render\DiamondModule;

class ShapeRegistriesTest extends TestCase
{
    public function testItRegistersAModuleShapeUnderALowercasedName(): void
    {
        Modules::register('Rounded-Inner', StarModule::class);

        $this->assertSame(StarModule::class, Config::current()->modules['rounded-inner']);
        $this->assertSame((string) (new Generator)->style(new StarModule)->generate('x'), (string) (new Generator)->style('rounded-inner')->generate('x'));
    }

    public function testARegisteredNameOverridesABuiltIn(): void
    {
        $eye = new Eye(new RoundedFrame);

        Modules::register('dot', DiamondModule::class);
        Eyes::register('Circle', $eye);

        $this->assertSame([DiamondModule::class, $eye], [Modules::named('DOT'), Eyes::named('circle')]);
        $this->assertSame((string) (new Generator)->style(new DiamondModule)->eye($eye)->generate('x'), (string) (new Generator)->style('dot')->eye('circle')->generate('x'));
    }

    public function testItListsRegisteredNamesWhenANameIsUnknown(): void
    {
        Eyes::register('leafy', new Eye(new RoundedFrame));

        $this->expectExceptionMessage('$style must be square, circle or leafy. star is not a valid eye style.');

        (new Generator)->eye('star');
    }
}

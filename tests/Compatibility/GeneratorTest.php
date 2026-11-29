<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Compatibility;

use BadMethodCallException;
use InvalidArgumentException;
use Illuminate\Support\HtmlString;
use DefectiveCode\QrCode\Generator;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;

#[Group('compatibility')]
class GeneratorTest extends CompatibilityTestCase
{
    public function testChainingIsPossible(): void
    {
        $this->assertInstanceOf(Generator::class, (new Generator)->size(100));
        $this->assertInstanceOf(Generator::class, (new Generator)->format('eps'));
        $this->assertInstanceOf(Generator::class, (new Generator)->color(255, 255, 255));
        $this->assertInstanceOf(Generator::class, (new Generator)->backgroundColor(255, 255, 255));
        $this->assertInstanceOf(Generator::class, (new Generator)->eyeColor(0, 255, 255, 255, 0, 0, 0));
        $this->assertInstanceOf(Generator::class, (new Generator)->gradient(255, 255, 255, 0, 0, 0, 'vertical'));
        $this->assertInstanceOf(Generator::class, (new Generator)->eye('circle'));
        $this->assertInstanceOf(Generator::class, (new Generator)->style('round'));
        $this->assertInstanceOf(Generator::class, (new Generator)->encoding('UTF-8'));
        $this->assertInstanceOf(Generator::class, (new Generator)->errorCorrection('H'));
        $this->assertInstanceOf(Generator::class, (new Generator)->margin(2));
    }

    public function testAnExceptionIsThrownIfAnUnsupportedFormatIsUsed(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Generator)->format('foo');
    }

    public function testEyeColorThrowsExceptionWithNumberGreaterThan2(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Generator)->eyeColor(3, 0, 0, 0, 255, 255, 255);
    }

    public function testEyeColorThrowsExceptionWithNegativeNumber(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Generator)->eyeColor(-1, 0, 0, 0, 255, 255, 255);
    }

    public function testInvalidEyeThrowsAnException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Generator)->eye('foo');
    }

    public function testAnExceptionIsThrownForAnInvalidStyle(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Generator)->style('foo');
    }

    public function testAnExceptionIsThrownForANumberOver1(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Generator)->style('round', 1.1);
    }

    public function testAnExceptionIsThrownForANumberUnder0(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Generator)->style('round', -.1);
    }

    public function testAnExceptionIsThrownFor1(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Generator)->style('round', 1);
    }

    public function testItCallsAValidDynamicMethodAndGeneratesAQrcode(): void
    {
        $svg = (string) file_get_contents(__DIR__.'/Fixtures/btc.svg');
        /** @phpstan-ignore method.notFound */
        $result = (new Generator)->btc('1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa');
        $this->assertEquals($svg, $result);

        $matrix = Encoders::make()->encode('bitcoin:1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa?', new EncodeOptions(errorCorrection: ErrorCorrection::Low));
        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), SvgPath::rasterize(collect(SvgPath::all($svg)), 0, $matrix->size));
    }

    public function testItThrowsAnExceptionIfDatatypeIsNotFound(): void
    {
        $this->expectException(BadMethodCallException::class);
        /** @phpstan-ignore method.notFound */
        (new Generator)->notReal('fooBar');
    }

    public function testGeneratorCanReturnIlluminateSupportHtmlstring(): void
    {
        $this->assertInstanceOf(HtmlString::class, (new Generator)->generate('fooBar'));
    }
}

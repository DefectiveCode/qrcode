<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Compatibility;

use Closure;
use BadMethodCallException;
use InvalidArgumentException;
use DefectiveCode\QrCode\Config;
use Illuminate\Support\HtmlString;
use DefectiveCode\QrCode\Generator;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Decoder\Decoders;
use DefectiveCode\QrCode\Shared\Image\Bitmap;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;

#[Group('compatibility')]
class GeneratorTest extends CompatibilityTestCase
{
    protected static function read(string $svg, bool $evenOdd = false): string
    {
        $grid = explode("\n", SvgPath::rasterize(collect(SvgPath::all($svg)), 0, 29, $evenOdd));
        $image = imagecreatetruecolor(296, 296);
        imagefill($image, 0, 0, 0xFFFFFF);

        foreach ($grid as $y => $row) {
            foreach (str_split($row) as $x => $module) {
                imagefilledrectangle($image, $x * 8 + 32, $y * 8 + 32, $x * 8 + 39, $y * 8 + 39, $module === '#' ? 0x000000 : 0xFFFFFF);
            }
        }

        return Decoders::make()->read(Bitmap::png($image))->text;
    }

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
        $result = (new Generator)->__call('btc', ['1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa']);
        $this->assertEquals($svg, $result);

        $legacy = (string) file_get_contents(__DIR__.'/Fixtures/btc-4x.svg');
        $expected = 'bitcoin:1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa?';

        $this->assertSame([$expected, $expected], [self::read($legacy, true), self::read((string) $result)]);
    }

    public function testABitcoinCodeCarriesItsMarkByDefault(): void
    {
        Config::use(Config::current()->with(typeLogos: true));

        $svg = (string) (new Generator)->__call('btc', ['1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa']);

        $this->assertStringContainsString('viewBox="0 0 37 37"', $svg);
        $this->assertStringContainsString('<image ', $svg);
    }

    /**
     * @param  Closure(Generator): Generator  $chain
     */
    #[DataProvider('setters')]
    public function testEachSetterChangesTheOutput(Closure $chain, string $expected): void
    {
        $this->assertStringContainsString($expected, (string) $chain(new Generator)->generate('fooBar'));
    }

    /**
     * @return array<string, array{Closure(Generator): Generator, string}>
     */
    public static function setters(): array
    {
        return [
            'size' => [fn (Generator $generator) => $generator->size(250), 'width="250" height="250"'],
            'format' => [fn (Generator $generator) => $generator->format('eps'), '%!PS-Adobe-3.0 EPSF-3.0'],
            'margin' => [fn (Generator $generator) => $generator->margin(2), 'viewBox="0 0 25 25"'],
            'color' => [fn (Generator $generator) => $generator->color(50, 75, 100), 'fill="#324b64" fill-opacity="1"'],
            'color with alpha' => [fn (Generator $generator) => $generator->color(50, 75, 100, 90), 'fill="#324b64" fill-opacity="0.902"'],
            'background color' => [fn (Generator $generator) => $generator->backgroundColor(250, 250, 200), 'fill="#fafac8"'],
            'eye color' => [fn (Generator $generator) => $generator->eyeColor(0, 200, 0, 0, 0, 0, 150), 'fill="#c80000"'],
            'gradient' => [fn (Generator $generator) => $generator->gradient(0, 0, 0, 0, 0, 150, 'vertical'), '<linearGradient'],
            'circle eye' => [fn (Generator $generator) => $generator->eye('circle'), 'C'],
            'dot style' => [fn (Generator $generator) => $generator->style('dot', .1), 'C'],
        ];
    }

    /**
     * @param  Closure(Generator): mixed  $call
     */
    #[DataProvider('calls')]
    public function testADataTypeCallEncodesItsPayload(Closure $call, string $payload): void
    {
        $this->assertEquals((new Generator)->generate($payload), $call(new Generator));
    }

    /**
     * @return array<string, array{Closure(Generator): mixed, string}>
     */
    public static function calls(): array
    {
        return [
            'phone number' => [fn (Generator $generator) => $generator->phoneNumber('555-555-5555'), 'tel:555-555-5555'],
            'geo' => [fn (Generator $generator) => $generator->geo(10.5, -20.25), 'geo:10.5,-20.25'],
        ];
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

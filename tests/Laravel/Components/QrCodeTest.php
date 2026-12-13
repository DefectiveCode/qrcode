<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Laravel\Components;

use Closure;
use Illuminate\Support\Str;
use DefectiveCode\QrCode\Generator;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Encoder\Render\Modules;
use DefectiveCode\QrCode\Tests\Laravel\TestCase;
use DefectiveCode\QrCode\Encoder\Render\LeafModule;
use DefectiveCode\QrCode\Encoder\Render\StarModule;

class QrCodeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        file_put_contents(base_path().'/logo.png', Raster::picture('logo'));
    }

    protected function tearDown(): void
    {
        unlink(base_path().'/logo.png');

        parent::tearDown();
    }

    public function testItRendersInlineSvgWithThePassedAttributes(): void
    {
        $this->assertSame(
            Str::replaceFirst('<svg', '<svg role="img" aria-label="QR code" class="w-8" style="width:100%;"', (string) (new Generator)->generate('x')),
            trim(Blade::render('<x-qrcode data="x" class="w-8" style="width:100%" />')),
        );
        $this->assertSame(self::labelled('x'), trim(Blade::render('<x-qr-code data="x" />')));
    }

    public function testItGivesARasterADefaultAltText(): void
    {
        $this->assertStringEndsWith('" alt="QR code">', trim(Blade::render('<x-qrcode data="x" format="png" />')));
    }

    public function testItRendersARasterAsADataUriImage(): void
    {
        $this->assertSame(
            '<img src="data:image/png;base64,'.base64_encode((string) (new Generator)->format('png')->size(300)->generate('x')).'" alt="QR">',
            trim(Blade::render('<x-qrcode data="x" format="png" size="300" alt="QR" />')),
        );
    }

    #[DataProvider('types')]
    public function testItLabelsEachFormatWithItsMediaType(string $format, string $type): void
    {
        $this->assertStringStartsWith("<img src=\"data:{$type};base64,", trim(Blade::render("<x-qrcode data=\"x\" format=\"{$format}\" />")));
    }

    /**
     * @param  Closure(Generator): Generator  $chain
     * @param  array<string, mixed>  $data
     */
    #[DataProvider('attributes')]
    public function testEachAttributeRendersLikeTheBuilder(string $template, Closure $chain, array $data = []): void
    {
        Modules::register('rounded-inner', StarModule::class);

        $this->assertSame(Str::replaceFirst('<svg', '<svg role="img" aria-label="QR code"', (string) $chain(new Generator)->generate('x')), trim(Blade::render($template, $data)));
    }

    protected static function labelled(string $data): string
    {
        return Str::replaceFirst('<svg', '<svg role="img" aria-label="QR code"', (string) (new Generator)->generate($data));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function types(): array
    {
        return [
            'jpg' => ['jpg', 'image/jpeg'],
            'tif' => ['tif', 'image/tiff'],
            'eps' => ['eps', 'application/postscript'],
        ];
    }

    /**
     * @return array<string, array{0: string, 1: Closure(Generator): Generator, 2?: array<string, mixed>}>
     */
    public static function attributes(): array
    {
        return [
            'hex colour' => ['<x-qrcode data="x" color="#1e40af" />', fn (Generator $generator) => $generator->color(30, 64, 175)],
            'colour with alpha' => ['<x-qrcode data="x" :color="[30, 64, 175, 90]" />', fn (Generator $generator) => $generator->color(30, 64, 175, 90)],
            'hex background with alpha' => ['<x-qrcode data="x" background-color="#ffffe6cc" />', fn (Generator $generator) => $generator->backgroundColor(255, 255, 230, 80)],
            'eye colour' => ['<x-qrcode data="x" :eye-color="[[0, 255, 0, 0]]" />', fn (Generator $generator) => $generator->eyeColor(0, 255, 0, 0)],
            'gradient' => ['<x-qrcode data="x" :gradient="[0, 0, 0, 255, 0, 0, \'radial\']" />', fn (Generator $generator) => $generator->gradient(0, 0, 0, 255, 0, 0, 'radial')],
            'named style with size' => ['<x-qrcode data="x" module="dot" :module-size="0.3" />', fn (Generator $generator) => $generator->style('dot', 0.3)],
            'style object' => ['<x-qrcode data="x" :module="$shape" />', fn (Generator $generator) => $generator->style(new LeafModule), ['shape' => new LeafModule]],
            'registered style' => ['<x-qrcode data="x" module="rounded-inner" />', fn (Generator $generator) => $generator->style(new StarModule)],
            'eye and margin' => ['<x-qrcode data="x" eye="circle" margin="2" />', fn (Generator $generator) => $generator->eye('circle')->margin(2)],
            'merge' => ['<x-qrcode data="x" merge="/logo.png" />', fn (Generator $generator) => $generator->mergeString(Raster::picture('logo'))],
            'error correction and version' => ['<x-qrcode data="x" error-correction="H" version="3" />', fn (Generator $generator) => $generator->errorCorrection('H')->version(3)],
            'encoding' => ['<x-qrcode data="x" encoding="UTF-8" />', fn (Generator $generator) => $generator->encoding('UTF-8')],
        ];
    }
}

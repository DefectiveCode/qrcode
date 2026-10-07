<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Decoder;

use Closure;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Decoder\Decoders;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Style;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\Corpus;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Encoder\Render\DotModule;
use DefectiveCode\QrCode\Encoder\Render\ImagePaint;
use DefectiveCode\QrCode\Encoder\Render\ImageStyle;
use DefectiveCode\QrCode\Encoder\Render\ModuleShape;
use DefectiveCode\QrCode\Encoder\Render\SquareModule;
use DefectiveCode\QrCode\Encoder\Render\RoundedModule;
use DefectiveCode\QrCode\Encoder\Render\LinearGradient;
use DefectiveCode\QrCode\Encoder\Render\RadialGradient;

#[Group('native')]
class StyledCorpusTest extends TestCase
{
    protected const string TEXT = 'https://defectivecode.com/qr';

    /**
     * @param  Closure(string): string  $damage
     */
    #[DataProvider('shapes')]
    public function testItReadsEveryModuleShapeCleanAndDamaged(ModuleShape $module, Closure $damage): void
    {
        $this->assertSame(self::TEXT, Decoders::make()->read($damage(Corpus::render(Corpus::matrix(self::TEXT), new Style(400, module: $module))))->text);
    }

    /**
     * @return array<string, array{ModuleShape, Closure(string): string}>
     */
    public static function shapes(): array
    {
        $damages = [
            'clean' => fn (string $png) => $png,
            'blurred' => fn (string $png) => Corpus::blurred($png, 1.5),
            'pulled' => fn (string $png) => Corpus::pulled($png, 0.15),
            'JPEG q20' => fn (string $png) => Corpus::compressed($png, 20),
        ];

        return collect(['square' => [new SquareModule], ...Raster::shapes()])
            ->flatMap(fn (array $shape, string $name) => collect($damages)->mapWithKeys(fn (Closure $damage, string $kind) => ["{$name}, {$kind}" => [$shape[0], $damage]]))
            ->all();
    }

    /**
     * @param  Closure(string): string  $damage
     */
    #[DataProvider('colours')]
    public function testItReadsInvertedLowContrastAndRotatedCodes(ModuleShape $module, Fill $fill, Closure $damage, bool $inverted): void
    {
        $code = Decoders::make()->read($damage(Corpus::render(Corpus::matrix(self::TEXT), new Style(400, module: $module, fill: $fill))));

        $this->assertSame([self::TEXT, $inverted], [$code->text, $code->inverted]);
    }

    /**
     * @return array<string, array{ModuleShape, Fill, Closure(string): string, bool}>
     */
    public static function colours(): array
    {
        $kept = fn (string $png) => $png;
        $variants = [
            'inverted' => [new Fill(Color::white(), Color::black(), checkContrast: false), $kept, true],
            'low contrast' => [new Fill(new Color(0xA8, 0xA8, 0xA8), checkContrast: false), $kept, false],
            'rotated 30°' => [new Fill, fn (string $png) => Corpus::rotated($png, 30), false],
        ];

        return collect(['square' => new SquareModule, 'dots' => new DotModule, 'rounded' => new RoundedModule])
            ->flatMap(fn (ModuleShape $module, string $name) => collect($variants)->mapWithKeys(fn (array $variant, string $kind) => ["{$name}, {$kind}" => [$module, ...$variant]]))
            ->all();
    }

    #[DataProvider('paints')]
    public function testItReadsLogosGradientsAndImagePaint(Style $style, ErrorCorrection $errorCorrection): void
    {
        $this->assertSame(self::TEXT, Decoders::make()->read(Corpus::render(Corpus::matrix(self::TEXT, $errorCorrection), $style))->text);
    }

    /**
     * @return array<string, array{Style, ErrorCorrection}>
     */
    public static function paints(): array
    {
        $stops = [new Stop(0, Color::hex('#1E3A8A')), new Stop(1, Color::hex('#7C2D12'))];
        $photo = Raster::picture('photo');

        return [
            'logo on squares' => [new Style(400, logo: Logo::fromBytes(Raster::picture('logo'))), ErrorCorrection::High],
            'logo on dots' => [new Style(400, module: new DotModule, logo: Logo::fromBytes(Raster::picture('logo'))), ErrorCorrection::High],
            'linear gradient' => [new Style(400, fill: new Fill(new LinearGradient($stops, 45))), ErrorCorrection::Medium],
            'radial gradient' => [new Style(400, fill: new Fill(new RadialGradient($stops))), ErrorCorrection::Medium],
            'texture' => [new Style(400, fill: new Fill(ImagePaint::fromBytes($photo, ImageStyle::Texture))), ErrorCorrection::Medium],
            'mosaic' => [new Style(400, fill: new Fill(ImagePaint::fromBytes($photo, ImageStyle::Mosaic))), ErrorCorrection::Medium],
            'halftone' => [new Style(400, fill: new Fill(ImagePaint::fromBytes($photo, ImageStyle::Halftone))), ErrorCorrection::Medium],
        ];
    }

    public function testItReadsACodeOnATransparentBackground(): void
    {
        $this->assertSame(self::TEXT, Decoders::make()->read(Corpus::render(Corpus::matrix(self::TEXT), new Style(400, fill: new Fill(background: new Color(255, 255, 255, 0)))))->text);
    }
}

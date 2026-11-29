<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use DefectiveCode\QrCode\Matrix;
use DefectiveCode\QrCode\ModuleType;
use DefectiveCode\QrCode\Render\Eye;
use DefectiveCode\QrCode\Render\Fill;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Layer;
use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Render\EyeBall;
use DefectiveCode\QrCode\Render\EyeFill;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Render\Composer;
use DefectiveCode\QrCode\Render\DotModule;
use DefectiveCode\QrCode\Render\ImagePaint;
use DefectiveCode\QrCode\Render\ImageStyle;
use DefectiveCode\QrCode\Render\LeafModule;
use DefectiveCode\QrCode\Render\ModuleGrid;
use DefectiveCode\QrCode\Render\ModuleShape;
use DefectiveCode\QrCode\Render\SquareModule;
use DefectiveCode\QrCode\Render\DiamondModule;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Tests\Fixtures\SvgPath;
use DefectiveCode\QrCode\Render\VariedDotsModule;
use DefectiveCode\QrCode\Exceptions\UnsupportedShape;
use DefectiveCode\QrCode\Exceptions\ScanLimitExceeded;

class ComposerTest extends TestCase
{
    public function testItSizesTheCanvasFromTheStyle(): void
    {
        $canvas = (new Composer)->compose($this->matrix(1), new Style(size: 500, margin: 2));

        $this->assertSame(500, $canvas->size);
        $this->assertSame(25, $canvas->extent);
        $this->assertEquals(Color::white(), $canvas->background);
        $this->assertCount(7, $canvas->layers);
        $this->assertContainsOnlyInstancesOf(Color::class, collect($canvas->layers)->map(fn (Layer $layer) => $layer->paint)->all());
    }

    #[DataProvider('versions')]
    public function testItsLayersRasterizeBackToTheMatrix(int $version): void
    {
        $matrix = $this->matrix($version);
        $style = new Style(ignoreScanLimits: true);
        $paths = collect((new Composer)->compose($matrix, $style)->layers)->map(fn (Layer $layer) => SvgPath::of($layer->path));

        $this->assertSame(Raster::grid($matrix->size, $matrix->isDark(...)), SvgPath::rasterize($paths, $style->margin, $matrix->size));
    }

    public function testItTurnsEachEyeToFaceItsCorner(): void
    {
        $matrix = $this->matrix(1);
        $style = new Style(eye: new Eye(ball: new class implements EyeBall
        {
            public function path(): Path
            {
                return (new Path)->rectangle(2, 2, 3, 1)->rectangle(2, 3, 1, 1);
            }
        }));
        $paths = collect((new Composer)->compose($matrix, $style)->layers)->map(fn (Layer $layer) => SvgPath::of($layer->path));
        $eye = fn (int $left, int $top) => Raster::grid(7, fn (int $x, int $y) => $paths->contains(fn (SvgPath $path) => $path->contains($left + $x + $style->margin + 0.5, $top + $y + $style->margin + 0.5)));

        $this->assertSame("#######\n#.....#\n#.###.#\n#.#...#\n#.....#\n#.....#\n#######", $eye(0, 0));
        $this->assertSame("#######\n#.....#\n#..##.#\n#...#.#\n#...#.#\n#.....#\n#######", $eye($matrix->size - 7, 0));
        $this->assertSame("#######\n#.....#\n#.#...#\n#.#...#\n#.##..#\n#.....#\n#######", $eye(0, $matrix->size - 7));
    }

    public function testItPaintsEveryEyeWithTheForegroundByDefault(): void
    {
        $paints = collect((new Composer)->compose($this->matrix(1), new Style)->layers)->map(fn (Layer $layer) => $layer->paint);

        $this->assertEquals(array_fill(0, 7, Color::black()), $paints->all());
    }

    public function testItPaintsEachEyeFrameAndBallWithItsResolvedPaint(): void
    {
        $fill = new Fill(
            foreground: Color::black(),
            eye: new EyeFill(frame: Color::hex('#1e3a8a')),
            topRight: new EyeFill(ball: Color::hex('#b91c1c')),
            bottomLeft: new EyeFill(frame: Color::hex('#166534')),
        );
        $paints = collect((new Composer)->compose($this->matrix(1), new Style(fill: $fill))->layers)->skip(1)->map(fn (Layer $layer) => $layer->paint)->values();

        $this->assertEquals([
            Color::hex('#1e3a8a'), Color::black(),
            Color::hex('#1e3a8a'), Color::hex('#b91c1c'),
            Color::hex('#166534'), Color::black(),
        ], $paints->all());
    }

    #[DataProvider('textured')]
    public function testItKeepsTheModuleLayerForTextureAndMosaic(ImageStyle $imageStyle): void
    {
        $matrix = $this->matrix(7);
        $paint = new ImagePaint(Raster::picture('logo'), $imageStyle);
        $layers = (new Composer)->compose($matrix, new Style(fill: new Fill($paint)))->layers;

        $this->assertCount(7, $layers);
        $this->assertEquals((new Composer)->compose($matrix, new Style)->layers[0]->path, $layers[0]->path);
        $this->assertSame($paint, $layers[0]->paint);
    }

    #[DataProvider('textured')]
    public function testItAddsOnlyTheLightDataLayerWhenTinted(ImageStyle $imageStyle): void
    {
        $matrix = $this->matrix(7);
        $paint = new ImagePaint(Raster::picture('logo'), $imageStyle, tint: true);
        $style = new Style(fill: new Fill($paint));
        $layers = (new Composer)->compose($matrix, $style)->layers;

        $this->assertCount(8, $layers);
        $this->assertEquals($paint->light(), $layers[0]->paint);
        $this->assertSame($this->modules($matrix, false), SvgPath::rasterize(collect([SvgPath::of($layers[0]->path)]), $style->margin, $matrix->size));
        $this->assertEquals((new Composer)->compose($matrix, new Style)->layers[0]->path, $layers[1]->path);
        $this->assertSame($paint, $layers[1]->paint);
    }

    public function testItComposesHalftoneFromImageSurroundsAndPureHalfCentres(): void
    {
        $matrix = $this->matrix(2);
        $paint = new ImagePaint(Raster::picture('logo'), ImageStyle::Halftone);
        $style = new Style(fill: new Fill($paint, Color::hex('#fffbeb')));
        $layers = (new Composer)->compose($matrix, $style)->layers;
        [$light, $dark, $black, $background] = array_map(fn (Layer $layer) => SvgPath::of($layer->path), array_slice($layers, 0, 4));
        $sample = fn (SvgPath $path, float $x, float $y) => Raster::grid($matrix->size, fn (int $column, int $row) => $path->contains($column + $style->margin + $x, $row + $style->margin + $y));
        $empty = Raster::grid($matrix->size, fn () => false);

        $this->assertEquals([$paint->light(), $paint, Color::black(), Color::hex('#fffbeb'), ...array_fill(0, 6, $paint)], array_map(fn (Layer $layer) => $layer->paint, $layers));
        $this->assertSame($this->modules($matrix, false), $sample($light, 0.1, 0.9));
        $this->assertSame($this->modules($matrix, true), $sample($dark, 0.1, 0.9));
        $this->assertSame([$this->modules($matrix, true), $this->modules($matrix, true), $empty, $empty], [$sample($black, 0.3, 0.3), $sample($black, 0.7, 0.7), $sample($black, 0.2, 0.5), $sample($black, 0.5, 0.8)]);
        $this->assertSame([$this->modules($matrix, false), $this->modules($matrix, false), $empty, $empty], [$sample($background, 0.3, 0.7), $sample($background, 0.7, 0.3), $sample($background, 0.8, 0.5), $sample($background, 0.5, 0.2)]);
    }

    public function testItRejectsHalftoneAboveTheCap(): void
    {
        $paint = new ImagePaint(Raster::picture('logo'), ImageStyle::Halftone);

        $this->assertCount(10, (new Composer)->compose($this->matrix(Composer::HALFTONE_CAP), new Style(fill: new Fill($paint)))->layers);

        $this->expectException(ScanLimitExceeded::class);
        $this->expectExceptionMessage(sprintf('The Halftone image style scans reliably up to version %d (version %d given). To render it anyway, add ignoreScanLimits: true to the Style: new Style(fill: new Fill(ImagePaint::fromPath($path, ImageStyle::Halftone)), ignoreScanLimits: true).', Composer::HALFTONE_CAP, Composer::HALFTONE_CAP + 1));

        (new Composer)->compose($this->matrix(Composer::HALFTONE_CAP + 1), new Style(fill: new Fill($paint)));
    }

    public function testItComposesHalftoneAboveTheCapWhenScanLimitsAreIgnored(): void
    {
        $paint = new ImagePaint(Raster::picture('logo'), ImageStyle::Halftone);

        $this->assertCount(10, (new Composer)->compose($this->matrix(Composer::HALFTONE_CAP + 1), new Style(fill: new Fill($paint), ignoreScanLimits: true))->layers);
    }

    #[DataProvider('halftoneShapeVersions')]
    public function testItRejectsHalftoneForShapesOtherThanSquare(int $version): void
    {
        $this->expectException(UnsupportedShape::class);
        $this->expectExceptionMessage('The Halftone image style needs SquareModule (DotModule given).');

        (new Composer)->compose($this->matrix($version), new Style(module: new DotModule, fill: new Fill(new ImagePaint(Raster::picture('logo'), ImageStyle::Halftone))));
    }

    /**
     * @return array<string, array{int}>
     */
    public static function halftoneShapeVersions(): array
    {
        return ['v2' => [2], 'above the DotModule scan limit' => [Composer::SCAN_LIMITS[DotModule::class] + 1]];
    }

    #[DataProvider('imageStyles')]
    public function testItPaintsEveryEyeWithTheDarkImagePaint(ImageStyle $imageStyle): void
    {
        $paint = new ImagePaint(Raster::picture('logo'), $imageStyle, tint: true);
        $layers = (new Composer)->compose($this->matrix(2), new Style(fill: new Fill($paint)))->layers;

        $this->assertSame(array_fill(0, 6, $paint), array_map(fn (Layer $layer) => $layer->paint, array_slice($layers, -6)));
    }

    #[DataProvider('capped')]
    public function testItRejectsAShapeAboveItsScanLimit(ModuleShape $shape): void
    {
        $limit = Composer::SCAN_LIMITS[$shape::class];

        $this->expectException(ScanLimitExceeded::class);
        $this->expectExceptionMessage(sprintf('%1$s scans reliably on iPhone cameras up to version %2$d (version %3$d given). To render it anyway, add ignoreScanLimits: true to the Style: new Style(module: new %1$s, ignoreScanLimits: true).', class_basename($shape), $limit, $limit + 1));

        (new Composer)->compose($this->matrix($limit + 1), new Style(module: $shape));
    }

    #[DataProvider('capped')]
    public function testItComposesAShapeAboveItsScanLimitWhenScanLimitsAreIgnored(ModuleShape $shape): void
    {
        $this->assertCount(7, (new Composer)->compose($this->matrix(Composer::SCAN_LIMITS[$shape::class] + 1), new Style(module: $shape, ignoreScanLimits: true))->layers);
    }

    #[DataProvider('capped')]
    public function testItComposesAShapeAtItsScanLimit(ModuleShape $shape): void
    {
        $this->assertCount(7, (new Composer)->compose($this->matrix(Composer::SCAN_LIMITS[$shape::class]), new Style(module: $shape))->layers);
    }

    public function testItCapsEveryBuiltInShape(): void
    {
        $this->assertEqualsCanonicalizing(collect(Raster::shapes())->map(fn (array $shape) => $shape[0]::class)->push(SquareModule::class)->unique()->values()->all(), array_keys(Composer::SCAN_LIMITS));
    }

    public function testItSetsNoScanLimitForACustomShape(): void
    {
        $shape = new class implements ModuleShape
        {
            public function path(ModuleGrid $grid): Path
            {
                return new Path;
            }
        };

        $this->assertCount(7, (new Composer)->compose($this->matrix(40), new Style(module: $shape))->layers);
    }

    public function testItsScanLimitIsCaughtAsAnUnsupportedShape(): void
    {
        $this->expectException(UnsupportedShape::class);

        (new Composer)->compose($this->matrix(40), new Style(module: new DotModule));
    }

    /**
     * @return array<string, array{int}>
     */
    public static function versions(): array
    {
        return ['v1' => [1], 'v7' => [7], 'v40' => [40]];
    }

    /**
     * @return array<string, array{ModuleShape}>
     */
    public static function capped(): array
    {
        return [
            'squares' => [new SquareModule],
            'leaves' => [new LeafModule],
            'varied dots' => [new VariedDotsModule],
            'dots' => [new DotModule],
            'diamonds' => [new DiamondModule],
        ];
    }

    /**
     * @return array<string, array{ImageStyle}>
     */
    public static function textured(): array
    {
        return ['texture' => [ImageStyle::Texture], 'mosaic' => [ImageStyle::Mosaic]];
    }

    /**
     * @return array<string, array{ImageStyle}>
     */
    public static function imageStyles(): array
    {
        return [...self::textured(), 'halftone' => [ImageStyle::Halftone]];
    }

    protected function matrix(int $version): Matrix
    {
        return (new PhpEncoder)->encode('DEFECTIVECODE', new EncodeOptions(version: $version));
    }

    protected function modules(Matrix $matrix, bool $dark): string
    {
        return Raster::grid($matrix->size, fn (int $x, int $y) => $matrix->isDark($x, $y) === $dark && ! in_array($matrix->type($x, $y), [ModuleType::Finder, ModuleType::Separator], true));
    }
}

<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Fixtures;

use Closure;
use GdImage;
use Imagick;
use PHPUnit\Framework\Assert;
use DefectiveCode\QrCode\Mask;
use DefectiveCode\QrCode\Matrix;
use DefectiveCode\QrCode\Render\Eye;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Layer;
use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\Render\Canvas;
use DefectiveCode\QrCode\Render\Format;
use DefectiveCode\QrCode\Render\EyeBall;
use DefectiveCode\QrCode\ErrorCorrection;
use DefectiveCode\QrCode\Render\Composer;
use DefectiveCode\QrCode\Render\EyeFrame;
use DefectiveCode\QrCode\Render\EyeShape;
use DefectiveCode\QrCode\Render\Direction;
use DefectiveCode\QrCode\Render\DotModule;
use DefectiveCode\QrCode\Render\BarsModule;
use DefectiveCode\QrCode\Render\CircleBall;
use DefectiveCode\QrCode\Render\LeafModule;
use DefectiveCode\QrCode\Render\ModuleGrid;
use DefectiveCode\QrCode\Render\PlusModule;
use DefectiveCode\QrCode\Render\SquareBall;
use DefectiveCode\QrCode\Render\StarModule;
use DefectiveCode\QrCode\Render\CircleFrame;
use DefectiveCode\QrCode\Render\Formats\Png;
use DefectiveCode\QrCode\Render\HeartModule;
use DefectiveCode\QrCode\Render\ModuleShape;
use DefectiveCode\QrCode\Render\RoundedBall;
use DefectiveCode\QrCode\Render\SquareFrame;
use DefectiveCode\QrCode\Render\ClassyModule;
use DefectiveCode\QrCode\Render\RoundedFrame;
use DefectiveCode\QrCode\Render\DiamondModule;
use DefectiveCode\QrCode\Render\HexagonModule;
use DefectiveCode\QrCode\Render\ImageRenderer;
use DefectiveCode\QrCode\Render\RoundedModule;
use DefectiveCode\QrCode\Render\SquircleModule;
use DefectiveCode\QrCode\Render\TriangleModule;
use DefectiveCode\QrCode\Render\Backend\Backend;
use DefectiveCode\QrCode\Render\VariedDotsModule;
use DefectiveCode\QrCode\Render\GappedSquareModule;
use DefectiveCode\QrCode\Render\ClassyRoundedModule;
use DefectiveCode\QrCode\Render\ConnectedDotsModule;

class Raster
{
    public const float INSIDE = 5 + 4 * 0.9 * M_SQRT1_2;

    public const float OUTSIDE = 5 + 4 * 1.1 * M_SQRT1_2;

    public const array POINTS = [[2, 2], [7, 7], [13, 13], [20, 20], [33, 33], [7, 33]];

    public const array EYE_POINTS = [[1.5, 4.5], [4.5, 1.5], [7.5, 4.5], [4.5, 7.5], [2.5, 4.5], [4.5, 2.5], [6.5, 4.5], [4.5, 6.5], [4.5, 4.5]];

    public const string EYE = '####....#';

    public const int PHASES = 32;

    public const array R2 = [0.7548776662466927, 0.5698402909980532];

    public const array STRESSED = ['dots', 'rounded', 'diamonds', 'classy', 'horizontal bars', 'connected dots', 'hearts'];

    public static function circle(): Canvas
    {
        return new Canvas(300, 10, Color::white(), [new Layer((new Path)->circle(5, 5, 4), Color::black())]);
    }

    public static function shape(Path $path): Canvas
    {
        return new Canvas(200, 40, Color::white(), [new Layer($path, Color::black())]);
    }

    public static function eye(EyeShape $eye): Canvas
    {
        return new Canvas(270, 9, Color::white(), [new Layer($eye->outer()->translate(1, 1), Color::black()), new Layer($eye->inner()->translate(1, 1), Color::black())]);
    }

    public static function modules(ModuleShape $shape, string ...$rows): Canvas
    {
        return new Canvas(300, 33, Color::white(), [new Layer($shape->path(ModuleGrid::withoutFinders(self::pattern(...$rows))), Color::black())]);
    }

    public static function crop(ModuleShape $shape, string ...$rows): Canvas
    {
        return new Canvas(46, 5, Color::white(), [new Layer($shape->path(ModuleGrid::withoutFinders(self::pattern(...$rows)))->translate(-8, -8), Color::black())]);
    }

    /**
     * @return array{bool, bool}
     */
    public static function curve(Backend $backend): array
    {
        $image = self::image($backend->draw(self::circle(), new Png));

        return [self::isDark($image, (int) (self::INSIDE * 30), (int) (self::INSIDE * 30)), self::isDark($image, (int) (self::OUTSIDE * 30), (int) (self::OUTSIDE * 30))];
    }

    public static function holes(Backend $backend, Path $path): string
    {
        $image = self::image($backend->draw(self::shape($path), new Png));

        return collect(self::POINTS)->map(fn (array $point) => self::isDark($image, $point[0] * 5, $point[1] * 5) ? '#' : '.')->implode('');
    }

    public static function rings(Backend $backend, EyeShape $eye): string
    {
        $image = self::image($backend->draw(self::eye($eye), new Png));

        return collect(self::EYE_POINTS)->map(fn (array $point) => self::isDark($image, (int) ($point[0] * 30), (int) ($point[1] * 30)) ? '#' : '.')->implode('');
    }

    public static function centres(Backend $backend, Matrix $matrix, Style $style, Format $format = new Png): string
    {
        $canvas = (new Composer)->compose($matrix, $style);
        $bytes = (new ImageRenderer($backend, $format))->render($matrix, $style);
        $image = self::decode($bytes);

        Assert::assertSame([$style->size, $style->size], [imagesx($image), imagesy($image)]);

        return self::grid($matrix->size, fn (int $x, int $y) => self::isDark(
            $image,
            (int) (($x + $style->margin + 0.5) * $style->size / $canvas->extent),
            (int) (($y + $style->margin + 0.5) * $style->size / $canvas->extent),
        ));
    }

    public static function image(string $png): GdImage
    {
        $image = imagecreatefromstring($png);

        Assert::assertInstanceOf(GdImage::class, $image);

        return $image;
    }

    public static function decode(string $bytes): GdImage
    {
        if (! extension_loaded('imagick')) {
            return self::image($bytes);
        }

        $image = new Imagick;
        $image->readImageBlob($bytes);
        $image->setImageFormat('png');

        return self::image($image->getImageBlob());
    }

    /**
     * @return array{float, float}
     */
    public static function dpi(string $bytes): array
    {
        $image = new Imagick;
        $image->readImageBlob($bytes);
        $scale = $image->getImageUnits() === Imagick::RESOLUTION_PIXELSPERCENTIMETER ? 2.54 : 1.0;
        $resolution = $image->getImageResolution();

        return [$resolution['x'] * $scale, $resolution['y'] * $scale];
    }

    /**
     * @return array<int, int>
     */
    public static function pixels(GdImage $image): array
    {
        return collect(range(0, imagesy($image) - 1))
            ->flatMap(fn (int $y) => collect(range(0, imagesx($image) - 1))->flatMap(fn (int $x) => array_values(self::color($image, $x, $y))))
            ->all();
    }

    public static function isDark(GdImage $image, int $x, int $y): bool
    {
        return self::red($image, $x, $y) < 128;
    }

    public static function ink(GdImage $image): float
    {
        return collect(range(0, imagesy($image) - 1))->sum(fn (int $y) => collect(range(0, imagesx($image) - 1))->sum(fn (int $x) => (255 - self::red($image, $x, $y)) / 255));
    }

    public static function meanInk(Backend $backend, Canvas $canvas): float
    {
        $scale = $canvas->supersample();

        return (float) collect(range(0, self::PHASES - 1))
            ->map(fn (int $phase) => new Canvas($canvas->size, $canvas->extent, $canvas->background, array_map(fn (Layer $layer) => new Layer($layer->path->translate(fmod(0.5 + $phase * self::R2[0], 1) / $scale, fmod(0.5 + $phase * self::R2[1], 1) / $scale), $layer->paint), $canvas->layers), $canvas->margin))
            ->avg(fn (Canvas $shifted) => self::ink(self::image($backend->draw($shifted, new Png))));
    }

    /**
     * @param  Closure(int, int): bool  $dark
     */
    public static function grid(int $size, Closure $dark): string
    {
        return collect(range(0, $size - 1))
            ->map(fn (int $y) => collect(range(0, $size - 1))->map(fn (int $x) => $dark($x, $y) ? '#' : '.')->implode(''))
            ->implode("\n");
    }

    /**
     * @return array<string, array{Path, string}>
     */
    public static function drawable(): array
    {
        return [
            'A: a ring with a reversed hole' => [(new Path)->rectangle(4, 4, 32, 32)->rectangle(11, 11, 18, 18, false), '.#..##'],
            'B: a ring with a hole in the same direction' => [(new Path)->rectangle(4, 4, 32, 32)->rectangle(11, 11, 18, 18), '.#####'],
            'E: three nested squares' => [(new Path)->rectangle(4, 4, 32, 32)->rectangle(10, 10, 20, 20)->rectangle(16, 16, 8, 8), '.#####'],
            'F: two overlapping squares' => [(new Path)->rectangle(4, 4, 21, 21)->rectangle(15, 15, 21, 21), '.####.'],
            'two holes in one outline' => [(new Path)->rectangle(4, 4, 32, 32)->rectangle(6, 6, 3, 3, false)->rectangle(17, 17, 6, 6, false), '..#.##'],
        ];
    }

    /**
     * @return array<string, array{Path}>
     */
    public static function undrawable(): array
    {
        return [
            'C: a lone reversed square' => [(new Path)->rectangle(11, 11, 18, 18, false)],
            'D: the hole before its outline' => [(new Path)->rectangle(11, 11, 18, 18, false)->rectangle(4, 4, 32, 32)],
            'a hole outside its outline' => [(new Path)->rectangle(4, 4, 10, 10)->rectangle(20, 20, 10, 10, false)],
            'a hole across an earlier outline' => [(new Path)->rectangle(4, 4, 21, 21)->rectangle(15, 15, 21, 21)->rectangle(17, 17, 6, 6, false)],
            'overlapping holes in one outline' => [(new Path)->rectangle(1, 1, 8, 8)->rectangle(2, 2, 4, 4, false)->rectangle(4, 4, 4, 4, false)],
        ];
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function sizes(): array
    {
        return [
            'v1 at 100' => [1, 100],
            'v1 at 301' => [1, 301],
            'v1 at 1000' => [1, 1000],
            'v7 at 301' => [7, 301],
            'v7 at 1000' => [7, 1000],
            'v40 at 1000' => [40, 1000],
        ];
    }

    /**
     * @return array<string, array{int<1, max>, int<1, max>}>
     */
    public static function scales(): array
    {
        return [
            '1 px per module' => [33, 33],
            '2 px per module' => [66, 33],
            '9.09 px per module' => [300, 33],
        ];
    }

    /**
     * @return array<string, array{ModuleShape}>
     */
    public static function shapes(): array
    {
        return [
            'dots' => [new DotModule],
            'rounded' => [new RoundedModule],
            'diamonds' => [new DiamondModule],
            'classy' => [new ClassyModule],
            'gapped squares' => [new GappedSquareModule],
            'horizontal bars' => [new BarsModule],
            'vertical bars' => [new BarsModule(Direction::Vertical)],
            'classy rounded' => [new ClassyRoundedModule],
            'leaves' => [new LeafModule],
            'connected dots' => [new ConnectedDotsModule],
            'squircles' => [new SquircleModule],
            'varied dots' => [new VariedDotsModule],
            'stars' => [new StarModule],
            'hearts' => [new HeartModule],
            'pluses' => [new PlusModule],
            'hexagons' => [new HexagonModule],
            'triangles' => [new TriangleModule],
        ];
    }

    /**
     * @return array<string, array{ModuleShape}>
     */
    public static function joins(): array
    {
        return [
            'rounded' => [new RoundedModule],
            'classy' => [new ClassyModule],
            'horizontal bars' => [new BarsModule],
            'vertical bars' => [new BarsModule(Direction::Vertical)],
            'classy rounded' => [new ClassyRoundedModule],
            'leaves' => [new LeafModule],
            'connected dots' => [new ConnectedDotsModule],
        ];
    }

    /**
     * @return array<string, array{ModuleShape, int, int}>
     */
    public static function shapeSizes(): array
    {
        return collect(self::shapes())
            ->flatMap(fn (array $shape, string $name) => array_filter(["{$name}, v1 at 100" => [...$shape, 1, 100], "{$name}, v40 at 1000" => in_array($name, self::STRESSED, true) ? [...$shape, 40, 1000] : null]))
            ->all();
    }

    /**
     * @return array<string, array{Eye}>
     */
    public static function eyes(): array
    {
        $balls = ['square ball' => new SquareBall, 'rounded ball' => new RoundedBall, 'circle ball' => new CircleBall];

        return collect(['square frame' => new SquareFrame, 'rounded frame' => new RoundedFrame, 'circle frame' => new CircleFrame])
            ->flatMap(fn (EyeFrame $frame, string $name) => collect($balls)->mapWithKeys(fn (EyeBall $ball, string $ballName) => ["{$name}, {$ballName}" => [new Eye($frame, $ball)]]))
            ->all();
    }

    public static function pattern(string ...$rows): Matrix
    {
        $grid = collect(range(0, 20))->map(fn (int $y) => str_pad(str_repeat('.', 9).($rows[$y - 9] ?? ''), 21, '.'))->implode('');

        return new Matrix(1, ErrorCorrection::Medium, Mask::Zero, strtr($grid, '.#', "\x00\x01"));
    }

    /**
     * @return array{int, int, int}
     */
    public static function rgb(GdImage $image, int $x, int $y): array
    {
        $color = self::color($image, $x, $y);

        return [$color['red'], $color['green'], $color['blue']];
    }

    /**
     * @return array{red: int, green: int, blue: int, alpha: int}
     */
    protected static function color(GdImage $image, int $x, int $y): array
    {
        return imagecolorsforindex($image, (int) imagecolorat($image, $x, $y));
    }

    protected static function red(GdImage $image, int $x, int $y): int
    {
        return self::rgb($image, $x, $y)[0];
    }
}

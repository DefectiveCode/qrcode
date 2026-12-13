<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Fixtures;

use Closure;
use GdImage;
use Imagick;
use Random\Randomizer;
use Random\Engine\Mt19937;
use PHPUnit\Framework\Assert;
use DefectiveCode\QrCode\Shared\Mask;
use Illuminate\Support\LazyCollection;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Layer;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\Render\Canvas;
use DefectiveCode\QrCode\Encoder\Render\Format;
use DefectiveCode\QrCode\Encoder\Render\EyeBall;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Encoder\Render\Composer;
use DefectiveCode\QrCode\Encoder\Render\EyeFrame;
use DefectiveCode\QrCode\Encoder\Render\EyeShape;
use DefectiveCode\QrCode\Encoder\Render\Direction;
use DefectiveCode\QrCode\Encoder\Render\DotModule;
use DefectiveCode\QrCode\Encoder\Render\BarsModule;
use DefectiveCode\QrCode\Encoder\Render\CircleBall;
use DefectiveCode\QrCode\Encoder\Render\LeafModule;
use DefectiveCode\QrCode\Encoder\Render\ModuleGrid;
use DefectiveCode\QrCode\Encoder\Render\PlusModule;
use DefectiveCode\QrCode\Encoder\Render\SquareBall;
use DefectiveCode\QrCode\Encoder\Render\StarModule;
use DefectiveCode\QrCode\Encoder\Render\CircleFrame;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\HeartModule;
use DefectiveCode\QrCode\Encoder\Render\ModuleShape;
use DefectiveCode\QrCode\Encoder\Render\RoundedBall;
use DefectiveCode\QrCode\Encoder\Render\SquareFrame;
use DefectiveCode\QrCode\Encoder\Render\ClassyModule;
use DefectiveCode\QrCode\Encoder\Render\RoundedFrame;
use DefectiveCode\QrCode\Encoder\Render\DiamondModule;
use DefectiveCode\QrCode\Encoder\Render\HexagonModule;
use DefectiveCode\QrCode\Encoder\Render\ImageRenderer;
use DefectiveCode\QrCode\Encoder\Render\RoundedModule;
use DefectiveCode\QrCode\Encoder\Render\SquircleModule;
use DefectiveCode\QrCode\Encoder\Render\TriangleModule;
use DefectiveCode\QrCode\Encoder\Render\Backend\Backend;
use DefectiveCode\QrCode\Encoder\Render\VariedDotsModule;
use DefectiveCode\QrCode\Encoder\Render\GappedSquareModule;
use DefectiveCode\QrCode\Encoder\Render\ClassyRoundedModule;
use DefectiveCode\QrCode\Encoder\Render\ConnectedDotsModule;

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

    public static function difference(GdImage $first, GdImage $second): int
    {
        Assert::assertSame([imagesx($first), imagesy($first)], [imagesx($second), imagesy($second)]);

        /** @var int $difference */
        $difference = LazyCollection::range(0, imagesx($first) * imagesy($first) - 1)
            ->map(fn (int $index) => max(array_map(
                fn (int $one, int $other) => abs($one - $other),
                array_values(self::color($first, $index % imagesx($first), intdiv($index, imagesx($first)))),
                array_values(self::color($second, $index % imagesx($first), intdiv($index, imagesx($first)))),
            )))
            ->max();

        return $difference;
    }

    public static function isDark(GdImage $image, int $x, int $y): bool
    {
        [$red, $green, $blue] = self::rgb($image, $x, $y);

        return 299 * $red + 587 * $green + 114 * $blue < 128000;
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
     * @param  'logo'|'transparent'|'gradient'|'photo'  $kind
     */
    public static function picture(string $kind): string
    {
        $image = match ($kind) {
            'logo' => self::logo(0xFFFFFF),
            'transparent' => self::logo(0x7F000000),
            'gradient' => self::gradient(),
            'photo' => self::photo(),
        };

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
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

    protected static function logo(int $background): GdImage
    {
        $image = imagecreatetruecolor(256, 256);

        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefilledrectangle($image, 0, 0, 255, 255, $background);
        imagefilledellipse($image, 100, 110, 150, 150, 0xE5322D);
        imagefilledrectangle($image, 130, 130, 235, 235, 0x1B2A6B);
        imagefilledpolygon($image, [30, 235, 115, 60, 200, 235], 0xF6C200);

        return $image;
    }

    protected static function gradient(): GdImage
    {
        $image = imagecreatetruecolor(256, 256);

        collect(range(0, 255))->each(function (int $x) use ($image): void {
            imageline($image, $x, 0, $x, 255, self::hue($x / 256));
        });

        return $image;
    }

    protected static function photo(): GdImage
    {
        $image = imagecreatetruecolor(256, 256);
        $random = new Randomizer(new Mt19937(56));

        imagefilledrectangle($image, 0, 0, 255, 255, 0x6E8FB0);
        collect(range(1, 140))->each(function () use ($image, $random): void {
            imagefilledellipse($image, $random->getInt(-25, 281), $random->getInt(-25, 281), $random->getInt(15, 110), $random->getInt(15, 110), $random->getInt(0, 0xFFFFFF) | $random->getInt(20, 70) << 24);
        });
        collect(range(1, 6))->each(function () use ($image): void {
            imagefilter($image, IMG_FILTER_GAUSSIAN_BLUR);
        });
        collect(range(1, 225))->each(function () use ($image, $random): void {
            imagefilledellipse($image, $random->getInt(0, 255), $random->getInt(0, 255), $random->getInt(1, 7), $random->getInt(1, 7), $random->getInt(0, 0xFFFFFF) | 60 << 24);
        });
        collect(range(0, 255))->crossJoin(range(0, 255))->each(function (array $point) use ($image, $random): void {
            $grain = $random->getInt(-18, 18);
            [$red, $green, $blue] = array_map(fn (int $channel): int => max(0, min(255, $channel + $grain)), self::rgb($image, $point[0], $point[1]));

            imagesetpixel($image, $point[0], $point[1], $red << 16 | $green << 8 | $blue);
        });

        return $image;
    }

    protected static function hue(float $hue): int
    {
        $fraction = $hue * 6 - floor($hue * 6);
        [$red, $green, $blue] = match ((int) floor($hue * 6) % 6) {
            0 => [1, $fraction, 0],
            1 => [1 - $fraction, 1, 0],
            2 => [0, 1, $fraction],
            3 => [0, 1 - $fraction, 1],
            4 => [$fraction, 0, 1],
            default => [1, 0, 1 - $fraction],
        };

        return (int) round($red * 255) << 16 | (int) round($green * 255) << 8 | (int) round($blue * 255);
    }
}

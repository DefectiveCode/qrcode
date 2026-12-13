<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Fixtures;

use Closure;
use GdImage;
use PHPUnit\Framework\Assert;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Layer;
use DefectiveCode\QrCode\Encoder\Render\Space;
use DefectiveCode\QrCode\Encoder\Render\Canvas;
use DefectiveCode\QrCode\Encoder\Render\Gradient;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\LinearGradient;
use DefectiveCode\QrCode\Encoder\Render\RadialGradient;
use DefectiveCode\QrCode\Encoder\Render\Backend\Backend;

class Gradients
{
    public const int SIZE = 360;

    public const int EXTENT = 12;

    public const int MARGIN = 1;

    public const int SCALE = 30;

    public const array SYMBOL = [1, 1, 10, 10];

    public const array SHAPES = [[1, 1, 4, 4], [6, 2, 5, 9]];

    public const array HOLE = [8, 7.5, 1, 1];

    public const array POINTS = [[0.2, 0.3], [0.75, 0.25], [0.5, 0.5], [0.3, 0.8], [0.85, 0.7]];

    public const float TOLERANCE = 3.0;

    public static function path(): Path
    {
        return (new Path)->rectangle(...self::SHAPES[0])->rectangle(...self::SHAPES[1])->rectangle(...self::HOLE, clockwise: false);
    }

    public static function canvas(Gradient $gradient): Canvas
    {
        return new Canvas(self::SIZE, self::EXTENT, Color::white(), [new Layer(self::path(), $gradient)], self::MARGIN);
    }

    /**
     * @return array<int, float>
     */
    public static function deltas(Backend $backend, Gradient $gradient): array
    {
        return self::measure(Raster::image($backend->draw(self::canvas($gradient), new Png)), $gradient);
    }

    /**
     * @return array<int, float>
     */
    public static function measure(GdImage $image, Gradient $gradient): array
    {
        return collect(self::SHAPES)
            ->flatMap(fn (array $shape) => collect(self::POINTS)->map(fn (array $point) => self::delta($image, $gradient, $shape, $point)))
            ->all();
    }

    /**
     * @return array{float, float, float}
     */
    protected static function expected(Gradient $gradient, float $u, float $v): array
    {
        [$red, $green, $blue, $alpha] = self::mix($gradient->stops, match (true) {
            $gradient instanceof LinearGradient => self::linear($gradient, $u, $v),
            $gradient instanceof RadialGradient => min(1.0, hypot($u - $gradient->centreX, $v - $gradient->centreY) / $gradient->radius),
            default => Assert::fail(sprintf('No analytic colour for %s.', $gradient::class)),
        });

        return array_map(fn (float $channel) => $channel * $alpha / 255 + 255 * (1 - $alpha / 255), [$red, $green, $blue]);
    }

    /**
     * @param  array{float, float, float}  $first
     * @param  array{float, float, float}  $second
     */
    protected static function deltaE(array $first, array $second): float
    {
        return sqrt(array_sum(array_map(fn (float $a, float $b) => ($a - $b) ** 2, self::lab($first), self::lab($second))));
    }

    /**
     * @return array<string, array{Gradient}>
     */
    public static function cases(): array
    {
        $two = [new Stop(0.0, Color::hex('#ff0000')), new Stop(1.0, Color::hex('#0000ff'))];
        $three = [new Stop(0.0, Color::hex('#ff0000')), new Stop(0.3, Color::hex('#00a000')), new Stop(1.0, Color::hex('#0000ff'))];
        $narrow = [new Stop(0.3, Color::hex('#ff0000')), new Stop(0.6, Color::hex('#0000ff'))];
        $gradients = [
            'linear 0°' => fn (Space $space) => new LinearGradient($two, 0.0, $space),
            'linear 45°' => fn (Space $space) => new LinearGradient($two, 45.0, $space),
            'linear 90°' => fn (Space $space) => new LinearGradient($two, 90.0, $space),
            'linear 315°' => fn (Space $space) => new LinearGradient($two, 315.0, $space),
            'radial' => fn (Space $space) => new RadialGradient($two, 0.4, 0.35, 0.6, $space),
            '3-stop linear 45°' => fn (Space $space) => new LinearGradient($three, 45.0, $space),
            'translucent linear 0°' => fn (Space $space) => new LinearGradient([new Stop(0.0, Color::hex('#000080')), new Stop(1.0, Color::hex('#00008080'))], 0.0, $space),
            'translucent red to blue linear 90°' => fn (Space $space) => new LinearGradient([new Stop(0.0, Color::hex('#ff0000')), new Stop(1.0, Color::hex('#0000ff80'))], 90.0, $space),
            'radial stops 0.3 to 0.6' => fn (Space $space) => new RadialGradient($narrow, 0.5, 0.5, 0.8, $space),
        ];

        return collect(Space::cases())
            ->flatMap(fn (Space $space) => collect($gradients)->mapWithKeys(fn (Closure $gradient, string $name) => ["{$name}, {$space->name} space" => [$gradient($space)]]))
            ->all();
    }

    /**
     * @param  array{int, int, int, int}  $shape
     * @param  array{float, float}  $point
     */
    protected static function delta(GdImage $image, Gradient $gradient, array $shape, array $point): float
    {
        $x = (int) (($shape[0] + $point[0] * $shape[2]) * self::SCALE);
        $y = (int) (($shape[1] + $point[1] * $shape[3]) * self::SCALE);
        $box = $gradient->space === Space::Symbol ? self::SYMBOL : $shape;
        $expected = self::expected($gradient, (($x + 0.5) / self::SCALE - $box[0]) / $box[2], (($y + 0.5) / self::SCALE - $box[1]) / $box[3]);

        return self::deltaE(Raster::rgb($image, $x, $y), $expected);
    }

    protected static function linear(LinearGradient $gradient, float $u, float $v): float
    {
        $cos = cos(deg2rad($gradient->angle));
        $sin = sin(deg2rad($gradient->angle));

        return (($u - 0.5) * $cos + ($v - 0.5) * $sin) / (abs($cos) + abs($sin)) + 0.5;
    }

    /**
     * @param  list<Stop>  $stops
     * @return array{float, float, float, float}
     */
    protected static function mix(array $stops, float $t): array
    {
        $before = collect($stops)->last(fn (Stop $stop) => $stop->offset <= $t, $stops[0]);
        $after = collect($stops)->first(fn (Stop $stop) => $stop->offset >= $t, $stops[count($stops) - 1]);
        $weight = $after->offset === $before->offset ? 0.0 : ($t - $before->offset) / ($after->offset - $before->offset);

        return [
            $before->color->red + ($after->color->red - $before->color->red) * $weight,
            $before->color->green + ($after->color->green - $before->color->green) * $weight,
            $before->color->blue + ($after->color->blue - $before->color->blue) * $weight,
            $before->color->alpha + ($after->color->alpha - $before->color->alpha) * $weight,
        ];
    }

    /**
     * @param  array{float, float, float}  $rgb
     * @return list<float>
     */
    protected static function lab(array $rgb): array
    {
        [$red, $green, $blue] = array_map(fn (float $channel) => $channel / 255 <= 0.04045 ? $channel / 255 / 12.92 : (($channel / 255 + 0.055) / 1.055) ** 2.4, $rgb);
        [$x, $y, $z] = array_map(
            fn (float $value) => $value > (6 / 29) ** 3 ? $value ** (1 / 3) : $value / (3 * (6 / 29) ** 2) + 4 / 29,
            [
                (0.4124 * $red + 0.3576 * $green + 0.1805 * $blue) / 0.95047,
                0.2126 * $red + 0.7152 * $green + 0.0722 * $blue,
                (0.0193 * $red + 0.1192 * $green + 0.9505 * $blue) / 1.08883,
            ],
        );

        return [116 * $y - 16, 500 * ($x - $y), 200 * ($y - $z)];
    }
}

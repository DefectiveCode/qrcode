<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render\Backend;

use GdImage;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Render\Line;
use DefectiveCode\QrCode\Render\Move;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Stop;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Curve;
use DefectiveCode\QrCode\Render\Layer;
use DefectiveCode\QrCode\Render\Paint;
use DefectiveCode\QrCode\Render\Space;
use Illuminate\Support\LazyCollection;
use DefectiveCode\QrCode\Render\Canvas;
use DefectiveCode\QrCode\Render\Operation;
use DefectiveCode\QrCode\Render\LinearGradient;
use DefectiveCode\QrCode\Render\RadialGradient;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;
use DefectiveCode\QrCode\Exceptions\UnsupportedShape;

class GdBackend implements Backend
{
    protected const int SEGMENTS = 16;

    protected const int TRANSPARENT = 0x7F000000;

    protected const int STEPS = 64;

    public function draw(Canvas $canvas): string
    {
        $scale = $canvas->supersample();
        $pixels = $canvas->extent * $scale;
        $image = $this->composite($canvas, $pixels, $scale);
        $output = $this->image($canvas->size, $canvas->size, self::TRANSPARENT);

        imagecopyresampled($output, $image, 0, 0, 0, 0, $canvas->size, $canvas->size, $pixels, $pixels);

        ob_start();
        imagepng($output);

        return (string) ob_get_clean();
    }

    /**
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     */
    protected function image(int $width, int $height, int $color): GdImage
    {
        $image = imagecreatetruecolor($width, $height);

        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $color);

        return $image;
    }

    /**
     * @param  int<1, max>  $pixels
     */
    protected function composite(Canvas $canvas, int $pixels, int $scale): GdImage
    {
        $image = $this->image($pixels, $pixels, $this->color($canvas->background));
        $scratch = $this->image($pixels, $pixels, self::TRANSPARENT);

        imagealphablending($image, true);

        collect($canvas->layers)->each(function (Layer $layer) use ($image, $scratch, $canvas, $pixels, $scale): void {
            $this->layer($scratch, $layer, $canvas, $pixels, $scale);
            imagecopy($image, $scratch, 0, 0, 0, 0, $pixels, $pixels);
        });

        return $image;
    }

    /**
     * @param  int<1, max>  $pixels
     */
    protected function layer(GdImage $scratch, Layer $layer, Canvas $canvas, int $pixels, int $scale): void
    {
        $paint = $layer->paint;

        $this->guard($layer->path);
        imagefilledrectangle($scratch, 0, 0, $pixels - 1, $pixels - 1, self::TRANSPARENT);

        if (! $paint instanceof LinearGradient && ! $paint instanceof RadialGradient) {
            $this->fill($scratch, $layer->path, $scale, $this->color($paint));

            return;
        }

        $gradient = $paint->space === Space::Symbol
            ? $this->gradient($paint, $pixels, $pixels, array_map(fn (int $value) => $value * $scale, [$canvas->margin, $canvas->margin, $canvas->extent - 2 * $canvas->margin, $canvas->extent - 2 * $canvas->margin]))
            : $this->image($pixels, $pixels, self::TRANSPARENT);

        imagesettile($scratch, $gradient);
        $paint->space === Space::Symbol ? $this->fill($scratch, $layer->path, $scale, IMG_COLOR_TILED) : $this->shapes($scratch, $gradient, $layer->path, $paint, $scale);
    }

    protected function fill(GdImage $scratch, Path $path, int $scale, int $color): void
    {
        $this->subpaths($path)->each(function (array $subpath) use ($scratch, $color, $scale): void {
            imagefilledpolygon($scratch, $this->pixels($subpath['points'], $subpath['area'], $scale), $subpath['area'] > 0 ? $color : self::TRANSPARENT);
        });
    }

    protected function shapes(GdImage $scratch, GdImage $gradient, Path $path, LinearGradient|RadialGradient $paint, int $scale): void
    {
        $tiles = $path->shapes()
            ->map(fn (Path $shape) => $shape->bounds())
            ->keyBy(fn (array $bounds) => $this->key($bounds, $scale))
            ->collect()
            ->map(function (array $bounds) use ($paint, $scale): GdImage {
                [, , $width, $height] = $this->box($bounds, $scale);

                return $this->gradient($paint, $width, $height, [0, 0, $width, $height]);
            });

        $path->shapes()->each(function (Path $shape) use ($scratch, $gradient, $tiles, $scale): void {
            [$left, $top, $width, $height] = $this->box($shape->bounds(), $scale);

            imagecopy($gradient, $tiles[$this->key($shape->bounds(), $scale)], $left, $top, 0, 0, $width, $height);
            $this->fill($scratch, $shape, $scale, IMG_COLOR_TILED);
        });
    }

    /**
     * @param  array{float, float, float, float}  $bounds
     */
    protected function key(array $bounds, int $scale): string
    {
        [, , $width, $height] = $this->box($bounds, $scale);

        return "{$width}x{$height}";
    }

    /**
     * @param  array{float, float, float, float}  $bounds
     * @return array{int, int, int<1, max>, int<1, max>}
     */
    protected function box(array $bounds, int $scale): array
    {
        [$left, $top, $right, $bottom] = array_map(fn (float $value) => (int) round($value * $scale), $bounds);

        return [$left, $top, max(1, $right - $left), max(1, $bottom - $top)];
    }

    /**
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     * @param  array{float|int, float|int, float|int, float|int}  $box
     */
    protected function gradient(LinearGradient|RadialGradient $paint, int $width, int $height, array $box): GdImage
    {
        $image = $this->image($width, $height, $this->color(Stop::colorAt($paint->stops, $paint instanceof LinearGradient ? 0.0 : 1.0)));

        $paint instanceof LinearGradient ? $this->bands($image, $paint, $box) : $this->rings($image, $paint, $box);

        return $image;
    }

    /**
     * @param  array{float|int, float|int, float|int, float|int}  $box
     */
    protected function bands(GdImage $image, LinearGradient $paint, array $box): void
    {
        [$x, $y, $width, $height] = $box;
        $cos = cos(deg2rad($paint->angle));
        $sin = sin(deg2rad($paint->angle));
        $length = (abs($cos) + abs($sin)) / hypot($cos / $width, $sin / $height);
        $normal = [$cos / $width / (abs($cos) + abs($sin)) * $length, $sin / $height / (abs($cos) + abs($sin)) * $length];
        $centre = [$x + $width / 2, $y + $height / 2];
        $far = imagesx($image) + imagesy($image);
        $steps = max(self::STEPS, (int) ceil($length));

        collect(range(0, $steps))->each(function (int $step) use ($image, $paint, $length, $normal, $centre, $far, $steps): void {
            $near = $step === 0 ? -$far : (($step - 0.5) / $steps - 0.5) * $length;
            $distant = $step === $steps ? $far : (($step + 0.5) / $steps - 0.5) * $length;

            imagefilledpolygon($image, array_map(fn (float $value) => (int) round($value), [
                $centre[0] + $normal[0] * $near - $normal[1] * $far, $centre[1] + $normal[1] * $near + $normal[0] * $far,
                $centre[0] + $normal[0] * $near + $normal[1] * $far, $centre[1] + $normal[1] * $near - $normal[0] * $far,
                $centre[0] + $normal[0] * $distant + $normal[1] * $far, $centre[1] + $normal[1] * $distant - $normal[0] * $far,
                $centre[0] + $normal[0] * $distant - $normal[1] * $far, $centre[1] + $normal[1] * $distant + $normal[0] * $far,
            ]), $this->color(Stop::colorAt($paint->stops, $step / $steps)));
        });
    }

    /**
     * @param  array{float|int, float|int, float|int, float|int}  $box
     */
    protected function rings(GdImage $image, RadialGradient $paint, array $box): void
    {
        [$x, $y, $width, $height] = $box;

        collect(range(self::STEPS - 1, 0))->each(function (int $step) use ($image, $paint, $x, $y, $width, $height): void {
            imagefilledellipse(
                $image,
                (int) round($x + $paint->centerX * $width),
                (int) round($y + $paint->centerY * $height),
                (int) round(2 * $paint->radius * $width * ($step + 0.5) / self::STEPS),
                (int) round(2 * $paint->radius * $height * ($step + 0.5) / self::STEPS),
                $this->color(Stop::colorAt($paint->stops, $step / self::STEPS)),
            );
        });
    }

    protected function guard(Path $path): void
    {
        $outlines = $this->subpaths($path)
            ->map(fn (array $subpath) => ['count' => count($subpath['points']), 'area' => $subpath['area'], 'bounds' => $subpath['bounds']])
            ->collect();

        if (! $outlines->every(fn (array $outline, int $index) => $outline['count'] >= 3 && ($outline['area'] > 0 || $this->fits($outlines->take($index), $outline)))) {
            throw UnsupportedShape::for();
        }
    }

    /**
     * @return LazyCollection<int, array{points: list<array{float, float}>, area: float, bounds: array{float, float, float, float}}>
     */
    protected function subpaths(Path $path): LazyCollection
    {
        return $path->subpaths()
            ->map(fn (Path $subpath) => array_reduce($subpath->operations(), fn (array $points, Operation $operation) => $this->points($points, $operation), []))
            ->map(fn (array $points) => ['points' => $points, 'area' => $this->area($points), 'bounds' => $this->bounds($points)]);
    }

    /**
     * @param  Collection<int, array{count: int, area: float, bounds: array{float, float, float, float}}>  $earlier
     * @param  array{count: int, area: float, bounds: array{float, float, float, float}}  $hole
     */
    protected function fits(Collection $earlier, array $hole): bool
    {
        $parent = $earlier->filter(fn (array $subpath) => $subpath['area'] > 0)->keys()->last();

        return $parent !== null
            && $this->within($hole['bounds'], $earlier[$parent]['bounds'])
            && $earlier->except([$parent])->every(fn (array $subpath) => ! $this->overlaps($hole['bounds'], $subpath['bounds']));
    }

    /**
     * @param  array{float, float, float, float}  $inner
     * @param  array{float, float, float, float}  $outer
     */
    protected function within(array $inner, array $outer): bool
    {
        return $outer[0] <= $inner[0] && $outer[1] <= $inner[1] && $inner[2] <= $outer[2] && $inner[3] <= $outer[3];
    }

    /**
     * @param  array{float, float, float, float}  $first
     * @param  array{float, float, float, float}  $second
     */
    protected function overlaps(array $first, array $second): bool
    {
        return $first[0] < $second[2] && $second[0] < $first[2] && $first[1] < $second[3] && $second[1] < $first[3];
    }

    /**
     * @param  list<array{float, float}>  $points
     * @return array{float, float, float, float}
     */
    protected function bounds(array $points): array
    {
        return [min(INF, ...array_column($points, 0)), min(INF, ...array_column($points, 1)), max(-INF, ...array_column($points, 0)), max(-INF, ...array_column($points, 1))];
    }

    /**
     * @param  list<array{float, float}>  $points
     * @return list<array{float, float}>
     */
    protected function points(array $points, Operation $operation): array
    {
        return match (true) {
            $operation instanceof Move, $operation instanceof Line => [...$points, [$operation->x, $operation->y]],
            $operation instanceof Curve => [...$points, ...$this->flatten(array_last($points) ?? throw UnsupportedShape::for(), $operation)],
            default => $points,
        };
    }

    /**
     * @param  array{float, float}  $start
     * @return list<array{float, float}>
     */
    protected function flatten(array $start, Curve $curve): array
    {
        return array_map(fn (int $step) => $this->bezier($start, $curve, $step / self::SEGMENTS), range(1, self::SEGMENTS));
    }

    /**
     * @param  array{float, float}  $start
     * @return array{float, float}
     */
    protected function bezier(array $start, Curve $curve, float $t): array
    {
        $u = 1 - $t;

        return [
            $u ** 3 * $start[0] + 3 * $u ** 2 * $t * $curve->x1 + 3 * $u * $t ** 2 * $curve->x2 + $t ** 3 * $curve->x,
            $u ** 3 * $start[1] + 3 * $u ** 2 * $t * $curve->y1 + 3 * $u * $t ** 2 * $curve->y2 + $t ** 3 * $curve->y,
        ];
    }

    /**
     * @param  list<array{float, float}>  $points
     */
    protected function area(array $points): float
    {
        return collect($points)->reduce(fn (float $area, array $point, int $index) => $area + $point[0] * $points[($index + 1) % count($points)][1] - $points[($index + 1) % count($points)][0] * $point[1], 0.0);
    }

    /**
     * @param  list<array{float, float}>  $points
     * @return array<int, int>
     */
    protected function pixels(array $points, float $area, int $scale): array
    {
        $scaled = array_map(fn (array $point) => [(int) round($point[0] * $scale), (int) round($point[1] * $scale)], $points);
        $bottom = max(PHP_INT_MIN, ...array_column($scaled, 1));
        $count = count($scaled);

        return collect($scaled)->flatMap(fn (array $point, int $index) => [
            $this->onRightEdge($area, $scaled[($index + $count - 1) % $count], $point, $scaled[($index + 1) % $count]) ? $point[0] - 1 : $point[0],
            $point[1] === $bottom ? $point[1] - 1 : $point[1],
        ])->all();
    }

    /**
     * @param  array{int, int}  $previous
     * @param  array{int, int}  $point
     * @param  array{int, int}  $next
     */
    protected function onRightEdge(float $area, array $previous, array $point, array $next): bool
    {
        return $area * ($point[1] - $previous[1]) > 0 || $area * ($next[1] - $point[1]) > 0;
    }

    protected function color(Paint $paint): int
    {
        return $paint instanceof Color
            ? (int) round((255 - $paint->alpha) * 127 / 255) << 24 | $paint->red << 16 | $paint->green << 8 | $paint->blue
            : throw UnsupportedPaint::for($paint);
    }
}

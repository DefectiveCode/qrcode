<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render\Backend;

use GdImage;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Render\Line;
use DefectiveCode\QrCode\Render\Move;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Curve;
use DefectiveCode\QrCode\Render\Layer;
use DefectiveCode\QrCode\Render\Paint;
use Illuminate\Support\LazyCollection;
use DefectiveCode\QrCode\Render\Canvas;
use DefectiveCode\QrCode\Render\Operation;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;
use DefectiveCode\QrCode\Exceptions\UnsupportedShape;

class GdBackend implements Backend
{
    protected const int SEGMENTS = 16;

    protected const int TRANSPARENT = 0x7F000000;

    public function draw(Canvas $canvas): string
    {
        $scale = $canvas->supersample();
        $pixels = $canvas->extent * $scale;
        $image = $this->composite($canvas, $pixels, $scale);
        $output = $this->image($canvas->size, self::TRANSPARENT);

        imagecopyresampled($output, $image, 0, 0, 0, 0, $canvas->size, $canvas->size, $pixels, $pixels);

        ob_start();
        imagepng($output);

        return (string) ob_get_clean();
    }

    /**
     * @param  int<1, max>  $pixels
     */
    protected function image(int $pixels, int $color): GdImage
    {
        $image = imagecreatetruecolor($pixels, $pixels);

        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefilledrectangle($image, 0, 0, $pixels - 1, $pixels - 1, $color);

        return $image;
    }

    /**
     * @param  int<1, max>  $pixels
     */
    protected function composite(Canvas $canvas, int $pixels, int $scale): GdImage
    {
        $image = $this->image($pixels, $this->color($canvas->background));
        $scratch = $this->image($pixels, self::TRANSPARENT);

        imagealphablending($image, true);

        collect($canvas->layers)->each(function (Layer $layer) use ($image, $scratch, $pixels, $scale): void {
            $this->layer($scratch, $layer, $pixels, $scale);
            imagecopy($image, $scratch, 0, 0, 0, 0, $pixels, $pixels);
        });

        return $image;
    }

    /**
     * @param  int<1, max>  $pixels
     */
    protected function layer(GdImage $scratch, Layer $layer, int $pixels, int $scale): void
    {
        $color = $this->color($layer->paint);

        $this->guard($layer->path);
        imagefilledrectangle($scratch, 0, 0, $pixels - 1, $pixels - 1, self::TRANSPARENT);

        $this->subpaths($layer->path)->each(function (array $subpath) use ($scratch, $color, $scale): void {
            imagefilledpolygon($scratch, $this->pixels($subpath['points'], $subpath['area'], $scale), $subpath['area'] > 0 ? $color : self::TRANSPARENT);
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
        return LazyCollection::make($path->operations())
            ->chunkWhile(fn (Operation $operation) => ! $operation instanceof Move)
            ->map(fn (LazyCollection $subpath) => $subpath->reduce(fn (array $points, Operation $operation) => $this->points($points, $operation), []))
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

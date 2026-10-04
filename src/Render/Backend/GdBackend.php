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
use DefectiveCode\QrCode\Render\Canvas;
use DefectiveCode\QrCode\Render\Operation;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;

class GdBackend implements Backend
{
    protected const int SEGMENTS = 8;

    protected const int TRANSPARENT = 0x7F000000;

    public function draw(Canvas $canvas): string
    {
        $scale = max(1, (int) ceil(2 * $canvas->size / $canvas->extent));
        $pixels = $canvas->extent * $scale;
        $image = $this->image($pixels, $this->color($canvas->background));
        $output = $this->image($canvas->size, self::TRANSPARENT);

        imagealphablending($image, true);

        collect($canvas->layers)->each(function (Layer $layer) use ($image, $pixels, $scale): void {
            imagecopy($image, $this->layer($layer, $pixels, $scale), 0, 0, 0, 0, $pixels, $pixels);
        });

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
    protected function layer(Layer $layer, int $pixels, int $scale): GdImage
    {
        $color = $this->color($layer->paint);
        $image = $this->image($pixels, self::TRANSPARENT);

        $this->subpaths($layer->path)->each(function (array $points) use ($image, $color, $scale): void {
            imagefilledpolygon($image, $this->pixels($points, $scale), $this->area($points) > 0 ? $color : self::TRANSPARENT);
        });

        return $image;
    }

    /**
     * @return Collection<int, list<array{float, float}>>
     */
    protected function subpaths(Path $path): Collection
    {
        return collect($path->operations())
            ->chunkWhile(fn (Operation $operation) => ! $operation instanceof Move)
            ->map(fn (Collection $subpath) => $subpath->reduce(fn (array $points, Operation $operation) => $this->points($points, $operation), []));
    }

    /**
     * @param  list<array{float, float}>  $points
     * @return list<array{float, float}>
     */
    protected function points(array $points, Operation $operation): array
    {
        return match (true) {
            $operation instanceof Move, $operation instanceof Line => [...$points, [$operation->x, $operation->y]],
            $operation instanceof Curve => [...$points, ...$this->flatten($points[count($points) - 1], $operation)],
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
    protected function pixels(array $points, int $scale): array
    {
        return collect($points)->flatMap(fn (array $point) => [(int) round($point[0] * $scale), (int) round($point[1] * $scale)])->all();
    }

    protected function color(Paint $paint): int
    {
        return $paint instanceof Color
            ? (int) round((255 - $paint->alpha) * 127 / 255) << 24 | $paint->red << 16 | $paint->green << 8 | $paint->blue
            : throw UnsupportedPaint::for($paint);
    }
}

<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render\Backend;

use GdImage;
use RoundingMode;
use UnhandledMatchError;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use DefectiveCode\QrCode\Shared\Memory;
use DefectiveCode\QrCode\Encoder\Render\Line;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Move;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Encoder\Render\Close;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Curve;
use DefectiveCode\QrCode\Encoder\Render\Layer;
use DefectiveCode\QrCode\Encoder\Render\Paint;
use DefectiveCode\QrCode\Encoder\Render\Space;
use DefectiveCode\QrCode\Encoder\Render\Canvas;
use DefectiveCode\QrCode\Encoder\Render\Format;
use DefectiveCode\QrCode\Encoder\Render\Gradient;
use DefectiveCode\QrCode\Encoder\Render\Operation;
use DefectiveCode\QrCode\Encoder\Render\ImagePaint;
use DefectiveCode\QrCode\Encoder\Render\ImageStyle;
use DefectiveCode\QrCode\Encoder\Render\Resolution;
use DefectiveCode\QrCode\Encoder\Render\Formats\Bmp;
use DefectiveCode\QrCode\Encoder\Render\Formats\Gif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\Formats\Avif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Encoder\Render\Formats\WebP;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;
use DefectiveCode\QrCode\Exceptions\UnsupportedShape;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;
use DefectiveCode\QrCode\Encoder\Render\LinearGradient;
use DefectiveCode\QrCode\Encoder\Render\RadialGradient;
use DefectiveCode\QrCode\Encoder\Render\HalftoneSurrounds;

class GdBackend implements Backend
{
    use Boxes;

    protected const int WEBP_SIDE = 16383;

    protected const int PIXEL_BYTES = 4;

    protected const int SEGMENTS = 16;

    protected const int TRANSPARENT = 0x7F000000;

    protected const int STEPS = 64;

    protected const int RINGS = 256;

    protected const int SIDES = 360;

    public function supports(Format $format): bool
    {
        if (! extension_loaded('gd')) {
            return false;
        }

        $type = match (true) {
            $format instanceof Png => IMG_PNG,
            $format instanceof Jpeg => IMG_JPG,
            $format instanceof WebP => IMG_WEBP,
            $format instanceof Avif => IMG_AVIF,
            $format instanceof Gif => IMG_GIF,
            $format instanceof Bmp => IMG_BMP,
            default => 0,
        };

        return (imagetypes() & $type) !== 0
            && (! ($format instanceof WebP || $format instanceof Avif) || @$this->bytes($this->image(1, 1, self::TRANSPARENT), $format) !== '');
    }

    public function draw(Canvas $canvas, Format $format): string
    {
        if (! $this->supports($format)) {
            throw UnsupportedFormat::on($this, $format);
        }

        if ($format instanceof WebP && $canvas->size > self::WEBP_SIDE) {
            throw UnsupportedFormat::dimensions($format, $canvas->size, self::WEBP_SIDE);
        }

        $this->reserve($canvas, $format);

        $bytes = $this->bytes($this->downscale($canvas), $format);

        return $bytes !== '' ? $bytes : throw UnsupportedFormat::on($this, $format);
    }

    protected function reserve(Canvas $canvas, Format $format): void
    {
        $pixels = $canvas->extent * $canvas->supersample();
        $buffers = 2 + (collect($canvas->layers)->contains(fn (Layer $layer) => $layer->paint instanceof ImagePaint || ($layer->paint instanceof Gradient && $layer->paint->space === Space::Symbol)) ? 1 : 0)
            + (collect($canvas->layers)->contains(fn (Layer $layer) => $layer->paint instanceof Gradient && $layer->paint->space === Space::Shape) ? 2 : 0);
        $outputs = $format instanceof Gif ? 2 : 1;

        $needed = self::PIXEL_BYTES * ($buffers * $pixels ** 2 + $outputs * $canvas->size ** 2);

        if ($needed > $free = Memory::free()) {
            throw UnsupportedFormat::memory($format, $canvas->size, $needed, $free);
        }
    }

    protected function downscale(Canvas $canvas): GdImage
    {
        $scale = $canvas->supersample();
        $pixels = $canvas->extent * $scale;
        $image = $this->composite($canvas, $pixels, $scale);
        $output = $this->image($canvas->size, $canvas->size, self::TRANSPARENT);

        imagecopyresampled($output, $image, 0, 0, 0, 0, $canvas->size, $canvas->size, $pixels, $pixels);

        return $output;
    }

    protected function bytes(GdImage $image, Format $format): string
    {
        ob_start();

        try {
            match (true) {
                $format instanceof Png => imagepng($this->resolution($image, $format), null, $format->compression),
                $format instanceof Jpeg => imagejpeg($this->interlace($this->resolution($image, $format), $format), null, $format->quality),
                $format instanceof WebP => imagewebp($image, null, $format->quality ?? IMG_WEBP_LOSSLESS),
                $format instanceof Avif => imageavif($image, null, $format->quality, 9 - $format->effort),
                $format instanceof Gif => imagegif($this->palette($image, $format)),
                $format instanceof Bmp => imagebmp($image, null, true),
                default => throw UnsupportedFormat::on($this, $format),
            };
        } finally {
            $bytes = (string) ob_get_clean();
        }

        return $bytes;
    }

    protected function resolution(GdImage $image, Format $format): GdImage
    {
        if (! $format instanceof Resolution) {
            return $image;
        }

        imageresolution($image, $format->dpi, $format->dpi);

        return $image;
    }

    protected function interlace(GdImage $image, Jpeg $format): GdImage
    {
        imageinterlace($image, $format->progressive);

        return $image;
    }

    protected function palette(GdImage $image, Gif $format): GdImage
    {
        $palette = $this->image(imagesx($image), imagesy($image), self::TRANSPARENT);

        imagecopy($palette, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
        imagetruecolortopalette($palette, $format->dither, 256);
        imagecolormatch($image, $palette);

        return $palette;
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
        [$x, $y, $size] = $canvas->symbol($scale);
        $source = $canvas->textureSource();

        imagealphablending($image, true);

        $canvas->paintRuns()
            ->each(function (Collection $run) use ($image, $scratch, $pixels, $scale, $x, $y, $size, $source): void {
                $paint = $run->firstOrFail()->paint;

                if ($paint instanceof Logo) {
                    $this->logo($image, $paint, $run, $scale);

                    return;
                }

                $tile = match (true) {
                    $paint instanceof ImagePaint => $this->texture($source($paint), $paint->style, $pixels, [$x, $y, $size]),
                    $paint instanceof Gradient && $paint->space === Space::Symbol => $this->gradient($paint, $pixels, $pixels, [$x, $y, $size, $size], $this->clip($run, $pixels, $scale)),
                    default => null,
                };

                $run->each(function (Layer $layer) use ($image, $scratch, $tile, $pixels, $scale): void {
                    $this->layer($scratch, $layer, $tile, $pixels, $scale);
                    imagecopy($image, $scratch, 0, 0, 0, 0, $pixels, $pixels);
                });
            });

        return $image;
    }

    /**
     * @param  int<1, max>  $pixels
     */
    protected function layer(GdImage $scratch, Layer $layer, ?GdImage $tile, int $pixels, int $scale): void
    {
        $paint = $layer->paint;
        $drawn = collect();

        imagefilledrectangle($scratch, 0, 0, $pixels - 1, $pixels - 1, self::TRANSPARENT);

        if ($tile !== null) {
            imagesettile($scratch, $tile);
            $this->fill($scratch, $layer->path, $scale, IMG_COLOR_TILED, $drawn);
            imagesettile($scratch, $scratch);

            return;
        }

        if (! $paint instanceof Gradient) {
            $this->fill($scratch, $layer->path, $scale, $this->color($paint), $drawn);

            return;
        }

        $this->shapes($scratch, $layer->path, $paint, $pixels, $scale, $drawn);
    }

    /**
     * @param  Collection<int, array{area: float, bounds: array{float, float, float, float}}>  $drawn
     */
    protected function fill(GdImage $scratch, Path $path, int $scale, int $color, Collection $drawn): void
    {
        foreach ($this->subpaths($path) as $subpath) {
            if ($path::class === HalftoneSurrounds::class && $subpath['area'] > 0) {
                $drawn = collect();
            }

            $this->guard($subpath, $drawn);
            imagefilledpolygon($scratch, $this->pixels($subpath['points'], $subpath['area'], $scale), $subpath['area'] > 0 ? $color : self::TRANSPARENT);
            $drawn->push(['area' => $subpath['area'], 'bounds' => $subpath['bounds']]);
        }
    }

    /**
     * @param  int<1, max>  $pixels
     * @param  Collection<int, array{area: float, bounds: array{float, float, float, float}}>  $drawn
     */
    protected function shapes(GdImage $scratch, Path $path, Gradient $paint, int $pixels, int $scale, Collection $drawn): void
    {
        $source = $this->image($pixels, $pixels, self::TRANSPARENT);
        $shapes = $path->shapes()->map(fn (Path $shape) => [$shape, $shape->box($scale)])->collect();
        /** @var Collection<int, array{int, int, int<1, max>, int<1, max>}> $boxes */
        $boxes = $shapes->map(fn (array $shape) => $shape[1]);
        $tiles = $this->cached($boxes, $pixels ** 2)
            ->map(fn (array $box) => $this->tile($paint, $box));

        imagesettile($scratch, $source);

        $shapes->each(function (array $shape) use ($scratch, $source, $paint, $tiles, $scale, $drawn): void {
            /** @var array{int, int, int<1, max>, int<1, max>} $box */
            [$outline, $box] = $shape;
            [$left, $top, $width, $height] = $box;

            imagecopy($source, $tiles["{$width}x{$height}"] ?? $this->tile($paint, $box), $left, $top, 0, 0, $width, $height);
            $this->fill($scratch, $outline, $scale, IMG_COLOR_TILED, $drawn);
        });

        imagesettile($scratch, $scratch);
    }

    /**
     * @param  Collection<int, array{int, int, int<1, max>, int<1, max>}>  $boxes
     * @return Collection<non-falsy-string&lowercase-string, array{int, int, int<1, max>, int<1, max>}>
     */
    protected function cached(Collection $boxes, int $budget): Collection
    {
        return $boxes
            ->keyBy(fn (array $box) => "{$box[2]}x{$box[3]}")
            ->sortBy(fn (array $box) => $box[2] * $box[3])
            ->takeWhile(function (array $box) use (&$budget): bool {
                $budget -= $box[2] * $box[3];

                return $budget >= 0;
            });
    }

    /**
     * @param  array{int, int, int<1, max>, int<1, max>}  $box
     */
    protected function tile(Gradient $paint, array $box): GdImage
    {
        [, , $width, $height] = $box;

        return $this->gradient($paint, $width, $height, [0, 0, $width, $height], [0, 0, $width, $height]);
    }

    /**
     * @param  int<1, max>  $pixels
     * @param  array{int, int, int}  $symbol
     */
    protected function texture(GdImage $texture, ImageStyle $style, int $pixels, array $symbol): GdImage
    {
        [$x, $y, $size] = $symbol;
        $image = $this->image($pixels, $pixels, self::TRANSPARENT);
        $copy = $style === ImageStyle::Mosaic ? imagecopyresized(...) : imagecopyresampled(...);

        $copy($image, $texture, $x, $y, 0, 0, $size, $size, imagesx($texture), imagesy($texture));

        return $image;
    }

    /**
     * @param  Collection<int, Layer>  $run
     */
    protected function logo(GdImage $image, Logo $logo, Collection $run, int $scale): void
    {
        $raster = $logo->raster();

        $run->each(function (Layer $layer) use ($image, $raster, $scale): void {
            [$left, $top, $width, $height] = $layer->path->box($scale);

            imagecopyresampled($image, $raster, $left, $top, 0, 0, $width, $height, imagesx($raster), imagesy($raster));
        });
    }

    /**
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     * @param  array{float|int, float|int, float|int, float|int}  $box
     * @param  array{int, int, int, int}  $clip
     */
    protected function gradient(Gradient $paint, int $width, int $height, array $box, array $clip): GdImage
    {
        $image = $this->image($width, $height, self::TRANSPARENT);
        [$left, $top, $right, $bottom] = $clip;

        imagesetclip($image, $left, $top, $right - 1, $bottom - 1);

        if ($paint instanceof LinearGradient) {
            $this->bands($image, $paint, $box);

            return $image;
        }

        if (! $paint instanceof RadialGradient) {
            throw UnsupportedPaint::for($paint);
        }

        $this->rings($image, $paint, $box, $clip);

        return $image;
    }

    /**
     * @param  array{float|int, float|int, float|int, float|int}  $box
     */
    protected function bands(GdImage $image, LinearGradient $paint, array $box): void
    {
        [$x, $y, $width, $height] = $box;
        [$length, $normalX, $normalY] = $paint->axis($width, $height);
        $centre = [$x + $width / 2, $y + $height / 2];
        $far = imagesx($image) + imagesy($image);
        $steps = max(self::STEPS, (int) ceil($length));

        collect(range(0, $steps))->each(function (int $step) use ($image, $paint, $length, $normalX, $normalY, $centre, $far, $steps): void {
            $near = $step === 0 ? -$far : (($step - 0.5) / $steps - 0.5) * $length;
            $distant = $step === $steps ? $far : (($step + 0.5) / $steps - 0.5) * $length;

            imagefilledpolygon($image, array_map(fn (float $value) => (int) round($value), [
                $centre[0] + $normalX * $near - $normalY * $far, $centre[1] + $normalY * $near + $normalX * $far,
                $centre[0] + $normalX * $near + $normalY * $far, $centre[1] + $normalY * $near - $normalX * $far,
                $centre[0] + $normalX * $distant + $normalY * $far, $centre[1] + $normalY * $distant - $normalX * $far,
                $centre[0] + $normalX * $distant - $normalY * $far, $centre[1] + $normalY * $distant + $normalX * $far,
            ]), $this->color($paint->colorAt($step / $steps)));
        });
    }

    /**
     * @param  array{float|int, float|int, float|int, float|int}  $box
     * @param  array{int, int, int, int}  $clip
     */
    protected function rings(GdImage $image, RadialGradient $paint, array $box, array $clip): void
    {
        [$x, $y, $width, $height] = $box;
        [$left, $top, $right, $bottom] = $clip;
        [$centreX, $centreY] = [$x + $paint->centreX * $width, $y + $paint->centreY * $height];
        [$radiusX, $radiusY] = [$paint->radius * $width, $paint->radius * $height];
        $steps = (int) max(self::STEPS, min(self::RINGS, ceil(max($radiusX, $radiusY))));
        $far = max(array_map(fn (array $corner) => hypot(($corner[0] - $centreX) / $radiusX, ($corner[1] - $centreY) / $radiusY), [[$left, $top], [$right, $top], [$left, $bottom], [$right, $bottom]]));
        $near = hypot((max($left, min($right, $centreX)) - $centreX) / $radiusX, (max($top, min($bottom, $centreY)) - $centreY) / $radiusY);
        $outer = (int) min($steps, max(0, ceil($far * $steps - 0.5)));
        $inner = (int) max(0, ceil($near * $steps - 0.5));

        imagefilledrectangle($image, $left, $top, $right - 1, $bottom - 1, $this->color($paint->colorAt($outer / $steps)));

        if ($outer <= $inner) {
            return;
        }

        $unit = array_map(fn (int $side) => [cos(2 * M_PI * $side / self::SIDES), sin(2 * M_PI * $side / self::SIDES)], range(0, self::SIDES - 1));

        collect(range($outer - 1, $inner))->each(function (int $step) use ($image, $paint, $centreX, $centreY, $radiusX, $radiusY, $steps, $unit): void {
            imagefilledpolygon($image, array_merge(...array_map(fn (array $point) => [
                (int) round($centreX - 0.5 + $point[0] * $radiusX * ($step + 0.5) / $steps),
                (int) round($centreY - 0.5 + $point[1] * $radiusY * ($step + 0.5) / $steps),
            ], $unit)), $this->color($paint->colorAt($step / $steps)));
        });
    }

    /**
     * @param  Collection<int, Layer>  $run
     * @param  int<1, max>  $pixels
     * @return array{int, int, int, int}
     */
    protected function clip(Collection $run, int $pixels, int $scale): array
    {
        $edges = $run->map(fn (Layer $layer) => $layer->path->device($scale, $pixels - 1))->all();

        return [min($pixels - 1, ...array_column($edges, 0)), min($pixels - 1, ...array_column($edges, 1)), max(0, ...array_column($edges, 2)) + 1, max(0, ...array_column($edges, 3)) + 1];
    }

    /**
     * @param  array{points: list<array{float, float}>, area: float, bounds: array{float, float, float, float}}  $subpath
     * @param  Collection<int, array{area: float, bounds: array{float, float, float, float}}>  $drawn
     */
    protected function guard(array $subpath, Collection $drawn): void
    {
        if (count($subpath['points']) < 3 || ($subpath['area'] <= 0 && ! $this->fits($drawn, $subpath['bounds']))) {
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
            ->map(fn (array $points) => ['points' => $points, 'area' => Path::shoelace($points), 'bounds' => $this->bounds($points)]);
    }

    /**
     * @param  Collection<int, array{area: float, bounds: array{float, float, float, float}}>  $earlier
     * @param  array{float, float, float, float}  $hole
     */
    protected function fits(Collection $earlier, array $hole): bool
    {
        $parent = $earlier->filter(fn (array $subpath) => $subpath['area'] > 0)->keys()->last();

        return $parent !== null
            && $this->within($hole, $earlier[$parent]['bounds'])
            && $earlier->except([$parent])->every(fn (array $subpath) => ! $this->overlaps($hole, $subpath['bounds']));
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
            $operation instanceof Close => $points,
            default => throw new UnhandledMatchError,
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
     * @return array<int, int>
     */
    protected function pixels(array $points, float $area, int $scale): array
    {
        $scaled = array_map(fn (array $point) => [(int) round($point[0] * $scale), (int) round($point[1] * $scale)], $points);
        $bottom = max(PHP_INT_MIN, ...array_column($scaled, 1));
        $count = count($scaled);

        return collect($scaled)->flatMap(fn (array $point, int $index) => $this->vertex(
            $area,
            $scaled[($index + $count - 1) % $count],
            $point[1] === $bottom ? [$point[0], $point[1] - 1] : $point,
            $point,
            $scaled[($index + 1) % $count],
            (int) round($points[$index][0] * $scale, 0, RoundingMode::HalfTowardsZero),
        ))->all();
    }

    /**
     * @param  array{int, int}  $previous
     * @param  array{int, int}  $placed
     * @param  array{int, int}  $point
     * @param  array{int, int}  $next
     * @return list<int>
     */
    protected function vertex(float $area, array $previous, array $placed, array $point, array $next, int $leftEdge): array
    {
        $arriving = $area * ($point[1] - $previous[1]) > 0;
        $leaving = $area * ($next[1] - $point[1]) > 0;

        return $arriving !== $leaving && $previous[1] !== $point[1] && $next[1] !== $point[1]
            ? [$arriving ? $placed[0] - 1 : $leftEdge, $placed[1], $leaving ? $placed[0] - 1 : $leftEdge, $placed[1]]
            : [$placed[0] - (int) ($arriving || $leaving), $placed[1]];
    }

    protected function color(Paint $paint): int
    {
        return $paint instanceof Color
            ? (int) round((255 - $paint->alpha) * 127 / 255) << 24 | $paint->red << 16 | $paint->green << 8 | $paint->blue
            : throw UnsupportedPaint::for($paint);
    }
}

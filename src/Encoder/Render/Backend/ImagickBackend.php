<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render\Backend;

use Imagick;
use Throwable;
use ImagickDraw;
use ImagickPixel;
use ImagickException;
use UnhandledMatchError;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Encoder\Render\Line;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Move;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Shared\Image\Bitmap;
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
use DefectiveCode\QrCode\Encoder\Render\Signature;
use DefectiveCode\QrCode\Encoder\Render\ImagePaint;
use DefectiveCode\QrCode\Encoder\Render\ImageStyle;
use DefectiveCode\QrCode\Encoder\Render\Resolution;
use DefectiveCode\QrCode\Encoder\Render\Formats\Bmp;
use DefectiveCode\QrCode\Encoder\Render\Formats\Gif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\Formats\Avif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Encoder\Render\Formats\Tiff;
use DefectiveCode\QrCode\Encoder\Render\Formats\WebP;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;
use DefectiveCode\QrCode\Encoder\Render\LinearGradient;
use DefectiveCode\QrCode\Encoder\Render\RadialGradient;
use DefectiveCode\QrCode\Encoder\Render\Formats\TiffCompression;

class ImagickBackend implements Backend
{
    protected const int LOOKUP = 256;

    protected const int MINIMUM = 0x700;

    public static function current(): bool
    {
        return static::version() >= self::MINIMUM;
    }

    public function supports(Format $format): bool
    {
        return extension_loaded('imagick')
            && Rescue::from(UnsupportedFormat::class, fn () => $this->encode($this->image(1, 1, new ImagickPixel('transparent')), $format) !== '', false);
    }

    public function draw(Canvas $canvas, Format $format): string
    {
        if (! static::current()) {
            throw UnsupportedFormat::imageMagick6();
        }

        $locale = (string) setlocale(LC_NUMERIC, '0');

        setlocale(LC_NUMERIC, 'C');

        try {
            return $this->encode($this->raster($canvas), $format);
        } finally {
            setlocale(LC_NUMERIC, $locale);
        }
    }

    protected static function version(): int
    {
        return Imagick::getVersion()['versionNumber'];
    }

    protected function raster(Canvas $canvas): Imagick
    {
        $scale = $canvas->supersample();
        $pixels = $canvas->extent * $scale;
        $image = $this->image($pixels, $pixels, $this->pixel($canvas->background));

        collect($canvas->layers)
            ->chunkWhile(fn (Layer $layer, int $index, Collection $run) => $run->last()?->paint == $layer->paint)
            ->each(function (Collection $run) use ($image, $canvas, $scale, $pixels): void {
                $paint = $run->firstOrFail()->paint;
                $texture = $paint instanceof ImagePaint ? $this->texture($paint, $canvas, $scale) : null;

                $run->each(function (Layer $layer) use ($image, $canvas, $texture, $scale, $pixels): void {
                    $this->layer($image, $layer, $canvas, $texture, $scale, $this->bounds($layer, $scale, $pixels));
                });
            });

        $image->scaleImage($canvas->size, $canvas->size);

        return $image;
    }

    protected function encode(Imagick $image, Format $format): string
    {
        collect($this->defines($format))->each(function (string $value, string $key) use ($image): void {
            $image->setOption($key, $value);
        });
        $blob = $this->blob($this->settings($this->signed($this->resolution($image, $format), $format), $format), $format);

        return $blob !== '' ? $blob : throw UnsupportedFormat::on($this, $format);
    }

    protected function blob(Imagick $image, Format $format): string
    {
        return Rescue::from(ImagickException::class, function () use ($image, $format): string {
            $image->setImageFormat($format->name());

            return $image->getImageBlob();
        }, fn (Throwable $thrown) => throw UnsupportedFormat::on($this, $format, $thrown));
    }

    /** @return array<string, string> */
    protected function defines(Format $format): array
    {
        return match (true) {
            $format instanceof Png => ['png:compression-level' => (string) $format->compression, 'png:exclude-chunk' => 'date,time'],
            $format instanceof WebP => ['webp:lossless' => $format->quality === null ? 'true' : 'false'],
            $format instanceof Avif => ['heic:speed' => (string) (9 - $format->effort)],
            $format instanceof Jpeg, $format instanceof Gif, $format instanceof Tiff, $format instanceof Bmp => [],
            default => throw UnsupportedFormat::on($this, $format),
        };
    }

    protected function resolution(Imagick $image, Format $format): Imagick
    {
        if (! $format instanceof Resolution) {
            return $image;
        }

        $image->setImageUnits(Imagick::RESOLUTION_PIXELSPERINCH);
        $image->setImageResolution($format->dpi, $format->dpi);

        return $image;
    }

    protected function signed(Imagick $image, Format $format): Imagick
    {
        if (! $format instanceof Tiff) {
            return $image;
        }

        $image->setImageProperty('comment', Signature::TAG);

        return $image;
    }

    protected function settings(Imagick $image, Format $format): Imagick
    {
        match (true) {
            $format instanceof Jpeg => $this->compress($image, $format->quality)->setInterlaceScheme($format->progressive ? Imagick::INTERLACE_PLANE : Imagick::INTERLACE_NO),
            $format instanceof WebP && $format->quality !== null => $this->compress($image, $format->quality),
            $format instanceof Avif => $this->compress($image, $format->quality),
            $format instanceof Tiff => $image->setCompression(match ($format->compression) {
                TiffCompression::Deflate => Imagick::COMPRESSION_ZIP,
                TiffCompression::Lzw => Imagick::COMPRESSION_LZW,
                TiffCompression::None => Imagick::COMPRESSION_NO,
            }),
            $format instanceof Gif => $image->remapImage($this->palette($image), $format->dither ? Imagick::DITHERMETHOD_RIEMERSMA : Imagick::DITHERMETHOD_NO),
            default => null,
        };

        return $image;
    }

    protected function palette(Imagick $image): Imagick
    {
        $palette = clone $image;
        $palette->quantizeImage(256, Imagick::COLORSPACE_UNDEFINED, 0, false, false);

        return $palette;
    }

    protected function compress(Imagick $image, int $quality): Imagick
    {
        $image->setCompressionQuality($quality);
        $image->setImageCompressionQuality($quality);

        return $image;
    }

    protected function image(int $width, int $height, ImagickPixel $color): Imagick
    {
        $image = new Imagick;
        $image->newImage($width, $height, $color);
        $image->setImageFormat('png');

        return $image;
    }

    /**
     * @param  array{int, int, int, int}  $bounds
     */
    protected function layer(Imagick $image, Layer $layer, Canvas $canvas, ?Imagick $texture, int $scale, array $bounds): void
    {
        [$left, $top, $right, $bottom] = $bounds;

        if ($right <= $left || $bottom <= $top) {
            return;
        }

        if ($layer->paint instanceof Gradient && $layer->paint->space === Space::Shape) {
            $this->tiles($image, $layer->path, $layer->paint, $scale);

            return;
        }

        $mask = $this->mask($layer->path, $this->pixel($layer->paint), $scale, $left, $top, $right - $left, $bottom - $top);
        $image->compositeImage($this->paint($mask, $layer, $canvas, $texture, $scale, $bounds), Imagick::COMPOSITE_OVER, $left, $top);
    }

    protected function mask(Path $path, ImagickPixel $fill, int $scale, int $left, int $top, int $width, int $height): Imagick
    {
        $mask = $this->image($width, $height, new ImagickPixel('transparent'));
        $draw = new ImagickDraw;
        $draw->translate(-0.5 - $left, -0.5 - $top);
        $draw->setStrokeWidth(0);
        $draw->setFillRule(Imagick::FILLRULE_NONZERO);
        $draw->setFillColor($fill);
        $draw->pathStart();
        collect($path->operations())->each(function (Operation $operation) use ($draw, $scale): void {
            $this->operation($draw, $operation, $scale);
        });
        $draw->pathFinish();

        $mask->drawImage($draw);
        $mask->evaluateImage(Imagick::EVALUATE_THRESHOLDBLACK, Imagick::getQuantum() * $fill->getColorValue(Imagick::COLOR_ALPHA) - 1, Imagick::CHANNEL_ALPHA);

        return $mask;
    }

    /**
     * @param  array{int, int, int, int}  $bounds
     */
    protected function paint(Imagick $mask, Layer $layer, Canvas $canvas, ?Imagick $texture, int $scale, array $bounds): Imagick
    {
        [$left, $top, $right, $bottom] = $bounds;
        $paint = $layer->paint;

        if (! $paint instanceof Gradient && ! $paint instanceof ImagePaint && ! $paint instanceof Logo) {
            return $mask;
        }

        [$x, $y, $size] = $canvas->symbol($scale);
        $fill = match (true) {
            $texture !== null => $this->region($texture, $right - $left, $bottom - $top, $x - $left, $y - $top),
            $paint instanceof Logo => $this->logo($paint, $layer->path->box($scale), $bounds),
            $paint instanceof Gradient => $this->gradient($paint, $right - $left, $bottom - $top, [$x - $left, $y - $top, $size, $size], $this->lookup($paint)),
            default => throw UnsupportedPaint::for($paint),
        };

        $fill->compositeImage($mask, Imagick::COMPOSITE_DSTIN, 0, 0);

        return $fill;
    }

    protected function texture(ImagePaint $paint, Canvas $canvas, int $scale): Imagick
    {
        $size = $canvas->symbol($scale)[2];
        $image = $this->read(Bitmap::png($paint->texture($canvas->background, $canvas->modules())));

        $image->resizeImage($size, $size, $paint->style === ImageStyle::Mosaic ? Imagick::FILTER_POINT : Imagick::FILTER_TRIANGLE, 1);

        return $image;
    }

    /**
     * @param  array{int, int, int, int}  $box
     * @param  array{int, int, int, int}  $bounds
     */
    protected function logo(Logo $logo, array $box, array $bounds): Imagick
    {
        [$x, $y, $width, $height] = $box;
        [$left, $top, $right, $bottom] = $bounds;
        $image = $this->read($logo->png());

        $image->resizeImage($width, $height, Imagick::FILTER_TRIANGLE, 1);

        return $this->region($image, $right - $left, $bottom - $top, $x - $left, $y - $top);
    }

    protected function read(string $png): Imagick
    {
        $image = new Imagick;

        $image->readImageBlob($png);

        return $image;
    }

    protected function region(Imagick $texture, int $width, int $height, int $x, int $y): Imagick
    {
        $region = $this->image($width, $height, new ImagickPixel('transparent'));
        $region->compositeImage($texture, Imagick::COMPOSITE_COPY, $x, $y);

        return $region;
    }

    protected function tiles(Imagick $image, Path $path, Gradient $paint, int $scale): void
    {
        $lookup = $this->lookup($paint);
        $fill = $this->pixel($paint);
        $tiles = [];

        $path->shapes()->each(function (Path $shape) use ($image, $paint, $scale, $lookup, $fill, &$tiles): void {
            [$left, $top, $width, $height] = $shape->box($scale);
            $tile = $tiles["{$width}x{$height}"] ??= $this->gradient($paint, $width, $height, [0, 0, $width, $height], $lookup);
            $mask = $this->mask($shape, $fill, $scale, $left, $top, $width, $height);
            $mask->compositeImage($tile, Imagick::COMPOSITE_SRCIN, 0, 0);
            $image->compositeImage($mask, Imagick::COMPOSITE_OVER, $left, $top);
        });
    }

    /**
     * @param  array{float|int, float|int, float|int, float|int}  $box
     * @param  array{Imagick, Imagick}  $lookup
     */
    protected function gradient(Gradient $paint, int $width, int $height, array $box, array $lookup): Imagick
    {
        [$colors, $alpha] = $lookup;
        $image = new Imagick;

        collect($this->options($paint, $box))->each(function (string $value, string $option) use ($image): void {
            $image->setOption($option, $value);
        });
        $image->newPseudoImage($width, $height, $paint instanceof LinearGradient ? 'gradient:black-white' : 'radial-gradient:black-white');
        $opacity = clone $image;
        $opacity->clutImage($alpha, Imagick::CHANNEL_DEFAULT);
        $image->clutImage($colors, Imagick::CHANNEL_DEFAULT);
        $image->compositeImage($opacity, Imagick::COMPOSITE_COPYOPACITY, 0, 0);

        return $image;
    }

    /**
     * @param  array{float|int, float|int, float|int, float|int}  $box
     * @return array<string, string>
     */
    protected function options(Gradient $paint, array $box): array
    {
        [$x, $y, $width, $height] = $box;

        return match (true) {
            $paint instanceof RadialGradient => [
                'gradient:center' => sprintf('%F,%F', $x + $paint->centreX * $width - 0.5, $y + $paint->centreY * $height - 0.5),
                'gradient:radii' => sprintf('%F,%F', $paint->radius * $width, $paint->radius * $height),
            ],
            $paint instanceof LinearGradient => $this->vector($paint, $box),
            default => throw UnsupportedPaint::for($paint),
        };
    }

    /**
     * @param  array{float|int, float|int, float|int, float|int}  $box
     * @return array<string, string>
     */
    protected function vector(LinearGradient $paint, array $box): array
    {
        [$x, $y, $width, $height] = $box;
        [$length, $normalX, $normalY] = $paint->axis($width, $height);
        [$halfX, $halfY] = [$normalX * $length / 2, $normalY * $length / 2];

        return ['gradient:vector' => sprintf('%F,%F,%F,%F', $x + $width / 2 - 0.5 - $halfX, $y + $height / 2 - 0.5 - $halfY, $x + $width / 2 - 0.5 + $halfX, $y + $height / 2 - 0.5 + $halfY)];
    }

    /** @return array{Imagick, Imagick} */
    protected function lookup(Gradient $paint): array
    {
        $lookup = $this->image(self::LOOKUP, 1, new ImagickPixel('transparent'));

        $lookup->importImagePixels(0, 0, self::LOOKUP, 1, 'RGBA', Imagick::PIXEL_CHAR, collect(range(0, self::LOOKUP - 1))
            ->map(fn (int $index) => $paint->colorAt($index / (self::LOOKUP - 1)))
            ->flatMap(fn (Color $color) => [$color->red, $color->green, $color->blue, $color->alpha])
            ->all());

        $alpha = clone $lookup;
        $alpha->setImageAlphaChannel(Imagick::ALPHACHANNEL_EXTRACT);

        return [$lookup, $alpha];
    }

    /**
     * @return array{int, int, int, int}
     */
    protected function bounds(Layer $layer, int $scale, int $pixels): array
    {
        return $layer->path->device($scale, $pixels);
    }

    protected function operation(ImagickDraw $draw, Operation $operation, int $scale): void
    {
        match (true) {
            $operation instanceof Move => $draw->pathMoveToAbsolute($operation->x * $scale, $operation->y * $scale),
            $operation instanceof Line => $draw->pathLineToAbsolute($operation->x * $scale, $operation->y * $scale),
            $operation instanceof Curve => $draw->pathCurveToAbsolute($operation->x1 * $scale, $operation->y1 * $scale, $operation->x2 * $scale, $operation->y2 * $scale, $operation->x * $scale, $operation->y * $scale),
            $operation instanceof Close => $draw->pathClose(),
            default => throw new UnhandledMatchError,
        };
    }

    protected function pixel(Paint $paint): ImagickPixel
    {
        return match (true) {
            $paint instanceof Color => new ImagickPixel(sprintf('rgba(%d, %d, %d, %F)', $paint->red, $paint->green, $paint->blue, $paint->alpha / 255)),
            $paint instanceof Gradient, $paint instanceof ImagePaint, $paint instanceof Logo => new ImagickPixel('white'),
            default => throw UnsupportedPaint::for($paint),
        };
    }
}

<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render\Backend;

use Imagick;
use ImagickDraw;
use ImagickPixel;
use DefectiveCode\QrCode\Render\Line;
use DefectiveCode\QrCode\Render\Move;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Curve;
use DefectiveCode\QrCode\Render\Layer;
use DefectiveCode\QrCode\Render\Paint;
use DefectiveCode\QrCode\Render\Canvas;
use DefectiveCode\QrCode\Render\Operation;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;

class ImagickBackend implements Backend
{
    public function draw(Canvas $canvas): string
    {
        $locale = (string) setlocale(LC_NUMERIC, '0');

        setlocale(LC_NUMERIC, 'C');

        try {
            return $this->png($canvas);
        } finally {
            setlocale(LC_NUMERIC, $locale);
        }
    }

    protected function png(Canvas $canvas): string
    {
        $scale = $canvas->supersample();
        $pixels = $canvas->extent * $scale;
        $image = $this->image($pixels, $pixels, $this->pixel($canvas->background));

        collect($canvas->layers)->each(function (Layer $layer) use ($image, $scale, $pixels): void {
            $this->layer($image, $layer, $scale, $this->bounds($layer, $scale, $pixels));
        });

        $image->scaleImage($canvas->size, $canvas->size);

        return $image->getImageBlob();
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
    protected function layer(Imagick $image, Layer $layer, int $scale, array $bounds): void
    {
        [$left, $top, $right, $bottom] = $bounds;
        $fill = $this->pixel($layer->paint);

        if ($right <= $left || $bottom <= $top) {
            return;
        }

        $mask = $this->image($right - $left, $bottom - $top, new ImagickPixel('transparent'));
        $draw = new ImagickDraw;
        $draw->translate(-0.5 - $left, -0.5 - $top);
        $draw->setStrokeWidth(0);
        $draw->setFillRule(Imagick::FILLRULE_NONZERO);
        $draw->setFillColor($fill);
        $draw->pathStart();
        collect($layer->path->operations())->each(function (Operation $operation) use ($draw, $scale): void {
            $this->operation($draw, $operation, $scale);
        });
        $draw->pathFinish();

        $mask->drawImage($draw);
        $mask->evaluateImage(Imagick::EVALUATE_THRESHOLDBLACK, Imagick::getQuantum() * $fill->getColorValue(Imagick::COLOR_ALPHA) - 1, Imagick::CHANNEL_ALPHA);
        $image->compositeImage($mask, Imagick::COMPOSITE_OVER, $left, $top);
    }

    /**
     * @return array{int, int, int, int}
     */
    protected function bounds(Layer $layer, int $scale, int $pixels): array
    {
        $bounds = collect($layer->path->operations())->reduce(fn (array $bounds, Operation $operation) => $this->extend($bounds, $operation), [INF, INF, -INF, -INF]);

        return [
            (int) max(0, min($pixels, floor($bounds[0] * $scale))),
            (int) max(0, min($pixels, floor($bounds[1] * $scale))),
            (int) max(0, min($pixels, ceil($bounds[2] * $scale))),
            (int) max(0, min($pixels, ceil($bounds[3] * $scale))),
        ];
    }

    /**
     * @param  array{float, float, float, float}  $bounds
     * @return array{float, float, float, float}
     */
    protected function extend(array $bounds, Operation $operation): array
    {
        return match (true) {
            $operation instanceof Move, $operation instanceof Line => [min($bounds[0], $operation->x), min($bounds[1], $operation->y), max($bounds[2], $operation->x), max($bounds[3], $operation->y)],
            $operation instanceof Curve => [min($bounds[0], $operation->x1, $operation->x2, $operation->x), min($bounds[1], $operation->y1, $operation->y2, $operation->y), max($bounds[2], $operation->x1, $operation->x2, $operation->x), max($bounds[3], $operation->y1, $operation->y2, $operation->y)],
            default => $bounds,
        };
    }

    protected function operation(ImagickDraw $draw, Operation $operation, int $scale): void
    {
        match (true) {
            $operation instanceof Move => $draw->pathMoveToAbsolute($operation->x * $scale, $operation->y * $scale),
            $operation instanceof Line => $draw->pathLineToAbsolute($operation->x * $scale, $operation->y * $scale),
            $operation instanceof Curve => $draw->pathCurveToAbsolute($operation->x1 * $scale, $operation->y1 * $scale, $operation->x2 * $scale, $operation->y2 * $scale, $operation->x * $scale, $operation->y * $scale),
            default => $draw->pathClose(),
        };
    }

    protected function pixel(Paint $paint): ImagickPixel
    {
        return $paint instanceof Color
            ? new ImagickPixel(sprintf('rgba(%d, %d, %d, %F)', $paint->red, $paint->green, $paint->blue, $paint->alpha / 255))
            : throw UnsupportedPaint::for($paint);
    }
}

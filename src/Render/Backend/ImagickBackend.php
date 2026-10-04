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
    protected const int MAX_PIXELS = 2048;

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
        $scale = max(1, min((int) ceil(2 * $canvas->size / $canvas->extent), intdiv(self::MAX_PIXELS, $canvas->extent)));
        $draw = new ImagickDraw;
        $draw->translate(-0.5, -0.5);
        $draw->scale($scale, $scale);
        $draw->setStrokeWidth(0);
        $draw->setStrokeAntialias(false);
        $draw->setFillRule(Imagick::FILLRULE_NONZERO);

        collect($canvas->layers)->each(function (Layer $layer) use ($draw): void {
            $draw->setFillColor($this->pixel($layer->paint));
            $draw->pathStart();
            collect($layer->path->operations())->each(function (Operation $operation) use ($draw): void {
                $this->operation($draw, $operation);
            });
            $draw->pathFinish();
        });

        $image = new Imagick;
        $image->newImage($canvas->extent * $scale, $canvas->extent * $scale, $this->pixel($canvas->background));
        $image->setImageFormat('png');
        $image->drawImage($draw);
        $image->scaleImage($canvas->size, $canvas->size);

        return $image->getImageBlob();
    }

    protected function operation(ImagickDraw $draw, Operation $operation): void
    {
        match (true) {
            $operation instanceof Move => $draw->pathMoveToAbsolute($operation->x, $operation->y),
            $operation instanceof Line => $draw->pathLineToAbsolute($operation->x, $operation->y),
            $operation instanceof Curve => $draw->pathCurveToAbsolute($operation->x1, $operation->y1, $operation->x2, $operation->y2, $operation->x, $operation->y),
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

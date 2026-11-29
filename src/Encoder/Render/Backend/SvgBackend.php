<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render\Backend;

use DefectiveCode\QrCode\Encoder\Render\Line;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Move;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Shared\Image\Bitmap;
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
use DefectiveCode\QrCode\Encoder\Render\Formats\Svg;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;
use DefectiveCode\QrCode\Encoder\Render\LinearGradient;
use DefectiveCode\QrCode\Encoder\Render\RadialGradient;

class SvgBackend implements Backend
{
    use Numbers;

    public function supports(Format $format): bool
    {
        return $format instanceof Svg;
    }

    public function draw(Canvas $canvas, Format $format): string
    {
        if (! $this->supports($format)) {
            throw UnsupportedFormat::on($this, $format);
        }

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d">%s<rect width="100%%" height="100%%" %s/>%s</svg>',
            $canvas->size,
            $canvas->size,
            $canvas->extent,
            $canvas->extent,
            $this->definitions($canvas),
            $this->paint($canvas->background, $canvas),
            collect($canvas->layers)->map(fn (Layer $layer) => $this->layer($layer, $canvas))->implode(''),
        );
    }

    protected function layer(Layer $layer, Canvas $canvas): string
    {
        if ($layer->paint instanceof Logo) {
            return $this->logo($layer->path, $layer->paint);
        }

        $fill = $this->paint($layer->paint, $canvas);

        return $layer->paint instanceof Gradient && $layer->paint->space === Space::Shape
            ? $layer->path->shapes()->map(fn (Path $shape) => $this->element($shape, $fill))->implode('')
            : $this->element($layer->path, $fill);
    }

    protected function logo(Path $path, Logo $logo): string
    {
        [$left, $top, $right, $bottom] = $path->bounds();

        return sprintf(
            '<image x="%s" y="%s" width="%s" height="%s" preserveAspectRatio="none" href="data:%s;base64,%s"/>',
            $this->numbers($left),
            $this->numbers($top),
            $this->numbers($right - $left),
            $this->numbers($bottom - $top),
            $logo->svg ? 'image/svg+xml' : 'image/png',
            base64_encode($logo->image),
        );
    }

    protected function element(Path $path, string $fill): string
    {
        return sprintf('<path d="%s" %s/>', $this->commands($path), $fill);
    }

    protected function definitions(Canvas $canvas): string
    {
        $definitions = collect($canvas->layers)
            ->mapWithKeys(fn (Layer $layer) => $layer->paint instanceof Gradient ? [$this->id($layer->paint) => $this->gradient($layer->paint, $canvas)] : [])
            ->merge($canvas->images()->mapWithKeys(fn (ImagePaint $paint) => [$this->imageId($paint, $canvas) => $this->pattern($paint, $canvas)]));

        return $definitions->isEmpty() ? '' : "<defs>{$definitions->implode('')}</defs>";
    }

    protected function pattern(ImagePaint $paint, Canvas $canvas): string
    {
        [$x, $y, $size] = $canvas->symbol();

        return sprintf(
            '<pattern id="%s" patternUnits="userSpaceOnUse" x="%d" y="%d" width="%d" height="%d"><image width="%d" height="%d" preserveAspectRatio="none"%s href="data:image/png;base64,%s"/></pattern>',
            $this->imageId($paint, $canvas),
            $x,
            $y,
            $size,
            $size,
            $size,
            $size,
            $paint->style === ImageStyle::Mosaic ? ' image-rendering="pixelated"' : '',
            base64_encode(Bitmap::png($paint->texture($canvas->background, $canvas->modules()))),
        );
    }

    protected function gradient(Gradient $gradient, Canvas $canvas): string
    {
        [$units, $x, $y, $size] = $gradient->space === Space::Symbol
            ? ['userSpaceOnUse', ...$canvas->symbol()]
            : ['objectBoundingBox', 0, 0, 1];

        return match (true) {
            $gradient instanceof LinearGradient => sprintf(
                '<linearGradient id="%s" gradientUnits="%s" %s>%s</linearGradient>',
                $this->id($gradient),
                $units,
                $this->line($gradient, $x, $y, $size),
                $this->stops($gradient),
            ),
            $gradient instanceof RadialGradient => sprintf(
                '<radialGradient id="%s" gradientUnits="%s" cx="%s" cy="%s" r="%s">%s</radialGradient>',
                $this->id($gradient),
                $units,
                $this->numbers($x + $gradient->centerX * $size),
                $this->numbers($y + $gradient->centerY * $size),
                $this->numbers($gradient->radius * $size),
                $this->stops($gradient),
            ),
            default => throw UnsupportedPaint::for($gradient),
        };
    }

    protected function line(LinearGradient $gradient, float $x, float $y, float $size): string
    {
        $cos = cos(deg2rad($gradient->angle));
        $sin = sin(deg2rad($gradient->angle));
        $half = (abs($cos) + abs($sin)) / 2;

        return sprintf(
            'x1="%s" y1="%s" x2="%s" y2="%s"',
            $this->numbers($x + (0.5 - $cos * $half) * $size),
            $this->numbers($y + (0.5 - $sin * $half) * $size),
            $this->numbers($x + (0.5 + $cos * $half) * $size),
            $this->numbers($y + (0.5 + $sin * $half) * $size),
        );
    }

    protected function stops(Gradient $gradient): string
    {
        return collect($gradient->stops)
            ->map(fn (Stop $stop) => sprintf('<stop offset="%s" stop-color="%s" stop-opacity="%s"/>', $this->numbers($stop->offset), $this->hex($stop->color), $this->numbers($stop->color->alpha / 255)))
            ->implode('');
    }

    protected function id(Gradient $gradient): string
    {
        return 'gradient-'.hash('xxh3', serialize($gradient));
    }

    protected function imageId(ImagePaint $paint, Canvas $canvas): string
    {
        return 'image-'.hash('xxh3', serialize([$paint, $canvas->background, $canvas->symbol()[2]]));
    }

    protected function commands(Path $path): string
    {
        return implode('', array_map(fn (Operation $operation) => match (true) {
            $operation instanceof Move => 'M'.$this->numbers($operation->x, $operation->y),
            $operation instanceof Line => 'L'.$this->numbers($operation->x, $operation->y),
            $operation instanceof Curve => 'C'.$this->numbers($operation->x1, $operation->y1, $operation->x2, $operation->y2, $operation->x, $operation->y),
            default => 'Z',
        }, $path->operations()));
    }

    protected function paint(Paint $paint, Canvas $canvas): string
    {
        return match (true) {
            $paint instanceof Color => sprintf('fill="%s" fill-opacity="%s"', $this->hex($paint), $this->numbers($paint->alpha / 255)),
            $paint instanceof Gradient => sprintf('fill="url(#%s)"', $this->id($paint)),
            $paint instanceof ImagePaint => sprintf('fill="url(#%s)"', $this->imageId($paint, $canvas)),
            default => throw UnsupportedPaint::for($paint),
        };
    }

    protected function hex(Color $color): string
    {
        return sprintf('#%02x%02x%02x', $color->red, $color->green, $color->blue);
    }
}

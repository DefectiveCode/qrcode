<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render\Backend;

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

class SvgBackend implements Backend
{
    public function draw(Canvas $canvas): string
    {
        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d"><rect width="100%%" height="100%%" %s/>%s</svg>',
            $canvas->size,
            $canvas->size,
            $canvas->extent,
            $canvas->extent,
            $this->paint($canvas->background),
            collect($canvas->layers)->map(fn (Layer $layer) => sprintf('<path d="%s" %s/>', $this->commands($layer->path), $this->paint($layer->paint)))->implode(''),
        );
    }

    protected function commands(Path $path): string
    {
        return collect($path->operations())->map(fn (Operation $operation) => match (true) {
            $operation instanceof Move => 'M'.$this->numbers($operation->x, $operation->y),
            $operation instanceof Line => 'L'.$this->numbers($operation->x, $operation->y),
            $operation instanceof Curve => 'C'.$this->numbers($operation->x1, $operation->y1, $operation->x2, $operation->y2, $operation->x, $operation->y),
            default => 'Z',
        })->implode('');
    }

    protected function paint(Paint $paint): string
    {
        return $paint instanceof Color
            ? sprintf('fill="#%02x%02x%02x" fill-opacity="%s"', $paint->red, $paint->green, $paint->blue, $this->numbers($paint->alpha / 255))
            : throw UnsupportedPaint::for($paint);
    }

    protected function numbers(float ...$values): string
    {
        return collect($values)->map(fn (float $value) => rtrim(rtrim(sprintf('%.3F', $value), '0'), '.'))->implode(' ');
    }
}

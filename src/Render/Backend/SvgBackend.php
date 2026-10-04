<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render\Backend;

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
use DefectiveCode\QrCode\Render\Canvas;
use DefectiveCode\QrCode\Render\Operation;
use DefectiveCode\QrCode\Render\LinearGradient;
use DefectiveCode\QrCode\Render\RadialGradient;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;

class SvgBackend implements Backend
{
    public function draw(Canvas $canvas): string
    {
        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d">%s<rect width="100%%" height="100%%" %s/>%s</svg>',
            $canvas->size,
            $canvas->size,
            $canvas->extent,
            $canvas->extent,
            $this->definitions($canvas),
            $this->paint($canvas->background),
            collect($canvas->layers)->map(fn (Layer $layer) => $this->layer($layer))->implode(''),
        );
    }

    protected function layer(Layer $layer): string
    {
        $fill = $this->paint($layer->paint);

        return ($layer->paint instanceof LinearGradient || $layer->paint instanceof RadialGradient) && $layer->paint->space === Space::Shape
            ? $this->shapes($layer->path)->map(fn (Path $shape) => $this->element($shape, $fill))->implode('')
            : $this->element($layer->path, $fill);
    }

    protected function element(Path $path, string $fill): string
    {
        return sprintf('<path d="%s" %s/>', $this->commands($path), $fill);
    }

    /**
     * @return Collection<int, Path>
     */
    protected function shapes(Path $path): Collection
    {
        return collect($path->operations())
            ->chunkWhile(fn (Operation $operation) => ! $operation instanceof Move)
            ->chunkWhile(fn (Collection $subpath) => $this->area($subpath) <= 0)
            ->map(fn (Collection $shape) => new Path($shape->flatMap(fn (Collection $subpath) => $subpath)->values()->all()))
            ->values();
    }

    /**
     * @param  Collection<int, Operation>  $subpath
     */
    protected function area(Collection $subpath): float
    {
        $points = $subpath->flatMap(fn (Operation $operation) => match (true) {
            $operation instanceof Move, $operation instanceof Line => [[$operation->x, $operation->y]],
            $operation instanceof Curve => [[$operation->x1, $operation->y1], [$operation->x2, $operation->y2], [$operation->x, $operation->y]],
            default => [],
        })->values();

        return $points->reduce(fn (float $area, array $point, int $index) => $area + $point[0] * $points[($index + 1) % $points->count()][1] - $points[($index + 1) % $points->count()][0] * $point[1], 0.0);
    }

    protected function definitions(Canvas $canvas): string
    {
        $gradients = collect($canvas->layers)->mapWithKeys(fn (Layer $layer) => $layer->paint instanceof LinearGradient || $layer->paint instanceof RadialGradient
            ? [$this->id($layer->paint) => $this->gradient($layer->paint, $canvas)]
            : []);

        return $gradients->isEmpty() ? '' : "<defs>{$gradients->implode('')}</defs>";
    }

    protected function gradient(LinearGradient|RadialGradient $gradient, Canvas $canvas): string
    {
        [$units, $x, $y, $size] = $gradient->space === Space::Symbol
            ? ['userSpaceOnUse', $canvas->margin, $canvas->margin, $canvas->extent - 2 * $canvas->margin]
            : ['objectBoundingBox', 0, 0, 1];

        return $gradient instanceof LinearGradient
            ? sprintf(
                '<linearGradient id="%s" gradientUnits="%s" %s>%s</linearGradient>',
                $this->id($gradient),
                $units,
                $this->line($gradient, $x, $y, $size),
                $this->stops($gradient),
            )
            : sprintf(
                '<radialGradient id="%s" gradientUnits="%s" cx="%s" cy="%s" r="%s">%s</radialGradient>',
                $this->id($gradient),
                $units,
                $this->numbers($x + $gradient->centerX * $size),
                $this->numbers($y + $gradient->centerY * $size),
                $this->numbers($gradient->radius * $size),
                $this->stops($gradient),
            );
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

    protected function stops(LinearGradient|RadialGradient $gradient): string
    {
        return collect($gradient->stops)
            ->map(fn (Stop $stop) => sprintf('<stop offset="%s" stop-color="%s" stop-opacity="%s"/>', $this->numbers($stop->offset), $this->hex($stop->color), $this->numbers($stop->color->alpha / 255)))
            ->implode('');
    }

    protected function id(LinearGradient|RadialGradient $gradient): string
    {
        return 'gradient-'.hash('xxh3', serialize($gradient));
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

    protected function paint(Paint $paint): string
    {
        return match (true) {
            $paint instanceof Color => sprintf('fill="%s" fill-opacity="%s"', $this->hex($paint), $this->numbers($paint->alpha / 255)),
            $paint instanceof LinearGradient, $paint instanceof RadialGradient => sprintf('fill="url(#%s)"', $this->id($paint)),
            default => throw UnsupportedPaint::for($paint),
        };
    }

    protected function hex(Color $color): string
    {
        return sprintf('#%02x%02x%02x', $color->red, $color->green, $color->blue);
    }

    protected function numbers(float ...$values): string
    {
        return implode(' ', array_map(fn (float $value) => rtrim(rtrim(sprintf('%.3F', $value), '0'), '.'), $values));
    }
}

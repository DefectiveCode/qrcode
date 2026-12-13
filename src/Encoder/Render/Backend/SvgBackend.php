<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render\Backend;

use UnhandledMatchError;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Encoder\Render\Line;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Move;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Encoder\Render\Stop;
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

        $definitions = $this->definitions($canvas);

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d">%s<rect width="100%%" height="100%%" %s/>%s</svg>',
            $canvas->size,
            $canvas->size,
            $canvas->extent,
            $canvas->extent,
            $definitions->isEmpty() ? '' : "<defs>{$definitions->unique('id')->implode('markup')}</defs>",
            $this->paint($canvas->background, $definitions),
            collect($canvas->layers)->map(fn (Layer $layer) => $this->layer($layer, $definitions))->implode(''),
        );
    }

    /**
     * @param  Collection<int, array{id: string, markup: string}>  $definitions
     */
    protected function layer(Layer $layer, Collection $definitions): string
    {
        if ($layer->paint instanceof Logo) {
            return $this->logo($layer->path, $layer->paint);
        }

        $fill = $this->paint($layer->paint, $definitions);

        return $layer->paint instanceof Gradient && $layer->paint->space === Space::Shape
            ? $layer->path->shapes()->map(fn (Path $shape) => $this->element($shape, $fill))->implode('')
            : $this->element($layer->path, $fill);
    }

    protected function logo(Path $path, Logo $logo): string
    {
        [$left, $top, $right, $bottom] = $path->bounds();

        return sprintf(
            '<image x="%s" y="%s" width="%s" height="%s" preserveAspectRatio="none" href="%s"/>',
            $this->numbers($left),
            $this->numbers($top),
            $this->numbers($right - $left),
            $this->numbers($bottom - $top),
            $this->data($logo->svg ? 'image/svg+xml' : 'image/png', $logo->image),
        );
    }

    protected function data(string $type, string $bytes): string
    {
        return sprintf('data:%s;base64,%s', $type, base64_encode($bytes));
    }

    protected function element(Path $path, string $fill): string
    {
        return sprintf('<path d="%s" %s/>', $this->commands($path), $fill);
    }

    /**
     * @return Collection<int, array{id: string, markup: string}>
     */
    protected function definitions(Canvas $canvas): Collection
    {
        return collect($canvas->layers)
            ->map(fn (Layer $layer) => $layer->paint)
            ->keyBy(fn (Paint $paint) => spl_object_id($paint))
            ->mapWithKeys(fn (Paint $paint, int $id) => match (true) {
                $paint instanceof Gradient => [$id => $this->identified('gradient', ...$this->gradient($paint, $canvas))],
                $paint instanceof ImagePaint => [$id => $this->identified('image', ...$this->pattern($paint, $canvas))],
                default => [],
            });
    }

    /**
     * @return array{id: string, markup: string}
     */
    protected function identified(string $prefix, string $tag, string $rest): array
    {
        $id = $prefix.'-'.hash('xxh3', "{$tag} {$rest}");

        return ['id' => $id, 'markup' => sprintf('<%s id="%s" %s</%s>', $tag, $id, $rest, $tag)];
    }

    /**
     * @return array{string, string}
     */
    protected function pattern(ImagePaint $paint, Canvas $canvas): array
    {
        [$x, $y, $size] = $canvas->symbol();

        return ['pattern', sprintf(
            'patternUnits="userSpaceOnUse" x="%d" y="%d" width="%d" height="%d"><image width="%d" height="%d" preserveAspectRatio="none"%s href="%s"/>',
            $x,
            $y,
            $size,
            $size,
            $size,
            $size,
            $paint->style === ImageStyle::Mosaic ? ' image-rendering="pixelated"' : '',
            $this->data('image/png', Bitmap::png($paint->texture($canvas->background, $canvas->modules()))),
        )];
    }

    /**
     * @return array{string, string}
     */
    protected function gradient(Gradient $gradient, Canvas $canvas): array
    {
        [$units, $x, $y, $size] = $gradient->space === Space::Symbol
            ? ['userSpaceOnUse', ...$canvas->symbol()]
            : ['objectBoundingBox', 0, 0, 1];

        return match (true) {
            $gradient instanceof LinearGradient => ['linearGradient', sprintf('gradientUnits="%s" %s>%s', $units, $this->line($gradient, $x, $y, $size), $this->stops($gradient))],
            $gradient instanceof RadialGradient => ['radialGradient', sprintf(
                'gradientUnits="%s" cx="%s" cy="%s" r="%s">%s',
                $units,
                $this->numbers($x + $gradient->centreX * $size),
                $this->numbers($y + $gradient->centreY * $size),
                $this->numbers($gradient->radius * $size),
                $this->stops($gradient),
            )],
            default => throw UnsupportedPaint::for($gradient),
        };
    }

    protected function line(LinearGradient $gradient, float $x, float $y, float $size): string
    {
        [$length, $directionX, $directionY] = $gradient->axis(1, 1);
        [$halfX, $halfY] = [$directionX * $length / 2, $directionY * $length / 2];

        return sprintf(
            'x1="%s" y1="%s" x2="%s" y2="%s"',
            $this->numbers($x + (0.5 - $halfX) * $size),
            $this->numbers($y + (0.5 - $halfY) * $size),
            $this->numbers($x + (0.5 + $halfX) * $size),
            $this->numbers($y + (0.5 + $halfY) * $size),
        );
    }

    protected function stops(Gradient $gradient): string
    {
        return collect($gradient->stops)
            ->map(fn (Stop $stop) => sprintf('<stop offset="%s" stop-color="%s" stop-opacity="%s"/>', $this->numbers($stop->offset), $this->hex($stop->color), $this->numbers($stop->color->alpha / 255)))
            ->implode('');
    }

    protected function commands(Path $path): string
    {
        return implode('', array_map(fn (Operation $operation) => match (true) {
            $operation instanceof Move => 'M'.$this->numbers($operation->x, $operation->y),
            $operation instanceof Line => 'L'.$this->numbers($operation->x, $operation->y),
            $operation instanceof Curve => 'C'.$this->numbers($operation->x1, $operation->y1, $operation->x2, $operation->y2, $operation->x, $operation->y),
            $operation instanceof Close => 'Z',
            default => throw new UnhandledMatchError,
        }, $path->operations()));
    }

    /**
     * @param  Collection<int, array{id: string, markup: string}>  $definitions
     */
    protected function paint(Paint $paint, Collection $definitions): string
    {
        return match (true) {
            $paint instanceof Color => sprintf('fill="%s" fill-opacity="%s"', $this->hex($paint), $this->numbers($paint->alpha / 255)),
            $paint instanceof Gradient, $paint instanceof ImagePaint => sprintf('fill="url(#%s)"', $definitions[spl_object_id($paint)]['id']),
            default => throw UnsupportedPaint::for($paint),
        };
    }

    protected function hex(Color $color): string
    {
        return sprintf('#%02x%02x%02x', $color->red, $color->green, $color->blue);
    }
}

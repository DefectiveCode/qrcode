<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render\Backend;

use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Render\Line;
use DefectiveCode\QrCode\Render\Move;
use DefectiveCode\QrCode\Render\Path;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Curve;
use DefectiveCode\QrCode\Render\Layer;
use DefectiveCode\QrCode\Render\Space;
use DefectiveCode\QrCode\Render\Canvas;
use DefectiveCode\QrCode\Render\Format;
use DefectiveCode\QrCode\Render\Gradient;
use DefectiveCode\QrCode\Render\Operation;
use DefectiveCode\QrCode\Render\ImagePaint;
use DefectiveCode\QrCode\Render\ImageStyle;
use DefectiveCode\QrCode\Render\Formats\Eps;
use DefectiveCode\QrCode\Render\LinearGradient;
use DefectiveCode\QrCode\Render\RadialGradient;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;

class EpsBackend implements Backend
{
    use Numbers;

    protected const int SAMPLES = 256;

    protected const int WRAP = 240;

    public function supports(Format $format): bool
    {
        return $format instanceof Eps;
    }

    public function draw(Canvas $canvas, Format $format): string
    {
        if (! $this->supports($format)) {
            throw UnsupportedFormat::on($this, $format);
        }

        $images = $this->images($canvas);

        return implode("\n", [
            '%!PS-Adobe-3.0 EPSF-3.0',
            sprintf('%%%%BoundingBox: 0 0 %d %d', $canvas->size, $canvas->size),
            '%%LanguageLevel: 3',
            '%%EndComments',
            sprintf('0 %d translate %s %s scale', $canvas->size, $this->numbers($canvas->size / $canvas->extent), $this->numbers(-$canvas->size / $canvas->extent)),
            $this->background($canvas),
            ...$images->values()->map(fn (ImagePaint $paint, int $index) => $this->definition($paint, $index, $canvas))->all(),
            ...array_map(fn (Layer $layer) => $this->layer($layer, $canvas, $images), $canvas->layers),
            '%%EOF',
        ]);
    }

    protected function background(Canvas $canvas): string
    {
        return sprintf("%s\n0 0 %d %d rectfill", $this->color($canvas->background), $canvas->extent, $canvas->extent);
    }

    /**
     * @param  Collection<string, ImagePaint>  $images
     */
    protected function layer(Layer $layer, Canvas $canvas, Collection $images): string
    {
        $paint = $layer->paint;

        return match (true) {
            $paint instanceof Color => implode("\n", [$this->commands($layer->path), $this->color($this->over($paint, $canvas->background)), 'fill']),
            $paint instanceof Gradient && $paint->space === Space::Shape => implode("\n", [
                '1 dict begin',
                "/S {$this->shading($paint, $canvas->background)} def",
                ...$layer->path->shapes()->map(fn (Path $shape) => $this->shade($shape, $paint, $canvas, 'S'))->all(),
                'end',
            ]),
            $paint instanceof Gradient => $this->shade($layer->path, $paint, $canvas, $this->shading($paint, $canvas->background)),
            $paint instanceof ImagePaint => $this->image($layer->path, $paint, $canvas, $images),
            default => throw UnsupportedPaint::for($paint),
        };
    }

    /**
     * @return Collection<string, ImagePaint>
     */
    protected function images(Canvas $canvas): Collection
    {
        return collect($canvas->layers)
            ->map(fn (Layer $layer) => $layer->paint)
            ->whereInstanceOf(ImagePaint::class)
            ->keyBy(fn (ImagePaint $paint) => serialize($paint));
    }

    protected function definition(ImagePaint $paint, int $index, Canvas $canvas): string
    {
        return implode("\n", [
            "/I{$index} [",
            ...collect(str_split($this->texels($paint, $canvas), $this->side($paint, $canvas) * 6))->map(fn (string $row) => '<'.implode("\n", str_split($row, self::WRAP)).'>')->all(),
            '] def',
        ]);
    }

    protected function texels(ImagePaint $paint, Canvas $canvas): string
    {
        $side = $this->side($paint, $canvas);
        $texture = $paint->texture($canvas->background, max(1, $canvas->symbol()[2]));
        $image = imagecreatetruecolor($side, $side);

        imagefilledrectangle($image, 0, 0, $side - 1, $side - 1, ($canvas->background->red << 16) | ($canvas->background->green << 8) | $canvas->background->blue);
        imagecopyresized($image, $texture, 0, 0, 0, 0, $side, $side, imagesx($texture), imagesy($texture));

        return collect(range(0, $side * $side - 1))
            ->map(fn (int $index) => sprintf('%06x', (int) imagecolorat($image, $index % $side, intdiv($index, $side)) & 0xFFFFFF))
            ->implode('');
    }

    /**
     * @param  Collection<string, ImagePaint>  $images
     */
    protected function image(Path $path, ImagePaint $paint, Canvas $canvas, Collection $images): string
    {
        [$x, $y, $size] = $canvas->symbol();
        $side = $this->side($paint, $canvas);
        $index = $images->keys()->search(serialize($paint), true);

        return implode("\n", [
            'gsave',
            $this->commands($path),
            'clip',
            sprintf('[%s] concat', $this->numbers($size, 0, 0, $size, $x, $y)),
            '/R 0 def',
            "{$side} {$side} 8 [{$side} 0 0 {$side} 0 0] {I{$index} R get /R R 1 add def} false 3 colorimage",
            'grestore',
        ]);
    }

    /**
     * @return int<1, max>
     */
    protected function side(ImagePaint $paint, Canvas $canvas): int
    {
        return $paint->style === ImageStyle::Mosaic ? max(1, $canvas->symbol()[2]) : ImagePaint::SIZE;
    }

    /**
     * @return array{float|int, float|int, float|int, float|int}
     */
    protected function box(Path $path, Gradient $gradient, Canvas $canvas): array
    {
        [$x, $y, $size] = $canvas->symbol();
        [$left, $top, $right, $bottom] = $path->bounds();

        return $gradient->space === Space::Symbol ? [$x, $y, $size, $size] : [$left, $top, $right - $left, $bottom - $top];
    }

    protected function shade(Path $path, Gradient $gradient, Canvas $canvas, string $shading): string
    {
        [$x, $y, $width, $height] = $this->box($path, $gradient, $canvas);

        return implode("\n", [
            'gsave',
            $this->commands($path),
            'clip',
            sprintf('[%s] concat', $this->numbers($width, 0, 0, $height, $x, $y)),
            "{$shading} shfill",
            'grestore',
        ]);
    }

    protected function shading(Gradient $gradient, Color $background): string
    {
        return implode("\n", [
            $this->geometry($gradient),
            sprintf('/Function << /FunctionType 0 /Domain [0 1] /Range [0 1 0 1 0 1] /Size [%d] /BitsPerSample 8 /DataSource <', self::SAMPLES),
            ...str_split($this->samples($gradient, $background), self::WRAP),
            '> >> >>',
        ]);
    }

    protected function geometry(Gradient $gradient): string
    {
        return match (true) {
            $gradient instanceof LinearGradient => sprintf('<< /ShadingType 2 /ColorSpace /DeviceRGB /Coords [%s] /Extend [true true]', $this->axis($gradient)),
            $gradient instanceof RadialGradient => sprintf(
                '<< /ShadingType 3 /ColorSpace /DeviceRGB /Coords [%s] /Extend [true true]',
                $this->numbers($gradient->centerX, $gradient->centerY, 0, $gradient->centerX, $gradient->centerY, $gradient->radius),
            ),
            default => throw UnsupportedPaint::for($gradient),
        };
    }

    protected function axis(LinearGradient $gradient): string
    {
        [$length, $x, $y] = $gradient->axis(1, 1);

        return $this->numbers(0.5 - $x * $length / 2, 0.5 - $y * $length / 2, 0.5 + $x * $length / 2, 0.5 + $y * $length / 2);
    }

    protected function samples(Gradient $gradient, Color $background): string
    {
        return collect(range(0, self::SAMPLES - 1))
            ->map(fn (int $step) => $this->over($gradient->colorAt($step / (self::SAMPLES - 1)), $background))
            ->map(fn (Color $color) => sprintf('%02x%02x%02x', $color->red, $color->green, $color->blue))
            ->implode('');
    }

    protected function over(Color $color, Color $background): Color
    {
        return new Color(...array_map(
            fn (int $channel, int $under) => (int) round(($channel * $color->alpha + $under * (255 - $color->alpha)) / 255),
            [$color->red, $color->green, $color->blue],
            [$background->red, $background->green, $background->blue],
        ));
    }

    protected function color(Color $color): string
    {
        return sprintf('%s setrgbcolor', $this->numbers($color->red / 255, $color->green / 255, $color->blue / 255));
    }

    protected function commands(Path $path): string
    {
        return implode("\n", array_map(fn (Operation $operation) => match (true) {
            $operation instanceof Move => "{$this->numbers($operation->x, $operation->y)} moveto",
            $operation instanceof Line => "{$this->numbers($operation->x, $operation->y)} lineto",
            $operation instanceof Curve => "{$this->numbers($operation->x1, $operation->y1, $operation->x2, $operation->y2, $operation->x, $operation->y)} curveto",
            default => 'closepath',
        }, $path->operations()));
    }
}

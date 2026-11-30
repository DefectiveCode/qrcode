<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render\Backend;

use GdImage;
use UnhandledMatchError;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Encoder\Render\Line;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Move;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Shared\Image\Bitmap;
use DefectiveCode\QrCode\Encoder\Render\Close;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Curve;
use DefectiveCode\QrCode\Encoder\Render\Layer;
use DefectiveCode\QrCode\Encoder\Render\Space;
use DefectiveCode\QrCode\Encoder\Render\Canvas;
use DefectiveCode\QrCode\Encoder\Render\Format;
use DefectiveCode\QrCode\Encoder\Render\Gradient;
use DefectiveCode\QrCode\Encoder\Render\Operation;
use DefectiveCode\QrCode\Encoder\Render\ImagePaint;
use DefectiveCode\QrCode\Encoder\Render\ImageStyle;
use DefectiveCode\QrCode\Encoder\Render\Formats\Eps;
use DefectiveCode\QrCode\Exceptions\UnsupportedPaint;
use DefectiveCode\QrCode\Exceptions\UnsupportedFormat;
use DefectiveCode\QrCode\Encoder\Render\LinearGradient;
use DefectiveCode\QrCode\Encoder\Render\RadialGradient;

class EpsBackend implements Backend
{
    use Boxes;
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

        $images = $canvas->images();
        $indexes = $images->keys()->flip();

        return implode("\n", [
            '%!PS-Adobe-3.0 EPSF-3.0',
            sprintf('%%%%BoundingBox: 0 0 %d %d', $canvas->size, $canvas->size),
            '%%LanguageLevel: 3',
            '%%EndComments',
            'gsave',
            sprintf('0 %d translate %d %d div dup neg scale', $canvas->size, $canvas->size, $canvas->extent),
            sprintf('0 0 %d %d rectclip', $canvas->extent, $canvas->extent),
            $this->background($canvas),
            ...($images->isEmpty() ? [] : [sprintf('%d dict begin', $images->count() + 1)]),
            ...$images->values()->map(fn (ImagePaint $paint, int $index) => $this->definition($paint, $index, $canvas))->all(),
            ...array_map(fn (Layer $layer, int $index) => $this->layer($layer, $canvas, $indexes, array_slice($canvas->layers, 0, $index)), $canvas->layers, array_keys($canvas->layers)),
            ...($images->isEmpty() ? [] : ['end']),
            'grestore',
            'showpage',
            '%%EOF',
        ]);
    }

    protected function background(Canvas $canvas): string
    {
        return sprintf("%s\n0 0 %d %d rectfill", $this->color($canvas->background), $canvas->extent, $canvas->extent);
    }

    /**
     * @param  Collection<string, int>  $indexes
     * @param  array<int, Layer>  $beneath
     */
    protected function layer(Layer $layer, Canvas $canvas, Collection $indexes, array $beneath): string
    {
        $paint = $layer->paint;

        return match (true) {
            $paint instanceof Color => $this->flat($layer->path, $paint, $beneath, $canvas->background),
            $paint instanceof Gradient && $paint->space === Space::Shape => implode("\n", [
                '1 dict begin',
                "/S {$this->shading($paint, $canvas->background)} def",
                ...$layer->path->shapes()->map(fn (Path $shape) => $this->shade($shape, $paint, $canvas, 'S'))->all(),
                'end',
            ]),
            $paint instanceof Gradient => $this->shade($layer->path, $paint, $canvas, $this->shading($paint, $canvas->background)),
            $paint instanceof ImagePaint => $this->image($layer->path, $paint, $canvas, $indexes),
            $paint instanceof Logo => $this->logo($layer->path, $paint, $canvas),
            default => throw UnsupportedPaint::for($paint),
        };
    }

    /**
     * @param  array<int, Layer>  $beneath
     */
    protected function flat(Path $path, Color $paint, array $beneath, Color $background): string
    {
        return $this->regions($path, $paint, $beneath, $background)
            ->map(function (array $region) use ($path, $paint): string {
                [$clips, $under] = $region;
                $fill = [$this->commands($path), $this->color($this->over($paint, $under)), 'fill'];

                return implode("\n", $clips === [] ? $fill : ['gsave', ...array_map(fn (Path $clip) => "{$this->commands($clip)}\nclip\nnewpath", $clips), ...$fill, 'grestore']);
            })
            ->implode("\n");
    }

    /**
     * @param  array<int, Layer>  $beneath
     * @return Collection<int, array{list<Path>, Color}>
     */
    protected function regions(Path $path, Color $paint, array $beneath, Color $background): Collection
    {
        $bounds = $path->bounds();
        /** @var Collection<int, array{list<Path>, Color}> $bare */
        $bare = collect([[[], $background]]);

        return collect($paint->alpha === 255 ? [] : $beneath)->reduce(fn (Collection $regions, Layer $layer) => $this->split($regions, $layer, $bounds), $bare);
    }

    /**
     * @param  Collection<int, array{list<Path>, Color}>  $regions
     * @param  array{float, float, float, float}  $bounds
     * @return Collection<int, array{list<Path>, Color}>
     */
    protected function split(Collection $regions, Layer $layer, array $bounds): Collection
    {
        $color = $layer->paint;
        $near = new Path($layer->path->shapes()->filter(fn (Path $shape) => $this->overlaps($shape->bounds(), $bounds))->flatMap(fn (Path $shape) => $shape->operations())->values()->all());

        return $color instanceof Color && $near->operations() !== []
            ? $regions->concat($regions->map(fn (array $region) => [[...$region[0], $near], $this->over($color, $region[1])]))
            : $regions;
    }

    protected function definition(ImagePaint $paint, int $index, Canvas $canvas): string
    {
        $side = $this->side($paint, $canvas);

        return $this->data("I{$index}", $this->rows($paint->texture($canvas->background, $canvas->modules()), $side, $side, $canvas->background));
    }

    /**
     * @param  list<string>  $rows
     */
    protected function data(string $name, array $rows): string
    {
        return implode("\n", ["/{$name} [", ...$rows, '] def']);
    }

    protected function colorimage(string $name, int $width, int $height): string
    {
        return "/R 0 def\n{$width} {$height} 8 [{$width} 0 0 {$height} 0 0] {{$name} R get /R R 1 add def} false 3 colorimage";
    }

    /**
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     * @return list<string>
     */
    protected function rows(GdImage $source, int $width, int $height, Color $background): array
    {
        $image = imagecreatetruecolor($width, $height);

        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, ($background->red << 16) | ($background->green << 8) | $background->blue);
        imagecopyresized($image, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        return array_map(
            fn (int $y) => '<'.implode("\n", str_split(implode('', array_map(fn (int $x) => sprintf('%06x', (int) imagecolorat($image, $x, $y) & 0xFFFFFF), range(0, $width - 1))), self::WRAP)).'>',
            range(0, $height - 1),
        );
    }

    protected function logo(Path $path, Logo $logo, Canvas $canvas): string
    {
        [$left, $top, $right, $bottom] = $path->bounds();
        $points = 2 * $canvas->size / $canvas->extent;
        $factor = min($points, Logo::SIZE / max($right - $left, $bottom - $top));
        $width = max(1, (int) round(($right - $left) * $factor));
        $height = max(1, (int) round(($bottom - $top) * $factor));
        $raster = $logo->raster();
        $sample = Bitmap::canvas($width, $height);

        imagecopyresampled($sample, $raster, 0, 0, 0, 0, $width, $height, imagesx($raster), imagesy($raster));

        return implode("\n", [
            'gsave',
            '2 dict begin',
            $this->data('L', $this->rows($sample, $width, $height, $canvas->background)),
            sprintf('[%s] concat', $this->numbers($right - $left, 0, 0, $bottom - $top, $left, $top)),
            $this->colorimage('L', $width, $height),
            'end',
            'grestore',
        ]);
    }

    /**
     * @param  Collection<string, int>  $indexes
     */
    protected function image(Path $path, ImagePaint $paint, Canvas $canvas, Collection $indexes): string
    {
        [$x, $y, $size] = $canvas->symbol();
        $side = $this->side($paint, $canvas);
        $index = $indexes[serialize($paint)];

        return implode("\n", [
            'gsave',
            $this->commands($path),
            'clip',
            sprintf('[%s] concat', $this->numbers($size, 0, 0, $size, $x, $y)),
            $this->colorimage("I{$index}", $side, $side),
            'grestore',
        ]);
    }

    /**
     * @return int<1, max>
     */
    protected function side(ImagePaint $paint, Canvas $canvas): int
    {
        return $paint->style === ImageStyle::Mosaic ? $canvas->modules() : ImagePaint::SIZE;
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
            $operation instanceof Close => 'closepath',
            default => throw new UnhandledMatchError,
        }, $path->operations()));
    }
}

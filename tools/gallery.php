<?php

declare(strict_types=1);

use DefectiveCode\QrCode\Matrix;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\Render\Eye;
use DefectiveCode\QrCode\Render\Fill;
use DefectiveCode\QrCode\Render\Stop;
use DefectiveCode\QrCode\Render\Color;
use DefectiveCode\QrCode\Render\Space;
use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Render\Format;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Render\EyeFill;
use DefectiveCode\QrCode\ErrorCorrection;
use DefectiveCode\QrCode\Render\Renderer;
use DefectiveCode\QrCode\Render\DotModule;
use DefectiveCode\QrCode\Render\Renderers;
use DefectiveCode\QrCode\Render\CircleBall;
use DefectiveCode\QrCode\Render\SquareBall;
use DefectiveCode\QrCode\Render\CircleFrame;
use DefectiveCode\QrCode\Render\Formats\Bmp;
use DefectiveCode\QrCode\Render\Formats\Eps;
use DefectiveCode\QrCode\Render\Formats\Gif;
use DefectiveCode\QrCode\Render\Formats\Png;
use DefectiveCode\QrCode\Render\Formats\Svg;
use DefectiveCode\QrCode\Render\RoundedBall;
use DefectiveCode\QrCode\Render\SquareFrame;
use DefectiveCode\QrCode\Render\ClassyModule;
use DefectiveCode\QrCode\Render\Formats\Avif;
use DefectiveCode\QrCode\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Render\Formats\Tiff;
use DefectiveCode\QrCode\Render\Formats\WebP;
use DefectiveCode\QrCode\Render\RoundedFrame;
use DefectiveCode\QrCode\Render\SquareModule;
use DefectiveCode\QrCode\Render\DiamondModule;
use DefectiveCode\QrCode\Render\ImageRenderer;
use DefectiveCode\QrCode\Render\RoundedModule;
use DefectiveCode\QrCode\Render\LinearGradient;
use DefectiveCode\QrCode\Render\RadialGradient;
use DefectiveCode\QrCode\Render\Backend\Backend;
use DefectiveCode\QrCode\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Render\Backend\EpsBackend;
use DefectiveCode\QrCode\Render\Backend\SvgBackend;
use DefectiveCode\QrCode\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Render\Backend\ImagickBackend;

require __DIR__.'/../vendor/autoload.php';

$directory = __DIR__.'/../gallery';

$modules = [
    'square' => [new SquareModule, 'new SquareModule'],
    'dot' => [new DotModule, 'new DotModule'],
    'rounded' => [new RoundedModule, 'new RoundedModule'],
    'diamond' => [new DiamondModule, 'new DiamondModule'],
    'classy' => [new ClassyModule, 'new ClassyModule'],
];

$frames = [
    'square' => [new SquareFrame, 'new SquareFrame'],
    'rounded' => [new RoundedFrame, 'new RoundedFrame'],
    'circle' => [new CircleFrame, 'new CircleFrame'],
];

$balls = [
    'square' => [new SquareBall, 'new SquareBall'],
    'rounded' => [new RoundedBall, 'new RoundedBall'],
    'circle' => [new CircleBall, 'new CircleBall'],
];

$two = [
    [new Stop(0.0, Color::hex('#1e3a8a')), new Stop(1.0, Color::hex('#db2777'))],
    "[new Stop(0.0, Color::hex('#1e3a8a')), new Stop(1.0, Color::hex('#db2777'))]",
];

$three = [
    [new Stop(0.0, Color::hex('#1e3a8a')), new Stop(0.5, Color::hex('#7c3aed')), new Stop(1.0, Color::hex('#c2410c'))],
    "[new Stop(0.0, Color::hex('#1e3a8a')), new Stop(0.5, Color::hex('#7c3aed')), new Stop(1.0, Color::hex('#c2410c'))]",
];

$translucent = [
    [new Stop(0.0, Color::hex('#1e3a8acc')), new Stop(1.0, Color::hex('#7c3aedcc'))],
    "[new Stop(0.0, Color::hex('#1e3a8acc')), new Stop(1.0, Color::hex('#7c3aedcc'))]",
];

$gradients = [
    'linear-0' => ['Linear gradient at 0°', fn (Space $space) => ['paint' => new LinearGradient($two[0], 0.0, $space), 'php' => "new LinearGradient({$two[1]}, 0.0, Space::{$space->name})"]],
    'linear-45' => ['Linear gradient at 45°', fn (Space $space) => ['paint' => new LinearGradient($two[0], 45.0, $space), 'php' => "new LinearGradient({$two[1]}, 45.0, Space::{$space->name})"]],
    'linear-90' => ['Linear gradient at 90°', fn (Space $space) => ['paint' => new LinearGradient($two[0], 90.0, $space), 'php' => "new LinearGradient({$two[1]}, 90.0, Space::{$space->name})"]],
    'linear-315' => ['Linear gradient at 315°', fn (Space $space) => ['paint' => new LinearGradient($two[0], 315.0, $space), 'php' => "new LinearGradient({$two[1]}, 315.0, Space::{$space->name})"]],
    'radial' => ['Radial gradient', fn (Space $space) => ['paint' => new RadialGradient($two[0], space: $space), 'php' => "new RadialGradient({$two[1]}, space: Space::{$space->name})"]],
    'three-stop' => ['Three-stop linear gradient at 45°', fn (Space $space) => ['paint' => new LinearGradient($three[0], 45.0, $space), 'php' => "new LinearGradient({$three[1]}, 45.0, Space::{$space->name})"]],
    'translucent' => ['Translucent linear gradient at 45°', fn (Space $space) => ['paint' => new LinearGradient($translucent[0], 45.0, $space), 'php' => "new LinearGradient({$translucent[1]}, 45.0, Space::{$space->name})"]],
];

$module = new DotModule;
$eye = new Eye(new RoundedFrame, new CircleBall);
$styled = 'new Style(size: 300, module: new DotModule, eye: new Eye(new RoundedFrame, new CircleBall), fill: %s)';

$entries = [
    ...collect(array_keys($modules))
        ->crossJoin(array_keys($frames), array_keys($balls))
        ->map(fn (array $combination) => [
            'slug' => "{$combination[0]}-module-{$combination[1]}-frame-{$combination[2]}-ball",
            'description' => "{$combination[0]} modules with a {$combination[1]} eye frame and a {$combination[2]} eye ball, black on white",
            'php' => "new Style(size: 300, module: {$modules[$combination[0]][1]}, eye: new Eye({$frames[$combination[1]][1]}, {$balls[$combination[2]][1]}))",
            'style' => new Style(300, module: $modules[$combination[0]][0], eye: new Eye($frames[$combination[1]][0], $balls[$combination[2]][0])),
        ]),
    ...collect($gradients)
        ->flatMap(fn (array $gradient, string $slug) => collect(Space::cases())->map(fn (Space $space) => ['space' => $space, ...$gradient[1]($space)])->map(fn (array $variant) => [
            'slug' => "{$slug}-".strtolower($variant['space']->name),
            'description' => "{$gradient[0]} in Space::{$variant['space']->name} on dot modules with a rounded frame and circle ball",
            'php' => sprintf($styled, "new Fill({$variant['php']})"),
            'style' => new Style(300, module: $module, eye: $eye, fill: new Fill($variant['paint'])),
        ])),
    [
        'slug' => 'per-corner-eyes',
        'description' => 'A different frame and ball colour on each corner, black modules',
        'php' => sprintf($styled, "new Fill(topLeft: new EyeFill(Color::hex('#c2410c'), Color::hex('#1e3a8a')), topRight: new EyeFill(Color::hex('#0f766e'), Color::hex('#c2410c')), bottomLeft: new EyeFill(Color::hex('#7c3aed'), Color::hex('#0f766e')))"),
        'style' => new Style(300, module: $module, eye: $eye, fill: new Fill(
            topLeft: new EyeFill(Color::hex('#c2410c'), Color::hex('#1e3a8a')),
            topRight: new EyeFill(Color::hex('#0f766e'), Color::hex('#c2410c')),
            bottomLeft: new EyeFill(Color::hex('#7c3aed'), Color::hex('#0f766e')),
        )),
    ],
    [
        'slug' => 'eye-colors',
        'description' => 'Orange frames and navy balls on every eye, black modules',
        'php' => sprintf($styled, "new Fill(eye: new EyeFill(Color::hex('#c2410c'), Color::hex('#1e3a8a')))"),
        'style' => new Style(300, module: $module, eye: $eye, fill: new Fill(eye: new EyeFill(Color::hex('#c2410c'), Color::hex('#1e3a8a')))),
    ],
    [
        'slug' => 'eye-frame-color',
        'description' => 'Teal frames only, balls and modules stay black',
        'php' => sprintf($styled, "new Fill(eye: new EyeFill(frame: Color::hex('#0f766e')))"),
        'style' => new Style(300, module: $module, eye: $eye, fill: new Fill(eye: new EyeFill(frame: Color::hex('#0f766e')))),
    ],
    [
        'slug' => 'gradient-eyes-shape',
        'description' => 'A linear 45° frame and radial ball gradient in Space::Shape, black modules',
        'php' => sprintf($styled, "new Fill(eye: new EyeFill(new LinearGradient({$two[1]}, 45.0, Space::Shape), new RadialGradient({$two[1]}, space: Space::Shape)))"),
        'style' => new Style(300, module: $module, eye: $eye, fill: new Fill(eye: new EyeFill(new LinearGradient($two[0], 45.0, Space::Shape), new RadialGradient($two[0], space: Space::Shape)))),
    ],
    [
        'slug' => 'gradient-eyes-symbol',
        'description' => 'A linear 45° frame and radial ball gradient in Space::Symbol, black modules',
        'php' => sprintf($styled, "new Fill(eye: new EyeFill(new LinearGradient({$two[1]}, 45.0, Space::Symbol), new RadialGradient({$two[1]}, space: Space::Symbol)))"),
        'style' => new Style(300, module: $module, eye: $eye, fill: new Fill(eye: new EyeFill(new LinearGradient($two[0], 45.0, Space::Symbol), new RadialGradient($two[0], space: Space::Symbol)))),
    ],
    [
        'slug' => 'legacy-dot',
        'description' => "4.x style('dot', .9)",
        'php' => 'new Style(size: 300, module: new DotModule(0.9))',
        'style' => new Style(300, module: new DotModule(0.9)),
    ],
    [
        'slug' => 'legacy-round',
        'description' => "4.x style('round')",
        'php' => 'new Style(size: 300, module: new RoundedModule)',
        'style' => new Style(300, module: new RoundedModule),
    ],
    [
        'slug' => 'legacy-eye-circle',
        'description' => "4.x eye('circle')",
        'php' => 'new Style(size: 300, eye: new Eye(new SquareFrame, new CircleBall))',
        'style' => new Style(300, eye: new Eye(new SquareFrame, new CircleBall)),
    ],
];

$formatEntries = [
    [
        'slug' => 'format-default',
        'description' => 'The default style, black on white',
        'php' => 'new Style(size: 300)',
        'style' => new Style(300),
    ],
    [
        'slug' => 'format-translucent-gradient',
        'description' => 'A translucent linear 45° gradient over a transparent background, square modules',
        'php' => "new Style(size: 300, fill: new Fill(new LinearGradient({$translucent[1]}, 45.0), Color::hex('#ffffff00')))",
        'style' => new Style(300, fill: new Fill(new LinearGradient($translucent[0], 45.0), Color::hex('#ffffff00'))),
    ],
    [
        'slug' => 'format-dot-circle-eyes',
        'description' => 'Dot modules with a circle eye frame and a circle eye ball, black on white',
        'php' => 'new Style(size: 300, module: new DotModule, eye: new Eye(new CircleFrame, new CircleBall))',
        'style' => new Style(300, module: new DotModule, eye: new Eye(new CircleFrame, new CircleBall)),
    ],
];

$installed = collect([new SvgBackend, new EpsBackend, ...(new class extends Renderers
{
    /**
     * @return list<Backend>
     */
    public static function installed(): array
    {
        return self::engines();
    }
})::installed()])->map(fn (Backend $backend) => $backend::class);

$backends = collect([
    'svg' => new SvgBackend,
    'eps' => new EpsBackend,
    'vips' => new VipsBackend,
    'imagick' => new ImagickBackend,
    'gd' => new GdBackend,
])->filter(fn (Backend $backend) => $installed->contains($backend::class));

$formats = [new Svg, new Png, new Jpeg, new Gif, new WebP, new Avif, new Tiff, new Bmp, new Eps];

$combinations = collect($formats)->flatMap(fn (Format $format) => $backends->map(fn (Backend $backend, string $name) => ['format' => $format, 'name' => $name, 'backend' => $backend, 'supported' => $backend->supports($format)])->values());

$ghostscript = trim((string) shell_exec('command -v gs')) !== '';

$engines = [
    'svg' => ['svg', new ImageRenderer(new SvgBackend, new Svg)],
    'vips' => ['png', new ImageRenderer(new VipsBackend, new Png)],
    'imagick' => ['png', new ImageRenderer(new ImagickBackend, new Png)],
    'gd' => ['png', new ImageRenderer(new GdBackend, new Png)],
];

$matrix = (new PhpEncoder)->encode('https://defectivecode.com/qrcode', new EncodeOptions(ErrorCorrection::Medium));

/**
 * @param  array{slug: string, description: string, php: string, style: Style}  $entry
 * @param  array{string, Renderer}  $engine
 * @return array{slug: string, engine: string, seconds: float, error: ?string}
 */
function render(Matrix $matrix, array $entry, string $name, array $engine, string $directory): array
{
    $start = hrtime(true);

    try {
        $image = $engine[1]->render($matrix, $entry['style']);
    } catch (Throwable $error) {
        return ['slug' => $entry['slug'], 'engine' => $name, 'seconds' => (hrtime(true) - $start) / 1e9, 'error' => $error::class.': '.$error->getMessage()];
    }

    $seconds = (hrtime(true) - $start) / 1e9;
    file_put_contents("{$directory}/{$entry['slug']}-{$name}.{$engine[0]}", $image);

    return ['slug' => $entry['slug'], 'engine' => $name, 'seconds' => $seconds, 'error' => null];
}

/**
 * @param  array{slug: string, description: string, php: string, style: Style}  $entry
 * @return array{slug: string, format: string, engine: string, seconds: float, result: string, error: ?string}
 */
function encode(Matrix $matrix, array $entry, Format $format, string $name, Backend $backend, bool $supported, string $directory, bool $ghostscript): array
{
    if (! $supported) {
        return ['slug' => $entry['slug'], 'format' => $format->name(), 'engine' => $name, 'seconds' => 0.0, 'result' => 'unsupported', 'error' => null];
    }

    $file = "{$entry['slug']}-{$format->name()}-{$name}.{$format->name()}";
    $start = hrtime(true);

    try {
        $image = (new ImageRenderer($backend, $format))->render($matrix, $entry['style']);
    } catch (Throwable $error) {
        return ['slug' => $entry['slug'], 'format' => $format->name(), 'engine' => $name, 'seconds' => (hrtime(true) - $start) / 1e9, 'result' => 'failed', 'error' => $error::class.': '.$error->getMessage()];
    }

    $seconds = (hrtime(true) - $start) / 1e9;
    file_put_contents("{$directory}/{$file}", $image);
    $previewed = ! ($format instanceof Eps && $ghostscript) || preview("{$directory}/{$file}");

    return ['slug' => $entry['slug'], 'format' => $format->name(), 'engine' => $name, 'seconds' => $seconds, 'result' => $previewed ? $file : 'failed', 'error' => $previewed ? null : 'Ghostscript could not rasterize the EPS'];
}

function preview(string $eps): bool
{
    exec(sprintf('gs -q -dSAFER -dBATCH -dNOPAUSE -dEPSCrop -sDEVICE=png16m -r72 -sOutputFile=%s %s', escapeshellarg("{$eps}.png"), escapeshellarg($eps)), result_code: $code);

    return $code === 0;
}

is_dir($directory) || mkdir($directory, 0755, true);

$renders = collect($entries)->flatMap(fn (array $entry) => collect($engines)->map(fn (array $engine, string $name) => render($matrix, $entry, $name, $engine, $directory))->values());

$encodes = collect($formatEntries)->flatMap(fn (array $entry) => $combinations->map(fn (array $combination) => encode($matrix, $entry, $combination['format'], $combination['name'], $combination['backend'], $combination['supported'], $directory, $ghostscript)));

file_put_contents("{$directory}/index.json", json_encode(
    [
        ...collect($entries)->map(fn (array $entry) => ['slug' => $entry['slug'], 'description' => $entry['description'], 'php' => $entry['php']])->all(),
        ...collect($formatEntries)->map(fn (array $entry) => ['slug' => $entry['slug'], 'description' => $entry['description'], 'php' => $entry['php'], 'formats' => $encodes->where('slug', $entry['slug'])->groupBy('format')->map(fn (Collection $results) => $results->pluck('result', 'engine'))])->all(),
    ],
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
));

$failures = $renders->whereNotNull('error');
$broken = $encodes->where('result', 'failed');
$written = $encodes->whereNotIn('result', ['unsupported', 'failed']);

echo sprintf("%d styles, %d images written, %d failed\n", count($entries) + count($formatEntries), $renders->count() - $failures->count() + $written->count(), $failures->count() + $broken->count());
echo $encodes->groupBy('format')->map(fn (Collection $results, string $format) => sprintf("%-8s %3d written, %3d unsupported, %d failed\n", $format, $results->whereNotIn('result', ['unsupported', 'failed'])->count(), $results->where('result', 'unsupported')->count(), $results->where('result', 'failed')->count()))->implode('');
echo collect($engines)->keys()->map(fn (string $engine) => sprintf("%-8s %7.2fs\n", $engine, $renders->where('engine', $engine)->sum(fn (array $render) => $render['seconds'])))->implode('');
echo $ghostscript ? '' : "gs not found, skipped the EPS previews\n";
echo $failures->map(fn (array $failure) => "FAILED {$failure['slug']} on {$failure['engine']}: {$failure['error']}\n")->implode('');
echo $broken->map(fn (array $failure) => "FAILED {$failure['slug']} {$failure['format']} on {$failure['engine']}: {$failure['error']}\n")->implode('');

exit($failures->isEmpty() && $broken->isEmpty() ? 0 : 1);

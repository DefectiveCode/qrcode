<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use DefectiveCode\QrCode\Config;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\DataTypes\EPC;
use DefectiveCode\QrCode\DataTypes\Geo;
use DefectiveCode\QrCode\DataTypes\Pix;
use DefectiveCode\QrCode\DataTypes\SMS;
use DefectiveCode\QrCode\DataTypes\Upi;
use DefectiveCode\QrCode\DataTypes\Url;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\DataTypes\WiFi;
use DefectiveCode\QrCode\DataTypes\Brand;
use DefectiveCode\QrCode\DataTypes\Email;
use DefectiveCode\QrCode\DataTypes\Emvco;
use DefectiveCode\QrCode\DataTypes\VCard;
use DefectiveCode\QrCode\DataTypes\Crypto;
use DefectiveCode\QrCode\DataTypes\MeCard;
use DefectiveCode\QrCode\Shared\Codewords;
use DefectiveCode\QrCode\DataTypes\Address;
use DefectiveCode\QrCode\DataTypes\Calendar;
use DefectiveCode\QrCode\DataTypes\DataType;
use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\DataTypes\Lightning;
use DefectiveCode\QrCode\DataTypes\PromptPay;
use DefectiveCode\QrCode\Encoder\Php\Segment;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Space;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\DataTypes\PhoneNumber;
use DefectiveCode\QrCode\DataTypes\SwissQrBill;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Encoder\Render\Format;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Encoder\Render\EyeFill;
use DefectiveCode\QrCode\Exceptions\InvalidLogo;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\DataTypes\EthereumToken;
use DefectiveCode\QrCode\Encoder\Render\Composer;
use DefectiveCode\QrCode\Encoder\Render\Knockout;
use DefectiveCode\QrCode\Encoder\Render\Renderer;
use DefectiveCode\QrCode\Encoder\Render\Direction;
use DefectiveCode\QrCode\Encoder\Render\DotModule;
use DefectiveCode\QrCode\Encoder\Render\Renderers;
use DefectiveCode\QrCode\DataTypes\OneTimePassword;
use DefectiveCode\QrCode\Encoder\Render\BarsModule;
use DefectiveCode\QrCode\Encoder\Render\CircleBall;
use DefectiveCode\QrCode\Encoder\Render\ImagePaint;
use DefectiveCode\QrCode\Encoder\Render\ImageStyle;
use DefectiveCode\QrCode\Encoder\Render\LeafModule;
use DefectiveCode\QrCode\Encoder\Render\PlusModule;
use DefectiveCode\QrCode\Encoder\Render\SquareBall;
use DefectiveCode\QrCode\Encoder\Render\StarModule;
use DefectiveCode\QrCode\Encoder\Render\CircleFrame;
use DefectiveCode\QrCode\Encoder\Render\Formats\Bmp;
use DefectiveCode\QrCode\Encoder\Render\Formats\Eps;
use DefectiveCode\QrCode\Encoder\Render\Formats\Gif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\Formats\Svg;
use DefectiveCode\QrCode\Encoder\Render\HeartModule;
use DefectiveCode\QrCode\Encoder\Render\ModuleShape;
use DefectiveCode\QrCode\Encoder\Render\RoundedBall;
use DefectiveCode\QrCode\Encoder\Render\SquareFrame;
use DefectiveCode\QrCode\Tests\Fixtures\OfflineLogo;
use DefectiveCode\QrCode\Encoder\Render\ClassyModule;
use DefectiveCode\QrCode\Encoder\Render\Formats\Avif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Encoder\Render\Formats\Tiff;
use DefectiveCode\QrCode\Encoder\Render\Formats\WebP;
use DefectiveCode\QrCode\Encoder\Render\RoundedFrame;
use DefectiveCode\QrCode\Encoder\Render\SquareModule;
use DefectiveCode\QrCode\Encoder\Render\DiamondModule;
use DefectiveCode\QrCode\Encoder\Render\HexagonModule;
use DefectiveCode\QrCode\Encoder\Render\ImageRenderer;
use DefectiveCode\QrCode\Encoder\Render\RoundedModule;
use DefectiveCode\QrCode\Encoder\Render\LinearGradient;
use DefectiveCode\QrCode\Encoder\Render\RadialGradient;
use DefectiveCode\QrCode\Encoder\Render\SquircleModule;
use DefectiveCode\QrCode\Encoder\Render\TriangleModule;
use DefectiveCode\QrCode\Encoder\Render\Backend\Backend;
use DefectiveCode\QrCode\Encoder\Render\VariedDotsModule;
use DefectiveCode\QrCode\Encoder\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\EpsBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\SvgBackend;
use DefectiveCode\QrCode\Encoder\Render\GappedSquareModule;
use DefectiveCode\QrCode\Encoder\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Encoder\Render\ClassyRoundedModule;
use DefectiveCode\QrCode\Encoder\Render\ConnectedDotsModule;
use DefectiveCode\QrCode\Encoder\Render\Backend\ImagickBackend;

require __DIR__.'/../vendor/autoload.php';

$directory = __DIR__.'/../gallery';

$modules = [
    'square' => [new SquareModule, 'new SquareModule'],
    'dot' => [new DotModule, 'new DotModule'],
    'rounded' => [new RoundedModule, 'new RoundedModule'],
    'diamond' => [new DiamondModule, 'new DiamondModule'],
    'classy' => [new ClassyModule, 'new ClassyModule'],
    'gapped-square' => [new GappedSquareModule, 'new GappedSquareModule'],
    'horizontal-bars' => [new BarsModule, 'new BarsModule'],
    'vertical-bars' => [new BarsModule(Direction::Vertical), 'new BarsModule(Direction::Vertical)'],
    'classy-rounded' => [new ClassyRoundedModule, 'new ClassyRoundedModule'],
    'leaf' => [new LeafModule, 'new LeafModule'],
    'connected-dots' => [new ConnectedDotsModule, 'new ConnectedDotsModule'],
    'squircle' => [new SquircleModule, 'new SquircleModule'],
    'varied-dots' => [new VariedDotsModule, 'new VariedDotsModule'],
    'star' => [new StarModule, 'new StarModule'],
    'heart' => [new HeartModule, 'new HeartModule'],
    'plus' => [new PlusModule, 'new PlusModule'],
    'hexagon' => [new HexagonModule, 'new HexagonModule'],
    'triangle' => [new TriangleModule, 'new TriangleModule'],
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

$backends = collect([new SvgBackend, new EpsBackend, ...Renderers::engines()])->keyBy(fn (Backend $backend) => strtolower(Str::before(class_basename($backend), 'Backend')));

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

$exceeded = function (int $version, ModuleShape $shape, ?ImagePaint $paint = null): ?int {
    $limit = $paint?->style === ImageStyle::Halftone ? Composer::HALFTONE_CAP : Composer::SCAN_LIMITS[$shape::class] ?? null;

    return $limit !== null && $version > $limit ? $limit : null;
};
$beyond = fn (?int $limit): string => $limit === null ? '' : ", above its scan limit of version {$limit}, so rendered with ignoreScanLimits: true";
$ignore = fn (?int $limit): string => $limit === null ? '' : ', ignoreScanLimits: true';

$scanMatrices = collect([10, 25])->mapWithKeys(fn (int $version) => [$version => (new PhpEncoder)->encode('https://defectivecode.com/qrcode', new EncodeOptions(ErrorCorrection::Medium, version: $version))]);

$scanEntries = collect($modules)
    ->flatMap(fn (array $shape, string $name) => $scanMatrices->map(fn (Matrix $scanMatrix, int $version) => ['shape' => $shape, 'name' => $name, 'version' => $version, 'matrix' => $scanMatrix, 'limit' => $exceeded($version, $shape[0])])->values())
    ->map(fn (array $scan) => [
        'slug' => "scan-{$scan['name']}-v{$scan['version']}",
        'description' => "{$scan['name']} modules at version {$scan['version']} and 600 px, for the scan check".$beyond($scan['limit']),
        'php' => "new Style(size: 600, module: {$scan['shape'][1]}".$ignore($scan['limit']).')',
        'style' => new Style(600, module: $scan['shape'][0], ignoreScanLimits: $scan['limit'] !== null),
        'matrix' => $scan['matrix'],
    ])
    ->all();

$images = [
    'logo' => Raster::picture('logo'),
    'gradient' => Raster::picture('gradient'),
    'photo' => Raster::picture('photo'),
];

$imageStyles = [
    'texture' => [ImageStyle::Texture, false, 'ImageStyle::Texture'],
    'texture-tint' => [ImageStyle::Texture, true, 'ImageStyle::Texture, tint: true'],
    'mosaic' => [ImageStyle::Mosaic, false, 'ImageStyle::Mosaic'],
    'mosaic-tint' => [ImageStyle::Mosaic, true, 'ImageStyle::Mosaic, tint: true'],
    'halftone' => [ImageStyle::Halftone, false, 'ImageStyle::Halftone'],
];

$imageShapes = collect($modules)->only(['square', 'dot', 'leaf', 'classy']);

$imageMatrices = collect([7, 10, 25])->mapWithKeys(fn (int $version) => [$version => (new PhpEncoder)->encode('https://defectivecode.com/qrcode', new EncodeOptions(ErrorCorrection::Medium, version: $version))]);

$imageEntries = collect($images)
    ->flatMap(fn (string $png, string $image) => collect($imageStyles)->map(fn (array $paint, string $look) => [
        'image' => $image,
        'look' => $look,
        'paint' => ImagePaint::fromBytes($png, $paint[0], tint: $paint[1]),
        'php' => "ImagePaint::fromPath('{$image}.png', {$paint[2]})",
    ])->values())
    ->flatMap(fn (array $variant) => $imageShapes
        ->filter(fn (array $shape, string $name) => $variant['paint']->style !== ImageStyle::Halftone || $name === 'square')
        ->map(fn (array $shape, string $name) => [...$variant, 'name' => $name, 'shape' => $shape])
        ->values())
    ->flatMap(fn (array $variant) => $imageMatrices->map(fn (Matrix $imageMatrix, int $version) => [...$variant, 'version' => $version, 'matrix' => $imageMatrix, 'limit' => $exceeded($version, $variant['shape'][0], $variant['paint'])])->values())
    ->map(fn (array $variant) => [
        'slug' => "image-{$variant['image']}-{$variant['look']}-{$variant['name']}-v{$variant['version']}",
        'description' => "The {$variant['image']} image as {$variant['look']} on {$variant['name']} modules at version {$variant['version']} and 600 px".$beyond($variant['limit']),
        'php' => "new Style(size: 600, module: {$variant['shape'][1]}, fill: new Fill({$variant['php']})".$ignore($variant['limit']).')',
        'style' => new Style(600, module: $variant['shape'][0], fill: new Fill($variant['paint']), ignoreScanLimits: $variant['limit'] !== null),
        'matrix' => $variant['matrix'],
    ])
    ->concat(collect([
        'placed-half' => [0.5, 0.5, 0.5, 'scale: 0.5'],
        'placed-corner' => [0.4, 0.7, 0.3, 'scale: 0.4, x: 0.7, y: 0.3'],
    ])
        ->flatMap(fn (array $placement, string $placed) => $imageShapes->only(['square', 'dot'])->map(fn (array $shape, string $name) => ['placement' => $placement, 'placed' => $placed, 'shape' => $shape, 'name' => $name])->values())
        ->flatMap(fn (array $variant) => $imageMatrices->only([7])->map(fn (Matrix $imageMatrix, int $version) => [
            'slug' => "image-logo-{$variant['placed']}-{$variant['name']}-v{$version}",
            'description' => "The logo image as texture-tint at {$variant['placement'][3]} on {$variant['name']} modules at version {$version} and 600 px",
            'php' => "new Style(size: 600, module: {$variant['shape'][1]}, fill: new Fill(ImagePaint::fromPath('logo.png', ImageStyle::Texture, tint: true, {$variant['placement'][3]})))",
            'style' => new Style(600, module: $variant['shape'][0], fill: new Fill(ImagePaint::fromBytes($images['logo'], tint: true, scale: $variant['placement'][0], x: $variant['placement'][1], y: $variant['placement'][2]))),
            'matrix' => $imageMatrix,
        ])->values()))
    ->all();

$logos = [
    'raster' => [Raster::picture('logo'), false, "Logo::fromPath('logo.png'"],
    'transparent' => [Raster::picture('transparent'), false, "Logo::fromPath('transparent.png'"],
    'svg' => ['<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 200"><circle cx="90" cy="100" r="75" fill="#e5322d"/><rect x="150" y="60" width="130" height="130" fill="#1b2a6b"/><polygon points="40,190 120,20 200,190" fill="#f6c200"/></svg>', true, 'Logo::fromSvg($svg'],
];

$logoShapes = collect($modules)->only(['square', 'dot', 'rounded']);

$logoMatrices = collect([5, 10, 20])->flatMap(fn (int $version) => collect([ErrorCorrection::Medium, ErrorCorrection::Quartile, ErrorCorrection::High])
    ->map(fn (ErrorCorrection $errorCorrection) => (new PhpEncoder)->encode('https://defectivecode.com/qrcode', new EncodeOptions($errorCorrection, version: $version, boostErrorCorrection: false))));

$logoExceeded = function (int $version, ModuleShape $shape): ?int {
    $limit = Composer::LOGO_SCAN_LIMITS[$shape::class] ?? null;

    return $limit !== null && $version > $limit ? $limit : null;
};

$logoVariants = collect($logos)
    ->flatMap(fn (array $logo, string $kind) => collect([0.15, 0.2, 0.25, 0.3])->map(fn (float $scale) => [
        'kind' => $kind,
        'scale' => $scale,
        'logo' => $logo[1] ? Logo::fromSvg($logo[0], $scale) : Logo::fromBytes($logo[0], $scale),
        'php' => "{$logo[2]}, scale: {$scale})",
    ]))
    ->flatMap(fn (array $variant) => $logoShapes->map(fn (array $shape, string $name) => [...$variant, 'name' => $name, 'shape' => $shape])->values())
    ->flatMap(fn (array $variant) => $logoMatrices->map(fn (Matrix $logoMatrix) => [...$variant, 'matrix' => $logoMatrix, ...damage($logoMatrix, $variant['logo'])]))
    ->map(fn (array $variant) => [
        ...$variant,
        'slug' => sprintf('logo-%s-%d-%s-%s-v%d', $variant['kind'], $variant['scale'] * 100, strtolower($variant['matrix']->errorCorrection->name), $variant['name'], $variant['matrix']->version),
        'about' => "The {$variant['kind']} logo at scale {$variant['scale']} on {$variant['name']} modules at version {$variant['matrix']->version}, ErrorCorrection::{$variant['matrix']->errorCorrection->name} and 600 px",
    ]);

$skippedLogos = $logoVariants
    ->filter(fn (array $variant) => $variant['skipped'] !== null)
    ->map(fn (array $variant) => ['slug' => $variant['slug'], 'description' => $variant['about'], 'skipped' => $variant['skipped']])
    ->values()
    ->all();

$logoEntries = $logoVariants
    ->filter(fn (array $variant) => $variant['skipped'] === null)
    ->map(fn (array $variant) => [...$variant, 'limit' => $exceeded($variant['matrix']->version, $variant['shape'][0]), 'logoLimit' => $logoExceeded($variant['matrix']->version, $variant['shape'][0]), 'capacity' => (int) floor(Composer::LOGO_MARGIN * Codewords::correctable($variant['matrix']->version, $variant['matrix']->errorCorrection))])
    ->map(fn (array $variant) => [...$variant, 'reasons' => array_values(array_filter([
        $variant['matrix']->errorCorrection === ErrorCorrection::High ? null : 'below High, override',
        $variant['limit'] === null ? null : "above its scan limit of version {$variant['limit']}",
        $variant['logoLimit'] === null ? null : "above its logo scan limit of version {$variant['logoLimit']}",
        $variant['damage'] <= $variant['capacity'] ? null : "its logo damaging {$variant['damage']} codewords in one block where the logo guard allows {$variant['capacity']}",
    ]))])
    ->map(fn (array $variant) => [...$variant, 'over' => $variant['reasons'] !== []])
    ->map(fn (array $variant) => [
        'slug' => $variant['slug'],
        'description' => $variant['about'].($variant['over'] ? ', '.implode(', ', $variant['reasons']).', so rendered with ignoreScanLimits: true' : ''),
        'php' => "new Style(size: 600, module: {$variant['shape'][1]}, logo: {$variant['php']}".($variant['over'] ? ', ignoreScanLimits: true' : '').')',
        'style' => new Style(600, module: $variant['shape'][0], logo: $variant['logo'], ignoreScanLimits: $variant['over']),
        'matrix' => $variant['matrix'],
    ])
    ->values()
    ->all();

$dataTypes = [
    'wifi-wpa' => ['A WPA network', WiFi::network('Defective Code')->encryption('WPA')->password('correct horse'), "WiFi::network('Defective Code')->encryption('WPA')->password('correct horse')"],
    'wifi-hidden' => ['A hidden WPA network', WiFi::network('Defective Hidden')->encryption('WPA')->password('correct horse')->hidden(), "WiFi::network('Defective Hidden')->encryption('WPA')->password('correct horse')->hidden()"],
    'wifi-nopass' => ['An open network', WiFi::network('Defective Guest')->encryption('nopass'), "WiFi::network('Defective Guest')->encryption('nopass')"],
    'wifi-escaped' => ['A network whose SSID and password need escaping', WiFi::network('My;Net:"x"\\')->encryption('WPA')->password('p;a,s:s"\\'), "WiFi::network('My;Net:\"x\"\\\\')->encryption('WPA')->password('p;a,s:s\"\\\\')"],
    'wifi-escaped-eci26' => ['A network whose SSID and password need escaping, with ECI 26', WiFi::network('My;Net:"x"\\')->encryption('WPA')->password('p;a,s:s"\\'), "WiFi::network('My;Net:\"x\"\\\\')->encryption('WPA')->password('p;a,s:s\"\\\\'), with eci: 26", 26],
    'wifi-enterprise' => ['A WPA2-Enterprise PEAP network', WiFi::network('Defective Corp')->password('correct horse')->enterprise('PEAP', 'ada', 'anon', 'MSCHAPV2'), "WiFi::network('Defective Corp')->password('correct horse')->enterprise('PEAP', 'ada', 'anon', 'MSCHAPV2')"],
    'wifi-sae' => ['A WPA3 SAE network with transition disable', WiFi::network('Defective WPA3')->encryption('SAE')->password('correct horse')->transitionDisable(1), "WiFi::network('Defective WPA3')->encryption('SAE')->password('correct horse')->transitionDisable(1)"],
    'vcard' => ['A vCard 3.0 contact', VCard::named('Ada', 'Lovelace')->organization('Analytical Engines, Ltd.')->title('Mathematician')->phones('+44 20 7946 0000')->emails('ada@example.com')->url('https://example.com/ada')->address('12 St James\'s Square, London')->note('Scanned from the gallery'), "VCard::named('Ada', 'Lovelace')->organization('Analytical Engines, Ltd.')->title('Mathematician')->phones('+44 20 7946 0000')->emails('ada@example.com')->url('https://example.com/ada')->address('12 St James\\'s Square, London')->note('Scanned from the gallery')"],
    'mecard' => ['A MeCard contact', MeCard::named('Ada', 'Lovelace')->organization('Analytical Engines, Ltd.')->title('Mathematician')->phones('+44 20 7946 0000')->emails('ada@example.com')->url('https://example.com/ada')->address('12 St James\'s Square, London')->note('Scanned from the gallery'), "MeCard::named('Ada', 'Lovelace')->organization('Analytical Engines, Ltd.')->title('Mathematician')->phones('+44 20 7946 0000')->emails('ada@example.com')->url('https://example.com/ada')->address('12 St James\\'s Square, London')->note('Scanned from the gallery')"],
    'calendar' => ['A calendar event starting at 14:00 New York time', Calendar::event('QR Code launch', new DateTimeImmutable('2026-11-02 14:00', new DateTimeZone('America/New_York')))->end(new DateTimeImmutable('2026-11-02 15:00', new DateTimeZone('America/New_York')))->location('Room 1, Main St')->description('Bring snacks'), "Calendar::event('QR Code launch', new DateTimeImmutable('2026-11-02 14:00', new DateTimeZone('America/New_York')))->end(new DateTimeImmutable('2026-11-02 15:00', new DateTimeZone('America/New_York')))->location('Room 1, Main St')->description('Bring snacks')"],
    'email' => ['An email with a spaced subject and body', Email::to('ada@example.com')->subject('Hello World')->body("Line 1\nLine 2 & more+plus é"), "Email::to('ada@example.com')->subject('Hello World')->body(\"Line 1\\nLine 2 & more+plus é\")"],
    'sms' => ['An SMS with a spaced, punctuated message', SMS::to('+15555555555')->message('Hello World & you?'), "SMS::to('+15555555555')->message('Hello World & you?')"],
    'geo' => ['A location', Geo::at(40.6892, -74.0445), 'Geo::at(40.6892, -74.0445)'],
    'tel' => ['A phone number', PhoneNumber::number('+15555555555'), "PhoneNumber::number('+15555555555')"],
    'epc' => ['The EPC069-12 V2 SEPA transfer example at ErrorCorrection::Medium', EPC::payee("François D'Alsace S.A.", 'FR1420041010050500013M02606')->amount(12.3)->text('Client:Marie Louise La Lune'), "EPC::payee(\"François D'Alsace S.A.\", 'FR1420041010050500013M02606')->amount(12.3)->text('Client:Marie Louise La Lune')"],
    'url' => ['A URL with a query', Url::to('https://defectivecode.com/qrcode')->query(['from' => 'gallery scan']), "Url::to('https://defectivecode.com/qrcode')->query(['from' => 'gallery scan'])"],
    'otpauth' => ['A TOTP authenticator secret', OneTimePassword::totp('JBSWY3DPEHPK3PXP', 'alice@example.com')->issuer('Defective Code'), "OneTimePassword::totp('JBSWY3DPEHPK3PXP', 'alice@example.com')->issuer('Defective Code')"],
    'upi' => ['A UPI payment request with a literal @ in pa', Upi::payee('shop@okaxis', 'Defective Shop')->amount(10.5)->note('Order 1'), "Upi::payee('shop@okaxis', 'Defective Shop')->amount(10.5)->note('Order 1')"],
];

$dataTypeEntries = collect($dataTypes)
    ->map(fn (array $type, string $slug) => [
        'slug' => "data-{$slug}",
        'description' => "{$type[0]}, payload ".json_encode((string) $type[1], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        'php' => $type[2],
        'style' => new Style(600),
        'matrix' => (new PhpEncoder)->encode((string) $type[1], new EncodeOptions(errorCorrection: $type[1]::errorCorrection() ?? ErrorCorrection::Medium, eci: $type[3] ?? null)),
    ])
    ->values()
    ->all();

$logoFor = function (DataType $type, Config $config): ?Logo {
    $current = Config::current();
    Config::use($config);

    try {
        return DataTypes::logoFor($type);
    } finally {
        Config::use($current);
    }
};

$payment = fn (string $slug, string $about, DataType $type, string $php, ?Logo $logo) => [
    'slug' => "data-{$slug}",
    'description' => "{$about}, payload ".json_encode((string) $type, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    'php' => $php,
    'style' => new Style(600, logo: $logo, ignoreScanLimits: $type::errorCorrection() !== null && $logo !== null),
    'matrix' => (new PhpEncoder)->encode((string) $type, new EncodeOptions(errorCorrection: $type::errorCorrection() ?? ($logo === null ? ErrorCorrection::Medium : ErrorCorrection::High))),
];

$bitcoin = Crypto::bitcoin('bc1qw508d6qejxtdg4y5r3zarvary0c5xw7kv8f3t4')->amount('0.001')->label('Defective Code');
$bill = SwissQrBill::creditor('CH6431961000004421557', new Address('Max Muster & Söhne', 'Musterstrasse', '123', '8000', 'Seldwyla', 'CH'), '000008207791225857421286694')->amount(50)->debtor(new Address('Simon Muster', 'Musterstrasse', '1', '8000', 'Seldwyla', 'CH'))->message('Payment of travel');
$invoice = 'lnbc2500u1pvjluezsp5zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zygspp5qqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqypqdq5xysxxatsyp3k7enxv4jsxqzpu9qrsgquk0rl77nj30yxdy8j9vdx85fkpmdla2087ne0xh8nhedh8w27kyke0lp53ut353s06fv3qfegext0eh0ymjpf39tuven09sam30g4vgpfna3rh';
$pix = Pix::key('123e4567-e12b-12d1-a456-426655440000', 'Fulano de Tal', 'BRASILIA')->amount(1);
$billPhp = "SwissQrBill::creditor('CH6431961000004421557', new Address('Max Muster & Söhne', 'Musterstrasse', '123', '8000', 'Seldwyla', 'CH'), '000008207791225857421286694')->amount(50)->debtor(new Address('Simon Muster', 'Musterstrasse', '1', '8000', 'Seldwyla', 'CH'))->message('Payment of travel')";

$branded = [
    'crypto-bitcoin' => ['A Bitcoin request with a bech32 address', $bitcoin, "Crypto::bitcoin('bc1qw508d6qejxtdg4y5r3zarvary0c5xw7kv8f3t4')->amount('0.001')->label('Defective Code')"],
    'crypto-ethereum' => ['An Ethereum request in integer wei', Crypto::ethereum('0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed')->amount('0.01'), "Crypto::ethereum('0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed')->amount('0.01')"],
    'crypto-monero' => ['A Monero request', Crypto::monero('4AdUndXHHZ6cfufTMvppY6JwXNouMBzSkbLYfpAV5Usx3skxNgYeYTRj5UzqtReoS44qo9mtmXCqY45DJ852K5Jv2684Rge')->amount('0.5')->label('Defective Code'), "Crypto::monero('4AdUndXHHZ6cfufTMvppY6JwXNouMBzSkbLYfpAV5Usx3skxNgYeYTRj5UzqtReoS44qo9mtmXCqY45DJ852K5Jv2684Rge')->amount('0.5')->label('Defective Code')"],
    'crypto-bitcoin-cash' => ['A Bitcoin Cash request', Crypto::bitcoinCash('qpm2qsznhks23z7629mms6s4cwef74vcwvy22gdx6a')->amount('0.01'), "Crypto::bitcoinCash('qpm2qsznhks23z7629mms6s4cwef74vcwvy22gdx6a')->amount('0.01')"],
    'crypto-dogecoin' => ['A Dogecoin request', Crypto::dogecoin('DH5yaieqoZN36fDVciNyRueRGvGLR3mr7L')->amount('10'), "Crypto::dogecoin('DH5yaieqoZN36fDVciNyRueRGvGLR3mr7L')->amount('10')"],
    'lightning' => ['A BOLT11 invoice, uppercase for alphanumeric mode', Lightning::invoice($invoice), "Lightning::invoice('{$invoice}')"],
    'lightning-fallback' => ['A BOLT11 invoice with a BIP-321 on-chain fallback', Lightning::invoice($invoice)->fallback('bc1qw508d6qejxtdg4y5r3zarvary0c5xw7kv8f3t4'), "Lightning::invoice('{$invoice}')->fallback('bc1qw508d6qejxtdg4y5r3zarvary0c5xw7kv8f3t4')"],
];

$paymentEntries = collect($branded)
    ->flatMap(fn (array $type, string $slug) => [
        $payment($slug, "{$type[0]}, with its bundled logo at ErrorCorrection::High", $type[1], $type[2], $logoFor($type[1], Config::current())),
        $payment("{$slug}-no-logo", "{$type[0]}, with typeLogos: false", $type[1], "{$type[2]}, with Config typeLogos: false", $logoFor($type[1], Config::current()->with(typeLogos: false))),
    ])
    ->concat([
        $payment('crypto-polygon', 'A Polygon request (chain 137) with no bundled logo', Crypto::polygon('0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed')->amount('1.5'), "Crypto::polygon('0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed')->amount('1.5')", null),
        $payment('ethereum-token', 'A 1.5 USDC (6 decimals) ERC-20 transfer', EthereumToken::transfer('0xA0b86991c6218b36c1d19D4a2e9Eb0cE3606eB48', '0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed', '1.5', 6), "EthereumToken::transfer('0xA0b86991c6218b36c1d19D4a2e9Eb0cE3606eB48', '0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed', '1.5', 6)", null),
        $payment('pix', 'A static Pix charge for R$ 1.00', $pix, "Pix::key('123e4567-e12b-12d1-a456-426655440000', 'Fulano de Tal', 'BRASILIA')->amount(1)", null),
        $payment('pix-override', 'The same Pix charge with a user-supplied logo at ErrorCorrection::High', $pix, "Pix::key('123e4567-e12b-12d1-a456-426655440000', 'Fulano de Tal', 'BRASILIA')->amount(1), with Config typeLogoOverrides: ['pix' => Logo::fromPath('logo.png')]", $logoFor($pix, Config::current()->with(typeLogoOverrides: ['pix' => Logo::fromBytes(Raster::picture('logo'))]))),
        $payment('promptpay', 'A PromptPay transfer of 4.22 THB to a mobile number', PromptPay::account('0812345678')->amount(4.22), "PromptPay::account('0812345678')->amount(4.22)", null),
        $payment('emvco', 'A generic EMVCo merchant code no preset claims', Emvco::tags(['00' => '01', '01' => '11', 26 => ['00' => 'A0000006150001', '01' => '000000', '02' => '12345678'], 52 => '0000', 53 => '458', 58 => 'MY', 59 => 'Merchant', 60 => 'Kuantan']), "Emvco::tags(['00' => '01', '01' => '11', 26 => ['00' => 'A0000006150001', '01' => '000000', '02' => '12345678'], 52 => '0000', 53 => '458', 58 => 'MY', 59 => 'Merchant', 60 => 'Kuantan'])", null),
        $payment('swiss-qr-bill', 'The SIX IG v2.3 example 1 QR-bill at ErrorCorrection::Medium with the mandated Swiss cross at 7/46, ignoreScanLimits: true until PR 11 exempts it', $bill, "{$billPhp}, with logo: SwissQrBill::overlay()", SwissQrBill::overlay()),
        $payment('crypto-bitcoin-without-vips', 'The Bitcoin request with its logo drawn from the bundled PNG, as without libvips', $bitcoin, "Crypto::bitcoin('bc1qw508d6qejxtdg4y5r3zarvary0c5xw7kv8f3t4')->amount('0.001')->label('Defective Code'), with vips unavailable", new OfflineLogo(Brand::Bitcoin->svg(), true, fallback: Brand::Bitcoin->png())),
        $payment('swiss-qr-bill-without-vips', 'The QR-bill with the Swiss cross drawn from the bundled PNG, as without libvips', $bill, "{$billPhp}, with vips unavailable", new OfflineLogo(Brand::SwissCross->svg(), true, 7 / 46, 0, Brand::SwissCross->png())),
    ])
    ->values()
    ->all();

$encodings = [
    'utf8' => ['UTF-8 Byte, no ECI', 'Grüße aus Köln ✓', new EncodeOptions, 'new EncodeOptions'],
    'kanji-ascii' => ['Kanji between ASCII runs, no ECI', 'Tokyo Tower 東京タワー 333m', new EncodeOptions, 'new EncodeOptions'],
    'kanji' => ['Pure Kanji, no ECI', '漢字テスト', new EncodeOptions, 'new EncodeOptions'],
    'kanji-ineligible' => ['Kanji beside a character Shift JIS lacks, so all UTF-8', '東京 café', new EncodeOptions, 'new EncodeOptions'],
    'eci26' => ['ECI 26 with a digit run', 'Grüße 12345678', new EncodeOptions(eci: 26), 'new EncodeOptions(eci: 26)'],
];

$letters = ['0001' => 'N', '0010' => 'A', '0100' => 'B', '1000' => 'K'];

$encodingEntries = collect($encodings)
    ->map(fn (array $encoding) => [...$encoding, 'matrix' => (new PhpEncoder)->encode($encoding[1], $encoding[2])])
    ->map(fn (array $encoding, string $slug) => [
        'slug' => "encoding-{$slug}",
        'description' => sprintf('%s, payload %s, segments %s', $encoding[0], json_encode($encoding[1], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), collect(Segment::for($encoding[1], $encoding[2], $encoding['matrix']->version))
            ->map(fn (Segment $segment) => $letters[substr($segment->encode($encoding['matrix']->version), 0, 4)] ?? "E{$encoding[2]->eci}")
            ->implode(', ')),
        'php' => "Encoders::make()->encode('{$encoding[1]}', {$encoding[3]})",
        'style' => new Style(600),
        'matrix' => $encoding['matrix'],
    ])
    ->values()
    ->all();

$scanCombinations = $combinations->filter(fn (array $combination) => in_array("{$combination['format']->name()}-{$combination['name']}", ['svg-svg', 'png-vips', 'png-imagick', 'png-gd', 'eps-eps'], true))->values();

/**
 * @param  array{slug: string, description: string, php: string, style: Style}  $entry
 * @param  array{string, Renderer}  $engine
 * @return array{slug: string, engine: string, seconds: float, error: ?string}
 */
function render(Matrix $matrix, array $entry, string $name, array $engine, string $directory): array
{
    $start = hrtime(true);

    return Rescue::from(Throwable::class, function () use ($matrix, $entry, $name, $engine, $directory, $start): array {
        $image = $engine[1]->render($matrix, $entry['style']);
        $seconds = (hrtime(true) - $start) / 1e9;
        file_put_contents("{$directory}/{$entry['slug']}-{$name}.{$engine[0]}", $image);

        return ['slug' => $entry['slug'], 'engine' => $name, 'seconds' => $seconds, 'error' => null];
    }, fn (Throwable $error) => ['slug' => $entry['slug'], 'engine' => $name, 'seconds' => (hrtime(true) - $start) / 1e9, 'error' => $error::class.': '.$error->getMessage()]);
}

/**
 * @param  array{slug: string, description: string, php: string, style: Style}  $entry
 * @param  array{format: Format, name: string, backend: Backend, supported: bool}  $combination
 * @return array{slug: string, format: string, engine: string, seconds: float, result: string, error: ?string}
 */
function encode(Matrix $matrix, array $entry, array $combination, string $directory, bool $ghostscript): array
{
    $format = $combination['format'];
    $record = ['slug' => $entry['slug'], 'format' => $format->name(), 'engine' => $combination['name']];

    if (! $combination['supported']) {
        return [...$record, 'seconds' => 0.0, 'result' => 'unsupported', 'error' => null];
    }

    $file = "{$entry['slug']}-{$format->name()}-{$combination['name']}.{$format->name()}";
    $start = hrtime(true);

    $error = Rescue::from(Throwable::class, function () use ($directory, $file, $combination, $format, $matrix, $entry, $ghostscript): ?string {
        file_put_contents("{$directory}/{$file}", (new ImageRenderer($combination['backend'], $format))->render($matrix, $entry['style']));
        $previewed = ! ($format instanceof Eps && $ghostscript) || preview("{$directory}/{$file}");

        return $previewed ? null : 'Ghostscript could not rasterize the EPS';
    }, fn (Throwable $exception) => $exception::class.': '.$exception->getMessage());

    return [...$record, 'seconds' => (hrtime(true) - $start) / 1e9, 'result' => $error === null ? $file : 'failed', 'error' => $error];
}

/**
 * @return array{skipped: ?string, damage: int}
 */
function damage(Matrix $matrix, Logo $logo): array
{
    return Rescue::from(InvalidLogo::class, fn () => ['skipped' => null, 'damage' => Knockout::for($matrix, $logo)->damage($matrix)->max() ?? 0], fn (Throwable $error) => ['skipped' => $error->getMessage(), 'damage' => 0]);
}

function preview(string $eps): bool
{
    exec(sprintf('gs -q -dSAFER -dBATCH -dNOPAUSE -dEPSCrop -sDEVICE=png16m -r72 -sOutputFile=%s %s', escapeshellarg("{$eps}.png"), escapeshellarg($eps)), result_code: $code);

    return $code === 0;
}

is_dir($directory) || mkdir($directory, 0755, true);

$renders = collect($entries)->flatMap(fn (array $entry) => collect($engines)->map(fn (array $engine, string $name) => render($matrix, $entry, $name, $engine, $directory))->values());

$encodes = collect($formatEntries)
    ->flatMap(fn (array $entry) => $combinations->map(fn (array $combination) => encode($matrix, $entry, $combination, $directory, $ghostscript)))
    ->concat(collect($scanEntries)->flatMap(fn (array $entry) => $scanCombinations->map(fn (array $combination) => encode($entry['matrix'], $entry, $combination, $directory, $ghostscript))))
    ->concat(collect($imageEntries)->flatMap(fn (array $entry) => $scanCombinations->map(fn (array $combination) => encode($entry['matrix'], $entry, $combination, $directory, $ghostscript))))
    ->concat(collect($logoEntries)->flatMap(fn (array $entry) => $scanCombinations->map(fn (array $combination) => encode($entry['matrix'], $entry, $combination, $directory, $ghostscript))))
    ->concat(collect($dataTypeEntries)->flatMap(fn (array $entry) => $scanCombinations->map(fn (array $combination) => encode($entry['matrix'], $entry, $combination, $directory, $ghostscript))))
    ->concat(collect($paymentEntries)->flatMap(fn (array $entry) => $scanCombinations->map(fn (array $combination) => encode($entry['matrix'], $entry, $combination, $directory, $ghostscript))))
    ->concat(collect($encodingEntries)->flatMap(fn (array $entry) => $scanCombinations->filter(fn (array $combination) => in_array($combination['format']->name(), ['svg', 'png'], true))->map(fn (array $combination) => encode($entry['matrix'], $entry, $combination, $directory, $ghostscript))));

file_put_contents("{$directory}/index.json", json_encode(
    [
        ...collect($entries)->map(fn (array $entry) => ['slug' => $entry['slug'], 'description' => $entry['description'], 'php' => $entry['php']])->all(),
        ...collect([...$formatEntries, ...$scanEntries, ...$imageEntries, ...$logoEntries, ...$dataTypeEntries, ...$paymentEntries, ...$encodingEntries])->map(fn (array $entry) => ['slug' => $entry['slug'], 'description' => $entry['description'], 'php' => $entry['php'], 'formats' => $encodes->where('slug', $entry['slug'])->groupBy('format')->map(fn (Collection $results) => $results->pluck('result', 'engine'))])->all(),
        ...$skippedLogos,
    ],
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
));

$failures = $renders->whereNotNull('error');
$broken = $encodes->where('result', 'failed');
$written = $encodes->whereNotIn('result', ['unsupported', 'failed']);

echo sprintf("%d styles, %d images written, %d failed\n", count($entries) + count($formatEntries) + count($scanEntries) + count($imageEntries) + count($logoEntries) + count($dataTypeEntries) + count($paymentEntries) + count($encodingEntries), $renders->count() - $failures->count() + $written->count(), $failures->count() + $broken->count());
echo $encodes->groupBy('format')->map(fn (Collection $results, string $format) => sprintf("%-8s %3d written, %3d unsupported, %d failed\n", $format, $results->whereNotIn('result', ['unsupported', 'failed'])->count(), $results->where('result', 'unsupported')->count(), $results->where('result', 'failed')->count()))->implode('');
echo collect($engines)->keys()->map(fn (string $engine) => sprintf("%-8s %7.2fs\n", $engine, $renders->where('engine', $engine)->sum(fn (array $render) => $render['seconds'])))->implode('');
echo sprintf("logo     %3d rendered, %3d over a scan limit, %d skipped\n", count($logoEntries), collect($logoEntries)->filter(fn (array $entry) => $entry['style']->ignoreScanLimits)->count(), count($skippedLogos));
echo $ghostscript ? '' : "gs not found, skipped the EPS previews\n";
echo $failures->map(fn (array $failure) => "FAILED {$failure['slug']} on {$failure['engine']}: {$failure['error']}\n")->implode('');
echo $broken->map(fn (array $failure) => "FAILED {$failure['slug']} {$failure['format']} on {$failure['engine']}: {$failure['error']}\n")->implode('');
echo collect($skippedLogos)->map(fn (array $skipped) => "SKIPPED {$skipped['slug']}: {$skipped['skipped']}\n")->implode('');

exit($failures->isEmpty() && $broken->isEmpty() ? 0 : 1);

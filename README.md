<p align="center">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="https://defectivecode.com/logos/logo-animated-dark.png">
      <img width="450" alt="Defective Code Logo" src="https://defectivecode.com/logos/logo-animated-light.png">
    </picture>
</p>

<p align="center">
    <a href="https://packagist.org/packages/defectivecode/qrcode">
        <img src="https://poser.pugx.org/defectivecode/qrcode/d/total.svg" alt="Total Downloads">
    </a>
    <a href="https://packagist.org/packages/defectivecode/qrcode">
        <img src="https://poser.pugx.org/defectivecode/qrcode/v/stable.svg" alt="Latest Stable Version">
    </a>
    <a href="https://packagist.org/packages/defectivecode/qrcode">
        <img src="https://poser.pugx.org/defectivecode/qrcode/license.svg" alt="License">
    </a>
</p>

# Introduction

A Laravel-first QR code package for PHP.

It encodes QR matrices with a pure-PHP engine, or with a native Rust engine over FFI when the library can load.

# Documentation

Keep package documentation in [`docs/`](docs/).

Illuminate is suggested rather than required at runtime. The core runs without Laravel; inside Laravel, package discovery registers the service provider, the `QrCode` facade and the `<x-qrcode>` component.

## Laravel

`QrCode` and `new Generator` take the simple-qrcode 4.x helpers with the same signatures and defaults: 100 px, margin 0, `ISO-8859-1` and error correction L. Every facade call starts from a fresh `Generator`, so settings never leak between codes. Add a quiet zone with `margin()`; four modules is the standard:

```php
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

QrCode::size(300)->margin(4)->generate('https://defectivecode.com');
QrCode::format('png')->size(600)->color(30, 64, 175)->generate('https://defectivecode.com', storage_path('qr.png'));
```

`generate()` returns an `HtmlString` when Laravel's class exists and a string otherwise, or writes the file and returns null when you pass a filename. `format()` takes every format in [Formats](#formats).

| Method                                                                                                                            | Notes                                                                                                |
| --------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------- |
| `size(int $pixels)`, `margin(int $margin)`                                                                                        | 100 and 0 by default                                                                                 |
| `color(int $red, int $green, int $blue, ?int $alpha = null)`, `backgroundColor(…)`                                                | alpha 0–100, as in 4.x                                                                               |
| `eyeColor(int $eyeNumber, int $innerRed, …, int $outterRed = 0, …)`                                                               | eye 0, 1 or 2; the first colour fills the frame and the second the ball, as 4.x rendered them        |
| `gradient($startRed, …, $endBlue, string $type)`                                                                                  | `vertical`, `horizontal`, `diagonal`, `inverse_diagonal` or `radial`; it replaces `color()`          |
| `style(string\|ModuleShape $style, float $size = 0.5)`                                                                            | a registered name or a shape object, see [Shapes by name](#shapes-by-name)                           |
| `eye(string\|EyeShape $style)`                                                                                                    | `square`, `circle`, a registered name or a shape object; without it, the eyes use the module shape   |
| `encoding(string $encoding)`                                                                                                      | text outside `ISO-8859-1` throws `InvalidData` until you call `encoding('UTF-8')`, which adds ECI 26 |
| `errorCorrection(string $errorCorrection)`                                                                                        | `L`, `M`, `Q` or `H`                                                                                 |
| `version(int $version)`                                                                                                           | 1–40; skips the automatic version growth below                                                       |
| `merge(string $filepath, float $percentage = .2, bool $absolute = false)`, `mergeString(string $content, float $percentage = .2)` | a centred logo on every format                                                                       |

The builder keeps the contrast check and every [scan limit](#scan-limits). To go past one, use the object API with `ignoreScanLimits: true`.

### Logos

`merge()` reads a path relative to `base_path()`, or an absolute path with `$absolute`. The logo is `$percentage` of the output's width, margin included, and keeps its aspect ratio. With no error correction chosen, a logo encodes at High and the builder grows the version until the logo fits the [logo limits](#logo). An explicit `errorCorrection()` is kept, so a logo below `H` throws `ScanLimitExceeded` unless the encoder could raise the level to High at the same version.

`merge()` also fetches `http` and `https` URLs through `ext-curl`. Pass `absolute: true` for a URL, or Laravel prefixes it with `base_path()`. Every address the host resolves to must be public, the connection goes to the address that was checked, redirects aren't followed, and the whole fetch must return a 2xx of at most 16 MiB within 5 seconds. The image then passes the same checks as a local file.

### Data types

Call a data type by name, in any case. The arguments go to its constructor:

```php
use DefectiveCode\QrCode\DataTypes\Currency;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

QrCode::wiFi(['ssid' => 'Cafe', 'encryption' => 'WPA', 'password' => 'secret']);
QrCode::email(address: 'ada@example.com', subject: 'Hello');
QrCode::crypto(Currency::Ethereum, '0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed');
```

Types with a bundled brand mark, such as `BTC`, `crypto` and `lightning`, draw it at error correction High unless you merged your own logo or chose a lower level. `'typeLogos' => false` in the config file, or `Config::use(Config::current()->with(typeLogos: false))`, turns brand marks off. `EPC` is always encoded in UTF-8 at M unless you choose a level, and `swissQrBill` always draws its mandated Swiss cross at unboosted M, so it can't be combined with `merge()`.

### Shapes by name

`style()`, `eye()` and the component's `style` and `eye` attributes take a registered name or a shape object. The built-in module names are 4.x's `square`, `dot` and `round`, plus every shape in [Module shapes](#module-shapes) in kebab case (`rounded`, `leaf`, `classy-rounded`, `varied-dots`, …); the eye names are `square` and `circle`. Register your own, or override a built-in:

```php
use DefectiveCode\QrCode\Encoder\Render\Eyes;
use DefectiveCode\QrCode\Encoder\Render\Modules;

Modules::register('rounded-inner', RoundedInner::class);
Eyes::register('blob', new BlobEye);
```

`register()` lowercases the name. `config/qrcode.php` lists them under `modules` and `eyes`, extending `Modules::BUILT_IN` and `Eyes::BUILT_IN`, with lowercase names and class names, since `config:cache` can't store objects.

### Blade

`<x-qrcode>` and `<x-qr-code>` take every builder option as an attribute. SVG renders inline; other formats render as an `<img>` with a data URI. Other attributes, such as `class` and `alt`, pass through to the `<svg>` or `<img>`:

```blade
@use('DefectiveCode\QrCode\Encoder\Render\LeafModule')

<x-qrcode data="https://defectivecode.com" size="200" margin="4" class="w-32" />
<x-qrcode data="https://defectivecode.com" format="png" size="300" alt="Scan me" />
<x-qrcode data="https://defectivecode.com" color="#1e40af" :eye-color="[[0, 255, 0, 0]]" style="dot" :style-size="0.3" />
<x-qrcode data="https://defectivecode.com" :style="new LeafModule" merge="/public/logo.png" error-correction="H" />
```

`color` and `background-color` take `#rgb`, `#rrggbb`, `#rrggbbaa` or `[red, green, blue, alpha]`; `eye-color` takes a list of `eyeColor()` argument lists, and `gradient` the seven `gradient()` arguments. `style` is the module shape, not CSS: put inline styles on a wrapper element or use `class`. Browsers don't display EPS, so `format="eps"` only suits downloads.

### Configuration

Publish the config file to change the package settings:

```sh
php artisan vendor:publish --tag=qrcode-config
```

Its keys are `Config`'s parameter names: `encoder`, `decoder`, `optimizeFor`, `typeLogos`, `typeLogoOverrides`, `dataTypes`, `modules`, `eyes`, `metadata`, `library`, `download`, `downloadUrl` and `downloadTimeout`. `encoder`, `decoder`, `optimizeFor`, `metadata`, `library` and `download` come from `QRCODE_ENCODER`, `QRCODE_DECODER`, `QRCODE_OPTIMIZE_FOR`, `QRCODE_METADATA`, `QRCODE_NATIVE_LIBRARY` and `QRCODE_DOWNLOAD` through `Config::fromEnvironment()`. The provider loads the file into `Config::current()` when it registers, so `DataTypes::register()`, `Modules::register()` and `Eyes::register()` calls in your own providers are kept, and every value survives `config:cache`.

## Native library

The native Rust encoder is optional. Without it, or wherever FFI can't load it, the PHP encoder runs and returns the same matrices. Each release ships a library for seven platforms, and every download is checked against the SHA-256 pinned in the package's `SHA256SUMS` for its `VERSION` before it is written to the package's `bin/` directory.

The first encode on a supported platform downloads the library once, with a 2-second timeout on each read. If that fails, or `vendor/` is read-only, it falls back to PHP and doesn't try again until the package version changes. `QRCODE_DOWNLOAD=0`, `'download' => false` in `config/qrcode.php` or `Config::use(Config::current()->with(download: false))` turns that off, and it stays off while Composer installs, updates or dumps the autoloader. `downloadUrl` and `downloadTimeout` change the CDN and the timeout of that download. `qrcode:download` uses `downloadUrl` with a 30-second timeout, and the plugin and scripts always use the default CDN with a 30-second timeout. A library that reports another version, or lacks a function, is downloaded again. A `dev-*` install carries the pins of the last release, so set `QRCODE_NATIVE_LIBRARY` to a library built from the same commit.

To download at install time instead, require the optional Composer plugin:

```sh
composer config allow-plugins.defectivecode/qrcode-installer true
composer require defectivecode/qrcode-installer
```

Or add the platforms you deploy to as `post-autoload-dump` scripts. They run after every `install`, `update` and `dump-autoload`:

```json
{
    "scripts": {
        "post-autoload-dump": ["DefectiveCode\\QrCode\\Shared\\Native\\Binary::linux-x64-musl"]
    }
}
```

| Operating system | Architecture | Script                                                        |
| ---------------- | ------------ | ------------------------------------------------------------- |
| All              | All          | `DefectiveCode\QrCode\Shared\Native\Binary::all`              |
| Current host     | Current host | `DefectiveCode\QrCode\Shared\Native\Binary::current`          |
| macOS            | arm64        | `DefectiveCode\QrCode\Shared\Native\Binary::darwin-arm64`     |
| macOS            | x64          | `DefectiveCode\QrCode\Shared\Native\Binary::darwin-x64`       |
| Linux (glibc)    | arm64        | `DefectiveCode\QrCode\Shared\Native\Binary::linux-arm64`      |
| Linux (glibc)    | x64          | `DefectiveCode\QrCode\Shared\Native\Binary::linux-x64`        |
| Linux (musl)     | arm64        | `DefectiveCode\QrCode\Shared\Native\Binary::linux-arm64-musl` |
| Linux (musl)     | x64          | `DefectiveCode\QrCode\Shared\Native\Binary::linux-x64-musl`   |
| Windows          | x64          | `DefectiveCode\QrCode\Shared\Native\Binary::windows-x64`      |

In Laravel, `php artisan qrcode:download` takes the same names, `current` by default, for images whose `vendor/` is read-only at runtime. A failed download throws `BinaryUnavailable`.

FFI must be allowed to load the library. `ffi.enable` is `INI_SYSTEM`, and its default, `preload`, only allows the CLI. For PHP-FPM, either set `ffi.enable=1`, or preload the library, which also skips parsing its header on every request:

```ini
ffi.enable=preload
opcache.preload=/var/www/app/vendor/defectivecode/qrcode/preload.php
; only when PHP-FPM's master process runs as root:
opcache.preload_user=www-data
```

Restart PHP-FPM after every update of the package, so the preloaded library matches the new version. Download the library with the plugin, a script or `qrcode:download` before PHP-FPM starts: if it is missing, preloading skips it and every request uses the PHP encoder until the next restart. A preloaded library is used as is: `QRCODE_NATIVE_LIBRARY` is read when PHP-FPM starts, and the `library` and `download` options, the first-use download and the version check don't apply to it.

On other platforms, clone the repository, run `cargo build --release` in `native/` with Rust 1.99.0, CMake 3.16 or newer and a C++20 compiler, and set `QRCODE_NATIVE_LIBRARY`, or `'library'`, to the built `target/release/libqrcode.so`, `.dylib` or `qrcode.dll`.

## Encoding

`Mode::Auto`, the default, splits valid UTF-8 into the mix of Numeric, Alphanumeric, Byte and Kanji segments that takes the fewest bits, then picks the smallest version that holds them. The search runs again for versions 10–26 and 27–40 when the input doesn't fit below them, because the character-count fields widen there. The PHP and native engines split every input the same way and return identical matrices.

| Input                                     | Segments                                                          |
| ----------------------------------------- | ----------------------------------------------------------------- |
| Valid UTF-8, no ECI                       | the cheapest Numeric, Alphanumeric and Byte mix, Kanji if allowed |
| Valid UTF-8 with `eci: 26`                | the cheapest Numeric, Alphanumeric and Byte mix, never Kanji      |
| Any other ECI, or bytes that aren't UTF-8 | one Numeric, Alphanumeric or Byte segment for the whole input     |
| A forced `mode`                           | one segment in that mode                                          |
| `optimizeFor: Optimize::Speed`            | one Numeric, Alphanumeric or Byte segment for the whole input     |

`kanji` is on by default. Kanji segments are used only when every non-ASCII character is a Shift JIS Kanji-mode character and the result is strictly smaller, with ASCII runs around them in Numeric, Alphanumeric or Byte. If any other non-ASCII character is present, the whole input stays UTF-8, so Kanji never sits beside non-ASCII Byte segments. `kanji` is ignored under an ECI or a forced mode, and `kanji: false` keeps every input UTF-8.

```php
use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\Encoder\EncodeOptions;

$mixed = Encoders::make()->encode('Tokyo Tower 東京タワー 333m', new EncodeOptions);
$utf8 = Encoders::make()->encode('漢字テスト', new EncodeOptions(kanji: false));
$fast = Encoders::make()->encode('Order 1234567890', new EncodeOptions(optimizeFor: Optimize::Speed));

Config::use(Config::current()->with(optimizeFor: Optimize::Speed));
```

`Optimize::Size` runs the search. `Optimize::Speed` skips it and encodes the whole input in one segment, as Numeric if every byte is a digit, Alphanumeric if every byte is in that set, and Byte otherwise. It's the fastest, and sometimes one version larger. `EncodeOptions` takes `optimizeFor` from `Config::current()` unless you pass it, and `Config::fromEnvironment()` reads `QRCODE_OPTIMIZE_FOR=size|speed`, in any case. Unset or empty means `size`, and any other value, `0` included, throws `ValueError`.

The package never adds an ECI itself, so Byte segments carry the input's bytes unlabelled. Pass `eci: 26` to label them as UTF-8.

`composer gallery`'s Encoding section renders UTF-8 Byte, Kanji between ASCII runs, pure Kanji, Kanji beside `é` (all UTF-8) and ECI 26 with a digit run as SVG and PNG at 600 px, each described with its segment list.

## Formats

`Renderers::for()` writes SVG, PNG, JPEG, GIF, WebP, AVIF, TIFF, BMP and EPS. A format name uses the defaults, and a format object carries its own settings:

```php
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Encoder\Render\Renderers;
use DefectiveCode\QrCode\Encoder\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Encoder\Render\Formats\WebP;
use DefectiveCode\QrCode\Encoder\Render\Backend\GdBackend;

$matrix = Encoders::make()->encode('https://defectivecode.com', new EncodeOptions);
$style = new Style(size: 600);

$jpeg = Renderers::for('jpeg')->render($matrix, $style);
$print = Renderers::for(new Jpeg(quality: 85, dpi: 300))->render($matrix, $style);
$lossless = Renderers::for(new WebP)->render($matrix, $style);
$lossy = Renderers::for(new WebP(80))->render($matrix, $style);

Renderers::engine('avif', new GdBackend);
```

`jpg` and `tif` are aliases. An unknown name throws `UnknownFormat`, and a setting outside its range throws `InvalidFormat`.

| Format | Settings (default)                                                                      | Transparency |
| ------ | --------------------------------------------------------------------------------------- | ------------ |
| `Png`  | `compression` 0–9 (6), `dpi` 1–32766 (72)                                               | kept         |
| `Jpeg` | `quality` 1–100 (90), `progressive` (false), `dpi` 1–32766 (72)                         | flattened    |
| `WebP` | `quality` 1–100, or `null` for lossless (null)                                          | kept         |
| `Avif` | `quality` 1–100 (80), `effort` 0–9 (4)                                                  | kept         |
| `Gif`  | `dither` (false)                                                                        | flattened    |
| `Tiff` | `compression` `TiffCompression::Deflate`, `Lzw` or `None` (Deflate), `dpi` 1–32766 (72) | kept         |
| `Bmp`  | none                                                                                    | flattened    |
| `Svg`  | none                                                                                    | kept         |
| `Eps`  | none                                                                                    | flattened    |

JPEG, GIF, BMP and EPS have no transparency, so they flatten onto an opaque copy of the background colour. A transparent background turns solid, and translucent ink is blended over it, so a code never turns black or disappears.

`size` is always pixels, and `dpi` only labels the file for print. A 600 px code at 300 dpi prints 2 in wide, so pick the size as inches × dpi. WebP can't be larger than 16,383 px. EPS is vector, with a BoundingBox of `size` points.

Each format renders on the first installed engine that can really write it: libvips, then Imagick, then GD. SVG and EPS are written by the package itself. `Renderers::engines()` lists the installed engines in that order. `Renderers::engine()` pins an engine for one format, and an engine that can't write it throws `UnsupportedFormat`.

| Format | libvips                             | Imagick                                                                                                                                                                  | GD                   | Built in     |
| ------ | ----------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | -------------------- | ------------ |
| `svg`  | —                                   | —                                                                                                                                                                        | —                    | `SvgBackend` |
| `png`  | ✓                                   | ✓                                                                                                                                                                        | ✓                    | —            |
| `jpeg` | ✓                                   | ✓                                                                                                                                                                        | ✓ with `--with-jpeg` | —            |
| `gif`  | ✓ (cgif)                            | ✓                                                                                                                                                                        | ✓                    | —            |
| `webp` | ✓                                   | ✓, but ImageMagick 6.9.12 ignores `quality` (lossless works)                                                                                                             | ✓ with `--with-webp` | —            |
| `avif` | ✓ with a libheif AV1 encoder plugin | ✓ with a libheif AV1 encoder plugin; ImageMagick 6.9.11 can't keep AVIF alpha, so AVIF falls back to libvips or GD there, and other ImageMagick 6 builds ignore `effort` | ✓ with `--with-avif` | —            |
| `tiff` | ✓                                   | ✓                                                                                                                                                                        | —                    | —            |
| `bmp`  | —                                   | ✓                                                                                                                                                                        | ✓                    | —            |
| `eps`  | —                                   | —                                                                                                                                                                        | —                    | `EpsBackend` |

Run `composer capabilities` to print this table for the current system.

## Module shapes

`Style`'s `module` draws the data modules. Every shape renders on SVG, libvips, Imagick, GD and EPS:

```php
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\Render\Direction;
use DefectiveCode\QrCode\Encoder\Render\BarsModule;
use DefectiveCode\QrCode\Encoder\Render\StarModule;

$bars = new Style(size: 600, module: new BarsModule(Direction::Vertical));
$stars = new Style(size: 600, module: new StarModule(inner: 0.8));
```

A parameter outside its range throws `InvalidShape`. The new shapes reject sizes below their floor, the smallest size that scanned. Scan counts are Apple Vision decodes of 18 renders at the floor and v25: 400, 480 and 600 px on GD, Imagick and libvips, with two payloads.

| Class                 | Parameters (default)                                        | Floor                                      | Scan notes                                                                             |
| --------------------- | ----------------------------------------------------------- | ------------------------------------------ | -------------------------------------------------------------------------------------- |
| `SquareModule`        | none                                                        | —                                          | passes Vision at v40 in black; capped at v19, see [Scan limits](#scan-limits)          |
| `DotModule`           | `size` above 0 to 1 (0.84)                                  | —                                          | fails Vision at v40                                                                    |
| `RoundedModule`       | `radius` above 0 to 0.5 (0.5)                               | —                                          | passes Vision at v40 in black; capped at v20, see [Scan limits](#scan-limits)          |
| `DiamondModule`       | `size` above 0 to 1 (0.9)                                   | —                                          | fails Vision at v40, and on Imagick at v25 and 600 px                                  |
| `ClassyModule`        | `radius` above 0 to 0.5 (0.5)                               | —                                          | passes Vision at v40 in black; capped at v20, see [Scan limits](#scan-limits)          |
| `GappedSquareModule`  | `size` 0.7–1 (0.8)                                          | `size` 0.7                                 | 18/18; fails Vision at v40                                                             |
| `BarsModule`          | `direction` (`Direction::Horizontal`), `width` 0.84–1 (0.9) | `width` 0.84                               | 18/18; marginal at v40                                                                 |
| `ClassyRoundedModule` | `radius` above 0 to 0.5 (0.5), `soft` 0–0.5 (0.15)          | —                                          | decodes at v10 and v25 on every engine; capped at v20, see [Scan limits](#scan-limits) |
| `LeafModule`          | `radius` 0.5–1 (1.0)                                        | `radius` 0.5                               | decodes at v10 and v25 on every engine; capped at v20, see [Scan limits](#scan-limits) |
| `ConnectedDotsModule` | `size` 0.7–1 (0.8), `bridge` 0.2 to `size` (0.3)            | `size` 0.7, `bridge` 0.2                   | 18/18; fails Vision at v40                                                             |
| `SquircleModule`      | `size` 0.8–1 (0.9)                                          | `size` 0.8                                 | 18/18; marginal at v40                                                                 |
| `VariedDotsModule`    | `seed` (0), `min` 0.6–1 (0.6), `max` `min`–1 (1.0)          | `min` 0.6, average of `min` and `max` 0.75 | 72/72 on random payloads and seeds, gradients included; fails Vision at v40            |
| `StarModule`          | `inner` 0.7 to below 1 (0.7)                                | `inner` 0.7                                | 18/18; fails Vision at v40                                                             |
| `HeartModule`         | `size` 0.9–1 (0.95)                                         | `size` 0.9                                 | 18/18; fails Vision at v40                                                             |
| `PlusModule`          | `size` 0.9–1 (1.0), `arm` 1/3 to below 1 (1/3)              | `size` 0.9, `arm` 1/3                      | 18/18; fails Vision at v40                                                             |
| `HexagonModule`       | `size` 0.9–1 (0.95)                                         | `size` 0.9                                 | 18/18; fails Vision at v40                                                             |
| `TriangleModule`      | `size` 0.9–1 (1.0)                                          | `size` 0.9                                 | 17/18; fails Vision at v40                                                             |

Check a styled code with the scanners your users have:

- Every shape built from separate modules fails Apple Vision at v40, while ZXing reads them. Only `SquareModule`, `RoundedModule`, `ClassyModule`, `ClassyRoundedModule` and `LeafModule` pass. `BarsModule` is marginal, passing 6 of 8 renders with one payload missing at 1,400 px, and so is `SquircleModule`. Colours, gradients and images fail sooner than black, so the [scan limits](#scan-limits) cap every built-in shape between v15 and v20.
- `DiamondModule` is already marginal at v25: Imagick's 600 px render fails to decode.
- `TriangleModule` passes 17 of 18 renders at v25.
- Every shape except `SquareModule` is marginal at v25 below 400 px, so render dense codes at 400 px or more.
- Connected shapes (`ConnectedDotsModule`, `BarsModule`, `RoundedModule`, `ClassyModule`, `ClassyRoundedModule` and `LeafModule`) look best with `Space::Symbol` gradients, the default. `Space::Shape` paints each piece on its own, so every dot and bridge, or every bar, gets its own gradient.

`composer gallery` renders every shape with every eye, and its Scan section renders every shape at v10 and v25 on each engine at 600 px.

### Scan limits

Every built-in shape stops scanning on Apple Vision, the iPhone camera's decoder, above a certain version. Rendering a code above its shape's limit throws `ScanLimitExceeded`, an `UnsupportedShape`:

| Shape                 | Max version |
| --------------------- | ----------- |
| `SquareModule`        | 19          |
| `RoundedModule`       | 20          |
| `ClassyModule`        | 20          |
| `ClassyRoundedModule` | 20          |
| `LeafModule`          | 20          |
| `VariedDotsModule`    | 17          |
| `DotModule`           | 16          |
| `GappedSquareModule`  | 16          |
| `BarsModule`          | 16          |
| `ConnectedDotsModule` | 16          |
| `SquircleModule`      | 16          |
| `StarModule`          | 16          |
| `HeartModule`         | 16          |
| `HexagonModule`       | 16          |
| `TriangleModule`      | 16          |
| `DiamondModule`       | 15          |
| `PlusModule`          | 15          |

`BarsModule` uses the horizontal figure in both directions. Custom `ModuleShape`s have no limit. The `Halftone` image style has its own limit, version 16 (`Composer::HALFTONE_CAP`).

Saturated solid colours, anything that isn't grey or blue, such as red, green, orange, magenta or purple, can fail iPhone scans at version 12 with ECL L or M, whatever their contrast, while v11 and v13 scan. Use ECL Q or H, or a different version. `Fill`'s minimum stays 3:1.

The limits come from Apple Vision decodes of SVG, libvips, Imagick and GD renders at 600 px, each read clean and blurred. Every shape was rendered at its default parameters in black, in a 4.5:1 blue, in linear and radial gradients and in every image style, at ECL L, M, Q and H. A shape's limit is the highest version at which every render decodes, bar two misses that didn't reproduce with other payloads, taking the lowest across ECLs. EPS was left out, because its 72 dpi preview isn't what gets scanned from print. ZXing reads well beyond these limits.

To render above a limit anyway, add `ignoreScanLimits: true` to the Style:

```php
$dots = new Style(size: 600, module: new DotModule, ignoreScanLimits: true);
```

## Image paint

`ImagePaint` colours the code itself with a logo or picture, across the whole symbol. Use it as the `Fill` foreground:

```php
use DefectiveCode\QrCode\Encoder\Render\Fit;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\Render\DotModule;
use DefectiveCode\QrCode\Encoder\Render\ImagePaint;
use DefectiveCode\QrCode\Encoder\Render\ImageStyle;

$texture = new Style(size: 600, module: new DotModule, fill: new Fill(ImagePaint::fromPath('logo.png', tint: true)));
$mosaic = new Style(size: 600, fill: new Fill(ImagePaint::fromBytes($bytes, ImageStyle::Mosaic, Fit::Contain, contrast: 7)));
$halftone = new Style(size: 600, fill: new Fill(ImagePaint::fromPath('photo.jpg', ImageStyle::Halftone)));
$corner = new Style(size: 600, fill: new Fill(ImagePaint::fromPath('logo.png', tint: true, scale: 0.4, x: 0.7, y: 0.3)));
```

`fromPath()` and `fromBytes()` take the same settings:

- `style`: `ImageStyle::Texture` (default), `ImageStyle::Mosaic` or `ImageStyle::Halftone`.
- `fit`: how the image fills the square symbol. `Fit::Cover` (default) crops it to its centre square, `Fit::Contain` keeps all of it and leaves the bands empty, and `Fit::Stretch` distorts it to a square.
- `contrast`: the minimum WCAG contrast of every dark pixel, 3–21 (4.5).
- `tint`: also colours the light modules (false).
- `scale`: the image's width as a fraction of the symbol's, above 0 to 1 (1).
- `x` and `y`: the image's centre as a fraction of the symbol, 0–1 (0.5). An image placed near an edge is clipped there.

Outside the range, `contrast`, `scale`, `x` and `y` throw `InvalidImage`. The paint decodes, fits and places the image when it is created, so bad bytes throw from `fromPath()`, `fromBytes()` or `new ImagePaint`, not later at render time.

The eyes use the same image as the dark modules. An `EyeFill` overrides them, as with any other paint.

| Style                   | Look                                                                                                   | Scan guard                                                                                                                                                     | Shapes                                       |
| ----------------------- | ------------------------------------------------------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------- |
| `Texture`               | the image inside the dark modules, light modules in the background colour                              | every pixel darkened to `contrast` against the background, with a BT.601 luma gap of at least 90                                                               | all                                          |
| `Texture`, `tint: true` | the image across the whole symbol                                                                      | light pixels lifted to luminance 0.75 or more, and dark pixels clamped against that floor                                                                      | all                                          |
| `Mosaic`, ± `tint`      | pixel art, one flat colour per module                                                                  | each module's average colour, clamped the same way                                                                                                             | all                                          |
| `Halftone`              | screen print: the image around every module, with a pure black or background centre half a module wide | the tinted clamps on the image; up to version 16 (`Composer::HALFTONE_CAP`), and a higher version throws `ScanLimitExceeded` (see [Scan limits](#scan-limits)) | `SquareModule` only, else `UnsupportedShape` |

`Halftone` is always tinted. The paint never rejects an image for its colours: it clamps them. Its `colors()` is black, so `Fill` rejects a background that black can't reach 3:1 against. A render throws `InsufficientContrast` when black can't reach `contrast` against the background, or against the 0.75 floor when tinted.

Check image codes with the scanners your users have:

- From v20 up, saturated images that change hue, such as rainbows or bright brand colours side by side, can fail Apple Vision even though every pixel passes the guard. ZXing still reads them, and so does Vision once the render is greyscale. Keep these codes below v20, raise `contrast` (7 matched black on white at v25), or test them on an iPhone.
- With `ignoreScanLimits: true`, `DotModule` image codes failed Vision at v25 in every style on SVG, libvips, Imagick and GD, though the same code in black decodes. In the probe that set its v16 [scan limit](#scan-limits), `DotModule` image codes decoded in every style up to v16.
- `contrast: 3` is only safe up to v10. At v25 it lost 20 points of clean Vision decodes, and 40 points of blurred ZXing decodes, against black on white.

Input is untrusted by default:

- Any raster image an installed engine reads is accepted, tried in the order libvips, Imagick, GD: PNG, JPEG, GIF, WebP, BMP, TIFF, AVIF, HEIF and HEIC, JPEG XL, JPEG 2000, ICO, PSD, PNM, QOI, DDS, Radiance HDR, PCX and SGI, wherever the engine was built with that format. A TGA has no signature, so it loads only through `fromPath()` with a `.tga` extension.
- Vector and script formats throw `InvalidImage`: SVG, PDF, PostScript, EPS, AI, MVG, MSL and ImageMagick's `text:` and `url:` pseudo-formats. Imagick and GD only ever see bytes whose signature matches a raster format, decoded with that format's own coder, and libvips refuses its SVG, PDF and ImageMagick loaders.
- The header must claim 1 to 2,048 px on each side. This is checked before decoding, so an oversized image is never decoded. At 2,048 px the costliest image to decode, a 16-bit RGBA PNG, needs about 33 MB of PHP memory.
- `fromPath()` reads only local files of up to 16 MiB. A URL or stream wrapper, such as `ftp://` or `phar://`, throws `InvalidImage` without being opened, and no message echoes the path or the file's bytes. Keeping an untrusted path inside an allowed directory is still the caller's job.
- An animated GIF or WebP uses its first frame. GD can't read an animated WebP, so without libvips or Imagick it throws `InvalidImage` ("The image cannot be read.").
- The engine hands GD a PNG, and GD fits it, so `ImagePaint` needs `ext-gd` even when libvips or Imagick decodes the image or renders the code.
- The image is fitted and placed on a 256 × 256 texture and stored as PNG bytes, so the paint is serializable.

Each engine fills the modules with the clamped texture. SVG embeds it as a base64 PNG in a `<pattern>`, using the SVG 2 `href`, so the file is no longer pure vector: a tinted v25 photo at 600 px is about 370 KB. libvips renders that SVG. EPS embeds the texture with `colorimage`.

Transparent areas of the image, `Fit::Contain`'s empty bands and the area outside a scaled image render as a plain QR: black dark modules and light modules in the background colour. `Fit::Cover` crops a wide or tall image, so a logo can lose its edges, while `Fit::Contain` keeps the whole image but shows those plain-QR bands. Square marks work best with either fit, so crop or pad a logo to a square first.

`composer gallery`'s Image section renders a four-colour logo, a saturated hue gradient and a noisy photo in every style, on `SquareModule`, `DotModule`, `LeafModule` and `ClassyModule`, at v7, v10 and v25 on each engine at 600 px. `Halftone` renders on `SquareModule` only. Entries above a scan limit, such as `Halftone` and `DotModule` at v25, render with `ignoreScanLimits: true` and say so in their description, as do the Scan section's. The section also places the tinted logo at `scale: 0.5`, and at `scale: 0.4, x: 0.7, y: 0.3`, on `SquareModule` and `DotModule` at v7.

## Logo

`Logo` centres a logo on the code. The modules under it are cleared, not drawn over, so the logo sits on the background colour and every module shape stops cleanly at its edge. Pass it as `Style`'s `logo`. Logos need `ErrorCorrection::High`:

```php
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Encoder\Render\Renderers;

$matrix = Encoders::make()->encode('https://defectivecode.com', new EncodeOptions(ErrorCorrection::High));

$raster = new Style(size: 600, logo: Logo::fromPath('logo.png'));
$tight = new Style(size: 600, logo: Logo::fromBytes($bytes, scale: 0.25, padding: 0));
$vector = new Style(size: 600, logo: Logo::fromSvg($svg));

$png = Renderers::for('png')->render($matrix, $raster);
```

`fromPath()`, `fromBytes()` and `fromSvg()` take the same settings:

- `scale`: the logo's longest side as a fraction of the symbol's width, quiet zone excluded, above 0 to 1 (0.2). A wide or tall logo keeps its aspect ratio.
- `padding`: the ring of extra cleared modules around the logo, 0–4 (1).

Outside the range, `scale` and `padding` throw `InvalidLogo`.

The knock-out is the smallest module-aligned rectangle around the logo, centred on the symbol's middle module and grown by `padding` modules on every side. Every module inside it is left out, alignment patterns included, on every module shape, tint and `Halftone` layer. Transparent areas of the logo show the background colour.

Prefer solid shapes. Fine stripes or hatching inside a logo can be mistaken for modules.

Each cleared module is an error the scanner has to correct, and only High leaves enough room. Below High, a logo render throws `ScanLimitExceeded`, an `UnsupportedShape`. At High, it throws `ScanLimitExceeded` in two cases:

- The knock-out damages too many codewords. Damage is counted per Reed–Solomon block, and no block may lose more than `Composer::LOGO_MARGIN` times the codewords it can correct. The message names the worst block and asks for a smaller `scale` or `padding`.
- The version is above the module shape's logo scan limit, `Composer::LOGO_SCAN_LIMITS`.

To render anyway, add `ignoreScanLimits: true` to the Style. It overrides every logo check except `InvalidLogo`, and it also lifts the module shape's [scan limit](#scan-limits):

```php
$anyway = new Style(size: 600, logo: Logo::fromPath('logo.png', scale: 0.3), ignoreScanLimits: true);
```

The logo scan limits were measured at ECL H over 76,980 decoded renders, on every engine, with square, wide and SVG logos at `scale` 0.1–0.5. Filled shapes and bars keep their plain scan limit. Shapes that leave each module as separate ink lose a few versions with a logo, however little the logo damages:

| Shape                 | Scan limit | With a logo |
| --------------------- | ---------- | ----------- |
| `SquareModule`        | 19         | 19          |
| `RoundedModule`       | 20         | 20          |
| `ClassyModule`        | 20         | 20          |
| `ClassyRoundedModule` | 20         | 20          |
| `LeafModule`          | 20         | 20          |
| `BarsModule`          | 16         | 16          |
| `SquircleModule`      | 16         | 14          |
| `GappedSquareModule`  | 16         | 12          |
| `HexagonModule`       | 16         | 12          |
| `DotModule`           | 16         | 11          |
| `ConnectedDotsModule` | 16         | 11          |
| `VariedDotsModule`    | 17         | 11          |
| `StarModule`          | 16         | 10          |
| `HeartModule`         | 16         | 10          |
| `TriangleModule`      | 16         | 10          |
| `PlusModule`          | 15         | 9           |
| `DiamondModule`       | 15         | 8           |

On `SquareModule` at High with `padding: 1`, the largest `scale` the damage check allows:

| Version         | 2    | 3    | 4    | 5    | 7    | 10   |
| --------------- | ---- | ---- | ---- | ---- | ---- | ---- |
| Largest `scale` | 0.20 | 0.20 | 0.30 | 0.35 | 0.35 | 0.40 |

A knock-out that reaches a finder pattern, its separator, a timing pattern, the format or version information or the dark module throws `InvalidLogo`, and `ignoreScanLimits` can't bypass it, because error correction can't restore those modules. Version 1 is too small for the default logo: it fits only `scale` up to 1/7 with `padding: 0`. A payload short enough for version 1 needs `new EncodeOptions(ErrorCorrection::High, version: 2)` or a smaller logo.

The logo checks its own input when it is created. The knock-out checks depend on the matrix, so they run when the code renders.

Raster logos from `fromPath()` and `fromBytes()` follow the [Image paint](#image-paint) input rules: the same formats, size limits, local-file rule and GD requirement. The logo is scaled down to 1,024 px on its longest side (`Logo::SIZE`), keeping its alpha, and stored as PNG bytes, so it is serializable. Unserializing checks it again.

SVG logos are trusted input:

- `fromSvg()` takes SVG markup. It rejects any DOCTYPE, so no ENTITY declaration gets through in any encoding, and reads the size without loading anything external, but it doesn't sanitise the SVG, so never pass user-uploaded SVG.
- The root must be `svg`, with a `viewBox` or a `width` and `height`. The logo is stored as UTF-8 with a `viewBox`, added from the size when missing, and without `width` and `height`, so it always scales to its box at its own aspect ratio. This needs `ext-simplexml` and `ext-dom`.
- Like a raster logo, the constructor and unserializing normalise the input again, so a `Logo` always holds a PNG or a normalised SVG.
- SVG output embeds the logo as an `<image>` with a base64 data URI, `image/svg+xml` for SVG logos and `image/png` for raster ones. An SVG drawn as an image runs no scripts and loads nothing external, and its ids can't clash with the code's. libvips renders that SVG.
- GD, Imagick and EPS rasterise an SVG logo through libvips (`jcupitt/vips`), at 1,024 px on its longest side. Without libvips they throw `UnsupportedPaint`, so use a raster logo there.

Every engine stretches the logo into its box. GD, Imagick and libvips blend its alpha over the background. EPS has no transparency, so it flattens the logo onto the background and embeds it with `colorimage`, sampled at twice the box's size in points, up to 1,024 px.

`composer gallery`'s Logo section renders a four-colour PNG logo, the same logo on a transparent background and a 3:2 SVG logo at `scale` 0.15, 0.2, 0.25 and 0.3, on `SquareModule`, `DotModule` and `RoundedModule`, at v5, v10 and v20, on each engine at 600 px. The main entries are at ECL H. The M and Q entries render with `ignoreScanLimits: true` and are marked "below High, override". Entries over the logo guard or a scan limit also render with `ignoreScanLimits: true` and say so in their description. A combination that throws `InvalidLogo` is listed as skipped, with the reason.

## Reading

`Decoders::make()` reads QR codes from image bytes through the native library, which wraps [zxing-cpp](https://github.com/zxing-cpp/zxing-cpp), or through the [PHP reader](#php-reader) when FFI is unavailable:

```php
use DefectiveCode\QrCode\Decoder\Decoders;

$code = Decoders::make()->read(file_get_contents('photo.jpg'));

$code->text; // 'WIFI:T:WPA;S:Home;P:secret;;'
$code->type; // a DefectiveCode\QrCode\DataTypes\WiFi, or null

$codes = Decoders::make()->readAll(file_get_contents('poster.png'));
```

`read()` returns the first code it finds and throws `CodeNotFound` when there is none. `readAll()` returns a `Collection` of every code in the frame, or an empty one. Each is a `DecodedCode`:

| Property          | Value                                                                                                        |
| ----------------- | ------------------------------------------------------------------------------------------------------------ |
| `text`            | The content as UTF-8, with ECI and Kanji converted; it ends at the first NUL, so use `bytes` for binary data |
| `bytes`           | The raw payload bytes                                                                                        |
| `type`            | The [data type](#data-types) whose grammar parses `text`, or `null`; registered types are tried before `Url` |
| `contentType`     | `ContentType::Text`, `Binary`, `Mixed`, `Gs1`, `Iso15434` or `UnknownEci`                                    |
| `hasEci`          | Whether the symbol carries an ECI designator                                                                 |
| `corners`         | `Corners` with `topLeft`, `topRight`, `bottomRight` and `bottomLeft` `Point`s, in image pixels               |
| `version`         | 1 to 40                                                                                                      |
| `errorCorrection` | An `ErrorCorrection`                                                                                         |
| `mask`            | A `Mask`                                                                                                     |
| `inverted`        | Whether the code is light on dark                                                                            |
| `mirrored`        | Whether the code is mirrored                                                                                 |
| `rotation`        | The symbol's rotation in degrees                                                                             |
| `sequence`        | A `StructuredAppend` with `index`, `size` and `parity`, or `null` outside a structured-append sequence       |

Only QR Model 2 is read: not Micro QR, rMQR or Model 1.

`QRCODE_DECODER`, read into `Config::current()->decoder`, selects the reader: `auto` (default) uses the [native library](#native-library) when FFI can load it and falls back to the [PHP reader](#php-reader), `php` forces the PHP reader, and `native` throws `NativeLibraryUnavailable` when the library can't load. A library without `qr_decode` counts as unavailable and is downloaded again, and a development checkout has to rebuild `native/`, which needs CMake 3.16 or newer and a C++20 compiler.

Input is untrusted by default:

- PNG, JPEG, GIF, WebP, TIFF and BMP decode inside the native library. Every other raster format an installed engine reads, such as HEIC, AVIF or JPEG XL, goes through the same loader as [Image paint](#image-paint) and reaches the native library as PNG. Vector and script formats throw `InvalidImage`.
- The image may be at most 16 MiB and 8,192 px on each side, which fits a 48-megapixel phone photo. The size comes from the header and is checked before decoding. Decoding runs inside the native library, outside PHP's `memory_limit`: at 8,192 px an 8-bit RGBA PNG or a GIF peaks at about 385 MiB, a baseline JPEG at about 320 MiB, a lossless WebP at about 450 MiB, a TIFF at about 515 MiB and a progressive JPEG at about 580 MiB, and a 48-megapixel JPEG at about 230 MiB. An image that would decode to more than 288 MiB, such as a 16-bit RGBA image over 6,144 px square, throws `InvalidImage`.
- EXIF orientation is ignored. The reader tries every rotation, inverted codes and mirrored codes itself.

Measured with `composer test -- --group native` and `composer decoder-bench`:

- The 141 zxing-cpp sample images in `tests/Fixtures/Decoder/zxing-cpp` read with no misread, at or near zxing-cpp's own try-harder minimum per folder.
- Every module shape, clean, blurred, perspective-pulled and saved as JPEG at quality 20, plus inverted, low-contrast, rotated, logo, gradient, image-paint and transparent-background renders, read back with the encoded text.
- 119 of 124 codes in 100 photos from Wikimedia Commons read with no misread. Every expected text is one Apple Vision also reads, so the set leans toward codes both readers handle.
- On the [BoofCV QR v3](https://boofcv.org/index.php?title=Performance:QrCode) set, 987 of 1,232 codes (80.1%), in 13 s for 536 images:

| Category     | Codes | Read  | Category     | Codes | Read  |
| ------------ | ----- | ----- | ------------ | ----- | ----- |
| blurred      | 65    | 58.5% | lots         | 420   | 99.8% |
| bright_spots | 97    | 27.8% | monitor      | 17    | 100%  |
| brightness   | 85    | 83.5% | nominal      | 78    | 93.6% |
| close        | 40    | 100%  | noncompliant | 26    | 80.8% |
| curved       | 60    | 53.3% | pathological | 23    | 43.5% |
| damaged      | 43    | 27.9% | perspective  | 35    | 62.9% |
| glare        | 53    | 39.6% | rotations    | 133   | 99.2% |
| high_version | 37    | 89.2% | shadows      | 20    | 95.0% |

### PHP reader

Without FFI, `read()` and `readAll()` use a reader written in PHP. It returns the same `DecodedCode`, finds every code in the frame, and reads inverted, mirrored, rotated and perspective-distorted codes, but it reads fewer photos than the native library and is about ten times slower. Install FFI for best results.

| Limit      | PHP reader                                                                                                                                                                                                                                                    |
| ---------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Input      | The same formats, byte and side limits as above, through the image loader. Without Imagick or FFI, GD decodes the whole image inside `memory_limit`, about 8 bytes a pixel or 5 for a JPEG, and throws `InvalidImage` when that does not fit in what is left. |
| Resolution | The image is read at 1,280 px on its long side, then at 640 px and at 2,560 px when nothing was found.                                                                                                                                                        |
| Memory     | With GD, a 12-megapixel JPEG peaks at 62 MB and a 12-megapixel PNG at 104 MB. Imagick and vips decode outside `memory_limit`, so the same JPEG peaks at 19 MB in PHP. A frame that reaches the 2,560 px pass adds about 65 MB.                                |
| Text       | Kanji decodes as Shift_JIS and byte segments without an ECI are guessed as UTF-8, Shift_JIS or ISO-8859-1, as zxing-cpp does. ECIs map to the same character sets through mbstring and iconv.                                                                 |
| Correction | Version 1 at Low and Medium and version 2 at Low keep ISO 18004's misdecode protection, so they correct one codeword error fewer than the native reader.                                                                                                      |
| Parity     | Hanzi mode is not read. A character split across two byte segments is joined, text keeps NUL bytes, and an empty symbol reads as empty text; the native reader decodes per segment, stops at a NUL and finds no code.                                         |

Measured with `composer test` and `composer decoder-bench -- --driver=php`:

- Every round-trip, module shape, colour, logo, gradient, image-paint and transparent-background render above reads back with the encoded text.
- The zxing-cpp samples read with no misread: 101 of 137 images and the structured-append set. `qrcode-2/16.webp` holds two codes; the PHP reader returns the outer one, the sample text names the inner one.
- 102 of 124 codes in the Wikimedia Commons photos (82.3%) read with no misread.
- On BoofCV, 692 of 1,232 codes (56.2%) with no decode outside a labelled code, in 140 s for 536 images:

| Category     | Codes | PHP   | Native | Category     | Codes | PHP   | Native |
| ------------ | ----- | ----- | ------ | ------------ | ----- | ----- | ------ |
| blurred      | 65    | 47.7% | 58.5%  | lots         | 420   | 60.0% | 99.8%  |
| bright_spots | 97    | 25.8% | 27.8%  | monitor      | 17    | 88.2% | 100%   |
| brightness   | 85    | 50.6% | 83.5%  | nominal      | 78    | 75.6% | 93.6%  |
| close        | 40    | 57.5% | 100%   | noncompliant | 26    | 69.2% | 80.8%  |
| curved       | 60    | 46.7% | 53.3%  | pathological | 23    | 34.8% | 43.5%  |
| damaged      | 43    | 25.6% | 27.9%  | perspective  | 35    | 51.4% | 62.9%  |
| glare        | 53    | 34.0% | 39.6%  | rotations    | 133   | 80.5% | 99.2%  |
| high_version | 37    | 48.6% | 89.2%  | shadows      | 20    | 90.0% | 95.0%  |

With vips decoding the image:

| Image                                              | Median time | Peak memory |
| -------------------------------------------------- | ----------- | ----------- |
| 600 px render, version 1–10                        | 54 ms       | 3.6 MB      |
| 1,024 px photo, one code                           | 70 ms       | 7.7 MB      |
| 12-megapixel JPEG, one code                        | 490 ms      | 39 MB       |
| 1,024 px BoofCV `lots` frame                       | 443 ms      | 7.5 MB      |
| 2,560 px frame tiled with finder patterns, no code | 1,734 ms    | 69 MB       |

zxing-cpp (Apache-2.0), the zint and libzueci libraries it bundles (BSD-3-Clause), and the Rust image decoders and their dependencies are linked into the native library. Their notices are in [NOTICE](NOTICE).

## Development

Use PHP 8.5 or newer, Composer 2, and Bun 1.4.2. Install development dependencies with the discovery hook enabled:

```sh
composer install
test -f bun.lock
bun install --frozen-lockfile
```

Run the focused scaffold tests and quality checks:

```sh
composer validate --strict
composer test -- tests/PackageTest.php
composer test -- tests/PackageTest.php --order-by random
composer analyse -- --no-progress
composer lint -- --test
bun --bun run format:check
bun --bun run package:check
```

The Rust encoder in `native/` builds and tests inside the Docker `dev` service, which provides Rust 1.99.0 and PHP with FFI enabled:

```sh
docker compose build dev
docker compose run --rm dev cargo build --release --manifest-path native/Cargo.toml
docker compose run --rm dev composer test -- --group native
docker compose run --rm -w /app/native dev sh -c 'cargo test && cargo clippy --all-targets -- -D warnings && cargo fmt --check'
docker compose run --rm dev cargo run --release --manifest-path native/Cargo.toml --bin fixtures
```

The `fixtures` binary regenerates `tests/Fixtures/encoder.tsv`, which both engines must match, and `tests/Fixtures/kanji.tsv`, the Kanji value of every character the native engine accepts. After it, regenerate `tests/Fixtures/reference.tsv`:

```sh
docker run --rm -v "$PWD":/app -w /app python:3.13-slim sh -c 'pip install --no-cache-dir segno==1.6.6 qrcode==8.2 && python tools/reference.py'
```

`tools/reference.py` checks every mode and error correction level at all 40 versions, and every encoded fixture row except those under an ECI other than 26, ECI 26 rows with more than one data segment or a non-Byte one, and rows with no data or an empty forced-mode segment, which stay covered by engine parity only. Each row runs through segno 1.6.6 with its padding fix, and through python-qrcode 8.2 too when it has no Kanji or ECI, and the script stops on any disagreement. Both engines must match the version, error correction, mask and module hash of every row.

Raster formats render with libvips when it loads (through `jcupitt/vips`, which needs `ffi.enable=1`), otherwise Imagick when the extension is loaded, otherwise GD, skipping any engine that can't write the format. When none of them can, `Renderers::for()` throws `UnsupportedFormat`. Pick an engine explicitly by registering it:

```php
use DefectiveCode\QrCode\Encoder\Render\Renderers;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\ImageRenderer;
use DefectiveCode\QrCode\Encoder\Render\Backend\VipsBackend;

Renderers::register('png', new ImageRenderer(new VipsBackend, new Png));
```

GD throws `UnsupportedShape` for a subpath with fewer than three points, a lone hole, a hole drawn before its outline, a hole outside its outline's bounds, or a hole that overlaps another outline. A hole must also sit inside its outline's actual shape, which GD doesn't check, and outlines must not cross themselves. Use Imagick or libvips for such paths. GD's polygon fill draws sharp tips, such as `TriangleModule`'s, up to about 5% heavier than libvips, which doesn't affect scanning.

GD draws at up to 2,048 px and scales to the requested size, so memory grows with the output image beyond that. A render peaks at about 55 MB at 2,000 px, 150 MB at 4,000 px and 840 MB at 10,000 px. Under PHP's default 128M `memory_limit`, GD renders `SquareModule` codes as GIF up to about 2,500 px, BMP up to about 3,200 px and other formats up to about 3,500 px, so raise the limit before rendering larger. Other shapes lower that ceiling: at v40, a PNG fails at 3,000 px for `ConnectedDotsModule`, which still renders at 2,500 px, and at 3,300 px for `PlusModule`, `StarModule`, `VariedDotsModule` and `DotModule`. At v40 and 1,000 px, GD peaks at about 97 MB for `ConnectedDotsModule`, 92 MB for `PlusModule` and 80 MB for `StarModule`, against 65 MB for `DotModule`. Render those shapes at high versions and large sizes with libvips or Imagick, or raise `memory_limit` in apps with a heavy baseline. Running out of memory is a fatal error, not an exception. These figures hold for PHP builds with bundled GD, such as the official Docker images; a system libgd does not count image memory against `memory_limit`.

The Docker `dev` image and CI provide GD, Imagick, libvips and Ghostscript, so the `imagick`, `vips` and `eps` test groups run only there:

```sh
docker compose run --rm dev composer test -- --group imagick --group vips --group eps
```

The host can't load the container's Linux library, the optional engines or Ghostscript, so run host tests with `composer test -- --exclude-group imagick --exclude-group vips --exclude-group eps --exclude-group native`.

`QRCODE_ENCODER` and `QRCODE_DECODER`, read into `Config::current()->encoder` and `->decoder`, select the encoder and the reader: `auto` (default) uses the native library when FFI can load it and falls back to PHP, `php` forces PHP, and `native` throws when the library can't load. `QRCODE_NATIVE_LIBRARY`, read into `Config::current()->library`, overrides the library path. Without it, a build in `native/target/release/` wins over a downloaded library in `bin/`, and the first-use download is skipped.

Replay random test order with the reported seed by adding `--random-order-seed <seed>`. CI checks both lowest and stable Composer dependency resolutions on PHP 8.5, with randomized test order.

Use `composer lint` and `bun --bun run format` to apply formatting. Bun is pinned in `package.json`, and formatter scripts force the Bun runtime. Keep `bun.lock` with the repository; `composer.lock` remains ignored for independent library dependency resolution.

# Support Guidelines

Thanks for choosing our open source package! Please take a moment to check out these support guidelines. They'll help
you get the most out of our project.

## Community Driven Support

Our open-source project is fueled by our awesome community. If you have questions or need assistance, StackOverflow and
other online resources are your best bets.

## Bugs, and Feature Prioritization

The reality of managing an open-source project means we can't address every reported bug or feature request immediately.
We prioritize issues in the following order:

### 1. Bugs Affecting Our Paid Products

Bugs that impact our paid products will always be our top priority. In some cases, we may only address bugs that affect
us directly.

### 2. Community Pull Requests

If you've identified a bug and have a solution, please submit a pull request. After issues affecting our products, we
give the next highest priority to these community-driven fixes. Once reviewed and approved, we'll merge your solution
and credit your contribution.

### 3. Financial Support

For issues outside the mentioned categories, you can opt to fund their resolution. Each open issue is linked to an order
form where you can contribute financially. We prioritize these issues based on the funding amount provided.

### Community Contributions

Open source thrives when its community is active. Even if you're not fixing bugs, consider contributing through code
improvements, documentation updates, tutorials, or by assisting others in community channels. We highly encourage
everyone, as a community, to help support open-source work.

_To reiterate, DefectiveCode will prioritize bugs based on how they impact our paid products, community pull requests,
and the financial support received for issues._

# License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

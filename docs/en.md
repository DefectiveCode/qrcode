# Upgrading

If you are upgrading from simple-qrcode 4.x, please see the [Upgrade Guide](https://github.com/DefectiveCode/qrcode/blob/main/UPGRADE.md) for every changed default, payload fix and removed method.

# Introduction

A Laravel-first QR code package for PHP. It writes QR codes as SVG, PNG, JPEG, GIF, WebP, AVIF, TIFF, BMP and EPS, styles them with module shapes, eye shapes, colours, gradients, images and logos, builds the payloads phones understand, from Wi-Fi and contacts to SEPA, Swiss QR-bills and crypto, and reads codes back from photos.

Encoding runs in pure PHP, or in a native Rust library over FFI when it can load. Both return the same symbols. Reading runs through the native library, which wraps [zxing-cpp](https://github.com/zxing-cpp/zxing-cpp), or through a reader written in PHP when FFI is unavailable.

The package keeps the simple-qrcode 4.x builder: the same helper names, arguments and defaults. Laravel isn't required. Inside Laravel, package discovery registers the `QrCode` facade and the `<x-qrcode>` component.

## Example

```php
use DefectiveCode\QrCode\Generator;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$svg = QrCode::size(300)->margin(4)->generate('https://defectivecode.com');

$png = (new Generator)->format('png')->size(300)->margin(4)->generate('https://defectivecode.com');
```

# Migration from simple-qrcode

1. Swap the package:

```sh
composer remove simplesoftwareio/simple-qrcode
composer require defectivecode/qrcode
```

2. Replace the `SimpleSoftwareIO\QrCode` namespace with `DefectiveCode\QrCode`. The facade moved under `Laravel`, and the `QrCode` alias is unchanged:

```diff
-use SimpleSoftwareIO\QrCode\Generator;
-use SimpleSoftwareIO\QrCode\Facades\QrCode;
+use DefectiveCode\QrCode\Generator;
+use DefectiveCode\QrCode\Laravel\Facades\QrCode;
```

3. Data types are readonly, so `create()` is gone. The six 4.x types (`BTC`, `Email`, `Geo`, `PhoneNumber`, `SMS` and `WiFi`) keep their 4.x constructors, and calling them by name on the builder works as before:

```diff
-$payload = (new BTC)->create(['1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa', 0.5]);
+$payload = new BTC('1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa', 0.5);
```

4. Replace `getWriter()`, `getRenderer()` and the other bacon accessors, and the `Image` and `ImageMerge` classes, with the builder's own methods, such as `merge()` and `mergeString()` for a logo.

5. Check the payload and rendering fixes in the [Upgrade Guide](https://github.com/DefectiveCode/qrcode/blob/main/UPGRADE.md). Wi-Fi, e-mail and SMS payloads are now escaped correctly, and `QrCode::BTC()` draws the Bitcoin logo unless you turn [brand logos](#brand-logos) off.

After the swap, 4.x code reads the same:

```php
use DefectiveCode\QrCode\DataTypes\BTC;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$svg = QrCode::size(250)->margin(4)->generate('Make me into a QR code!');
$wifi = QrCode::wiFi(['ssid' => 'Cafe', 'encryption' => 'WPA', 'password' => 'secret']);
$payload = (string) new BTC('1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa', 0.5);
```

The package has no `SimpleSoftwareIO` class aliases, so every import has to change.

# Installation

```sh
composer require defectivecode/qrcode
```

The package needs PHP 8.5 or newer with `ext-curl`, `ext-iconv` and `ext-mbstring`, and `illuminate/collections` 12 or 13, so a Laravel app needs Laravel 12 or newer. Everything else is optional:

| Extension or library           | Adds                                                                                                              |
| ------------------------------ | ----------------------------------------------------------------------------------------------------------------- |
| `ext-ffi`                      | the native encoder and the native reader                                                                          |
| libvips through `jcupitt/vips` | the fastest engine for PNG, JPEG, GIF, WebP, TIFF and AVIF, and SVG logos on raster formats; needs `ffi.enable=1` |
| `ext-imagick`                  | PNG, JPEG, GIF, WebP, TIFF, BMP, and AVIF with a libheif AV1 encoder plugin; needs ImageMagick 7                  |
| `ext-gd`                       | PNG, GIF and BMP, plus JPEG, WebP and AVIF when built with them; required by `ImagePaint`                         |
| `ext-dom`, `ext-simplexml`     | SVG logos                                                                                                         |
| `illuminate/support`           | the Laravel facade, the Blade component and the `qrcode:download` command                                         |

SVG and EPS need none of them. Without any engine, raster formats throw `UnsupportedFormat`.

In Laravel, package discovery registers `DefectiveCode\QrCode\Laravel\QrCodeServiceProvider` and the `QrCode` facade alias.

## Native library

The native library is optional. Without it, or wherever FFI can't load it, the PHP encoder and the PHP reader run instead. Each release ships a library for seven platforms, and every download is checked against the SHA-256 pinned in the package for its version before it is written to the package's `bin/` directory.

The first encode on a supported platform downloads the library once, with a 2-second timeout on each read. If that fails, or `vendor/` is read-only, the package falls back to PHP and doesn't try again until the package version changes. `QRCODE_DOWNLOAD=0`, `'download' => false` in `config/qrcode.php` or `Config::use(Config::current()->with(download: false))` turns that off, and it stays off while Composer installs, updates or dumps the autoloader. A library that reports another version, or lacks a function, is downloaded again.

To download at install time instead, require the optional Composer plugin:

```sh
composer config allow-plugins.defectivecode/qrcode-installer true
composer require defectivecode/qrcode-installer
```

Or add the platforms you deploy to as `post-autoload-dump` scripts, after the ones your app already runs there. They run after every `install`, `update` and `dump-autoload`:

```json
{
    "scripts": {
        "post-autoload-dump": [
            "Illuminate\\Foundation\\ComposerScripts::postAutoloadDump",
            "@php artisan package:discover --ansi",
            "DefectiveCode\\QrCode\\Shared\\Native\\Binary::linux-x64-musl"
        ]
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

In Laravel, `php artisan qrcode:download` takes the same names, `current` by default, for images whose `vendor/` is read-only at runtime. It uses `downloadUrl` with a 30-second timeout, and a failed download throws `BinaryUnavailable`. The plugin and the scripts always use the default CDN with a 30-second timeout.

The native library links zxing-cpp (Apache-2.0), the zint and libzueci libraries it bundles (BSD-3-Clause), and the Rust image decoders and their dependencies. Their notices are in [NOTICE](https://github.com/DefectiveCode/qrcode/blob/main/NOTICE).

## FFI and preloading

FFI must be allowed to load the library. `ffi.enable` is `INI_SYSTEM`, and its default, `preload`, allows FFI only in the CLI and in preloaded code. For PHP-FPM, either set `ffi.enable=1`, or preload the library, which also skips parsing its header on every request:

```ini
ffi.enable=preload
opcache.preload=/var/www/app/vendor/defectivecode/qrcode/preload.php
; only when PHP-FPM's master process runs as root:
opcache.preload_user=www-data
```

Restart PHP-FPM after every update of the package, so the preloaded library matches the new version. Download the library with the plugin, a script or `qrcode:download` before PHP-FPM starts: if it is missing, preloading skips it and every request uses PHP until the next restart. A preloaded library is used as is: `QRCODE_NATIVE_LIBRARY` is read when PHP-FPM starts, and the `library` and `download` settings, the first-use download and the version check don't apply to it.

## Other platforms

On a platform without a release library, clone the repository, run `cargo build --release` in `native/` with Rust 1.99.0, CMake 3.16 or newer and a C++20 compiler, and set `QRCODE_NATIVE_LIBRARY`, or the `library` setting, to the built `target/release/libqrcode.so`, `.dylib` or `qrcode.dll`. A `dev-*` install carries the checksums of the last release, so point it at a library built from the same commit.

# Configuration

Package settings live in one readonly `DefectiveCode\QrCode\Config` object. `Config::current()` reads the environment the first time it is called. Change a setting with `with()`, which returns a new `Config`, and make it current with `Config::use()`:

```php
use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\Encoder\EncoderDriver;

Config::use(Config::current()->with(encoder: EncoderDriver::Php, optimizeFor: Optimize::Speed, metadata: false));
```

| Setting             | Environment variable    | Default                      | Controls                                                                                                                                                               |
| ------------------- | ----------------------- | ---------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `encoder`           | `QRCODE_ENCODER`        | `EncoderDriver::Auto`        | `auto` uses the native encoder when FFI can load it, else PHP; `php` forces PHP; `native` never downloads the library and throws `NativeLibraryUnavailable` without it |
| `decoder`           | `QRCODE_DECODER`        | `DecoderDriver::Auto`        | the same choice for the [reader](#reading-codes)                                                                                                                       |
| `optimizeFor`       | `QRCODE_OPTIMIZE_FOR`   | `Optimize::Size`             | `size` searches for the smallest encoding; `speed` skips the search, see [Encoding](#encoding)                                                                         |
| `metadata`          | `QRCODE_METADATA`       | `true`                       | the [generator tag](#metadata) in every file                                                                                                                           |
| `typeLogos`         | —                       | `true`                       | [brand logos](#brand-logos) on payment types                                                                                                                           |
| `typeLogoOverrides` | —                       | `[]`                         | a brand logo per type: `false`, an absolute file path or a `Logo`                                                                                                      |
| `dataTypes`         | —                       | `DataTypes::TYPES`           | data type names, see [Custom data types, modules and eyes](#custom-data-types-modules-and-eyes)                                                                        |
| `modules`           | —                       | `Modules::BUILT_IN`          | module shape names                                                                                                                                                     |
| `eyes`              | —                       | `Eyes::BUILT_IN`             | eye shape names                                                                                                                                                        |
| `library`           | `QRCODE_NATIVE_LIBRARY` | `null`                       | the path of the [native library](#native-library); a build in `native/target/release/` wins over `bin/`                                                                |
| `download`          | `QRCODE_DOWNLOAD`       | `true`, off in Composer runs | the first-use download of the native library                                                                                                                           |
| `downloadUrl`       | —                       | the Defective Code CDN       | where the library is downloaded from                                                                                                                                   |
| `downloadTimeout`   | —                       | `2`                          | the first-use download's timeout per read, in seconds                                                                                                                  |

Environment values are read in any case. An unset or empty variable means the default, and any other unknown value throws `ValueError`.

## Laravel configuration

Publish the config file to change the settings in Laravel:

```sh
php artisan vendor:publish --tag=qrcode-config
```

`config/qrcode.php` uses the same keys as `Config`. The provider loads it into `Config::current()` when it registers, so `DataTypes::register()`, `Modules::register()` and `Eyes::register()` calls in your own providers are kept, and every value survives `config:cache`. Shapes in the file are class names, since `config:cache` can't store objects.

# Quick start

`DefectiveCode\QrCode\Generator` is the builder. Without Laravel, create one with `new Generator`. The defaults are simple-qrcode's: 100 px, no margin, `ISO-8859-1` and error correction L. Add a quiet zone with `margin()`; four modules is the standard:

```php
use DefectiveCode\QrCode\Generator;

$svg = (new Generator)->size(300)->margin(4)->generate('https://defectivecode.com');

(new Generator)->format('png')->size(600)->margin(4)->color(30, 64, 175)->generate('https://defectivecode.com', 'ticket.png');
```

`generate()` returns the image, or writes it to the file you pass as its second argument and returns `null`. When Laravel's `HtmlString` class exists the image comes back as an `HtmlString`, so cast it with `(string)` for raster bytes.

| Method                                                                                                                            | Notes                                                                                                |
| --------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------- |
| `format(string $format)`                                                                                                          | every format in [Formats](#formats); `svg` by default                                                |
| `size(int $pixels)`, `margin(int $margin)`                                                                                        | 100 and 0 by default; the margin is in modules                                                       |
| `color(int $red, int $green, int $blue, ?int $alpha = null)`, `backgroundColor(…)`                                                | alpha 0–100, where 100 is opaque                                                                     |
| `eyeColor(int $eyeNumber, int $innerRed, …, int $outterRed = 0, …)`                                                               | eye 0, 1 or 2; the first colour fills the frame and the second the ball, as 4.x rendered them        |
| `gradient($startRed, …, $endBlue, string $type)`                                                                                  | `vertical`, `horizontal`, `diagonal`, `inverse_diagonal` or `radial`; it replaces `color()`          |
| `style(string\|ModuleShape $style, float $size = 0.5)`                                                                            | a registered name or a shape object, see [Module shapes](#module-shapes)                             |
| `eye(string\|EyeShape $style)`                                                                                                    | `square`, `circle`, a registered name or a shape object; without it, the eyes use the module shape   |
| `encoding(string $encoding)`                                                                                                      | text outside `ISO-8859-1` throws `InvalidData` until you call `encoding('UTF-8')`, which adds ECI 26 |
| `errorCorrection(string $errorCorrection)`                                                                                        | `L`, `M`, `Q` or `H`                                                                                 |
| `version(int $version)`                                                                                                           | 1–40; skips the automatic version growth for logos                                                   |
| `merge(string $filepath, float $percentage = .2, bool $absolute = false)`, `mergeString(string $content, float $percentage = .2)` | a centred logo on every format, see [Logo](#logo)                                                    |

The builder keeps the contrast check and every [scan limit](#scan-limits). To go past one, use the object API with `ignoreScanLimits: true`.

## Without the builder

The builder sits on three pieces you can use directly: `Encoders::make()` encodes text into a matrix, `Style` describes the look, and `Renderers::for()` writes a format. `Style` defaults to 300 px with a four-module margin:

```php
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Encoder\Render\Renderers;

$matrix = Encoders::make()->encode('https://defectivecode.com', new EncodeOptions(ErrorCorrection::Quartile));

$svg = Renderers::for('svg')->render($matrix, new Style(size: 600));
```

# Laravel

The `QrCode` facade, `DefectiveCode\QrCode\Laravel\Facades\QrCode`, takes every builder method. Every facade call starts from a fresh `Generator`, so settings never leak between codes:

```php
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$svg = QrCode::size(300)->margin(4)->generate('https://defectivecode.com');

QrCode::format('png')->size(600)->margin(4)->generate('https://defectivecode.com', storage_path('qrcode.png'));
```

An `HtmlString` renders unescaped, so an SVG prints straight into a view:

```blade
<div class="ticket">
    {{ QrCode::size(200)->margin(4)->generate('https://defectivecode.com') }}
</div>
```

## Blade component

`<x-qrcode>` and `<x-qr-code>` take every builder option as an attribute. SVG renders inline; other formats render as an `<img>` with a data URI. Other attributes, such as `class` and `alt`, pass through to the `<svg>` or `<img>`:

```blade
@use('DefectiveCode\QrCode\Encoder\Render\LeafModule')

<x-qrcode data="https://defectivecode.com" size="200" margin="4" class="w-32" />
<x-qrcode data="https://defectivecode.com" format="png" size="300" alt="Scan me" />
<x-qrcode data="https://defectivecode.com" color="#1e40af" :eye-color="[[0, 255, 0, 0]]" style="dot" :style-size="0.3" />
<x-qrcode data="https://defectivecode.com" style="classy-rounded" eye="circle" margin="4" />
<x-qrcode data="https://defectivecode.com" :style="new LeafModule(0.7)" merge="/public/logo.png" error-correction="H" />
```

`color` and `background-color` take `#rgb`, `#rrggbb`, `#rrggbbaa` or `[red, green, blue, alpha]`, whose alpha is the builder's 0–100; `eye-color` takes a list of `eyeColor()` argument lists, and `gradient` the seven `gradient()` arguments. `style` is the module shape, not CSS: put inline styles on a wrapper element or use `class`. `style` and `eye` take any registered name, including [your own](#custom-data-types-modules-and-eyes), or a bound shape object. Browsers don't display EPS, so `format="eps"` only suits downloads.

## E-mail

Most mail clients block SVG and data URIs, so mail a PNG. Attach it, or embed it in a Blade mail view with `$message->embedData($png, 'qrcode.png')` as an `<img>` source:

```php
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$png = (string) QrCode::format('png')->size(300)->margin(4)->generate('https://defectivecode.com/tickets/117');

Mail::raw('Your ticket is attached.', fn (Message $message) => $message->to('ada@example.com')->attachData($png, 'ticket.png', ['mime' => 'image/png']));
```

# Data types

A data type builds a payload that phones act on, such as joining a Wi-Fi network or opening a payment. Call a type by name on the builder or the facade, in any case, and its arguments go to its constructor:

```php
use DefectiveCode\QrCode\DataTypes\Currency;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$wifi = QrCode::wiFi(['ssid' => 'Cafe', 'encryption' => 'WPA', 'password' => 'secret']);
$email = QrCode::email(address: 'ada@example.com', subject: 'Hello');
$crypto = QrCode::crypto(Currency::Ethereum, '0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed');
```

Every type is also an immutable object with a fluent form: a static entry point takes the required fields, and each setter returns a new, validated copy. Cast it to a string for the payload. An invalid field throws `InvalidPayload` as soon as it is set:

```php
use DefectiveCode\QrCode\DataTypes\Email;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$email = Email::to('ada@example.com')->subject('Hello')->body('See you at 6.');

$svg = QrCode::size(300)->margin(4)->generate((string) $email);
```

A type's own rules apply only when you call it by name: the charset it requires, the error correction it prefers, its [brand logo](#brand-logos) and any overlay its spec mandates. Its charset always wins over `encoding()`, and `errorCorrection()` wins over its preferred level, except on `SwissQrBill`, whose level is mandated. `generate()` with a cast payload treats it as plain text in the builder's charset and level, so always render `EPC` and `SwissQrBill` by name: from a cast payload they break their specs. Each of their fluent setters is also a named constructor argument, so the by-name call covers the fluent form.

| Name              | Class             | Fluent entry point                                                | Payload                                  |
| ----------------- | ----------------- | ----------------------------------------------------------------- | ---------------------------------------- |
| `email`           | `Email`           | `Email::to($address)`                                             | `mailto:`                                |
| `phoneNumber`     | `PhoneNumber`     | `PhoneNumber::number($number)`                                    | `tel:`                                   |
| `SMS`             | `SMS`             | `SMS::to($number)`                                                | `sms:`                                   |
| `geo`             | `Geo`             | `Geo::at($latitude, $longitude)`                                  | `geo:`                                   |
| `url`             | `Url`             | `Url::to($url)`                                                   | an `http` or `https` URL                 |
| `vCard`           | `VCard`           | `VCard::named($first, $last)`                                     | vCard 3.0                                |
| `meCard`          | `MeCard`          | `MeCard::named($first, $last)`                                    | `MECARD:`                                |
| `calendar`        | `Calendar`        | `Calendar::event($summary, $start)`                               | an iCalendar `VEVENT`                    |
| `oneTimePassword` | `OneTimePassword` | `OneTimePassword::totp($secret, $account)`, `::hotp()`            | `otpauth://`                             |
| `wiFi`            | `WiFi`            | `WiFi::network($ssid)`                                            | `WIFI:`                                  |
| `EPC`             | `EPC`             | `EPC::payee($name, $iban)`                                        | a SEPA credit transfer                   |
| `swissQrBill`     | `SwissQrBill`     | `SwissQrBill::creditor($iban, $address, $reference)`              | a Swiss QR-bill                          |
| `upi`             | `Upi`             | `Upi::payee($address, $name)`                                     | `upi://pay`                              |
| `emvco`           | `Emvco`           | `Emvco::tags($tags)`                                              | an EMVCo merchant payload                |
| `pix`             | `Pix`             | `Pix::key($key, $name, $city)`                                    | an EMVCo Pix payload                     |
| `promptPay`       | `PromptPay`       | `PromptPay::account($account)`                                    | an EMVCo PromptPay payload               |
| `BTC`             | `BTC`             | `BTC::address($address)`                                          | `bitcoin:`, byte for byte as 4.x         |
| `crypto`          | `Crypto`          | `Crypto::bitcoin($address)`, `::ethereum()`, …                    | a BIP-21, EIP-681, Monero or Solana URI  |
| `lightning`       | `Lightning`       | `Lightning::invoice($invoice)`                                    | `LIGHTNING:` or a BIP-321 `bitcoin:` URI |
| `ethereumToken`   | `EthereumToken`   | `EthereumToken::transfer($token, $recipient, $amount, $decimals)` | an ERC-20 transfer                       |

Every class lives in `DefectiveCode\QrCode\DataTypes`.

## Contacts, messages and links

The six 4.x types (`BTC`, `Email`, `Geo`, `PhoneNumber`, `SMS` and `WiFi`) keep their 4.x positional constructors. `Email`, `SMS` and `BTC` escape their fields per RFC 3986. A `Calendar` takes any `DateTimeInterface` and writes it in UTC. `Url` only takes `http` and `https`:

```php
use DefectiveCode\QrCode\DataTypes\Geo;
use DefectiveCode\QrCode\DataTypes\SMS;
use DefectiveCode\QrCode\DataTypes\Url;
use DefectiveCode\QrCode\DataTypes\VCard;
use DefectiveCode\QrCode\DataTypes\MeCard;
use DefectiveCode\QrCode\DataTypes\Calendar;
use DefectiveCode\QrCode\DataTypes\PhoneNumber;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;
use DefectiveCode\QrCode\DataTypes\OneTimePassword;

$phone = (string) PhoneNumber::number('+1-555-0100');
$sms = (string) SMS::to('+1-555-0100')->message('Table for two at 7?');
$place = (string) Geo::at(37.822214, -122.481769);
$link = (string) Url::to('https://defectivecode.com')->query(['utm_source' => 'poster']);
$vcard = (string) VCard::named('Ada', 'Lovelace')->organization('Analytical Engines')->phones('+44 20 7946 0000')->emails('ada@example.com');
$mecard = (string) MeCard::named('Ada', 'Lovelace')->phones('+44 20 7946 0000');

$launch = Calendar::event('Launch party', new DateTimeImmutable('2026-11-02 18:00', new DateTimeZone('Europe/London')))
    ->end(new DateTimeImmutable('2026-11-02 21:00', new DateTimeZone('Europe/London')))
    ->location('The Old Library');

$event = QrCode::size(300)->margin(4)->generate((string) $launch);
$twoFactor = QrCode::size(300)->margin(4)->oneTimePassword('JBSWY3DPEHPK3PXP', 'ada@example.com', 'Defective Code');
$totp = (string) OneTimePassword::totp('JBSWY3DPEHPK3PXP', 'ada@example.com')->issuer('Defective Code')->digits(8);
```

`oneTimePassword` writes `otpauth://totp` by default, which is what authenticator apps scan on a two-factor setup screen; `OneTimePassword::hotp()` takes a counter instead.

## Wi-Fi

`WiFi` escapes `\ ; , : "` in every field and ends the payload with `;;`. Besides WPA and WEP, it writes WPA2-Enterprise (`E:`, `A:`, `I:`, `PH2:`) and WPA3 (`T:SAE`, `R:`):

```php
use DefectiveCode\QrCode\DataTypes\WiFi;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$cafe = QrCode::wiFi(['ssid' => 'Cafe', 'encryption' => 'WPA', 'password' => 'secret', 'hidden' => true]);
$office = (string) WiFi::network('Corp')->password('secret')->enterprise('PEAP', 'ada', 'anonymous', 'MSCHAPV2');
$home = (string) WiFi::network('Home')->encryption('SAE')->password('secret')->transitionDisable(1);
```

## Payments

`EPC` writes a SEPA credit transfer (EPC069-12, version 002). It validates the IBAN checksum, the BIC, an amount of 0.01–999,999,999.99 and every field length. Called by name, it is always encoded in UTF-8 whatever `encoding()` says, and at error correction M unless you choose a level.

`SwissQrBill` writes the payload of a Swiss QR-bill and, called by name, always draws its spec-mandated Swiss cross. It always encodes at error correction M without boosting, ignoring `errorCorrection()`, and a `merge()` before it throws `InvalidLogo`. The bill's spec, not the [scan limits](#scan-limits), governs its size: bills up to version 25 at M render, and the logo damage check still runs.

`Emvco` writes any EMVCo merchant-presented payload from its tags and adds the CRC-16. `Pix` and `PromptPay` are its presets:

```php
use DefectiveCode\QrCode\DataTypes\Pix;
use DefectiveCode\QrCode\DataTypes\Upi;
use DefectiveCode\QrCode\DataTypes\Emvco;
use DefectiveCode\QrCode\DataTypes\Address;
use DefectiveCode\QrCode\DataTypes\PromptPay;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$sepa = QrCode::size(300)->margin(4)->EPC('Müller GmbH', 'DE71110220330123456789', amount: '12.30', text: 'Invoice 117');

$creditor = new Address('Robert Schneider AG', 'Rue du Lac', '1268', '2501', 'Biel', 'CH');
$debtor = new Address('Pia-Maria Rutschmann-Schnyder', 'Grosse Marktgasse', '28', '9400', 'Rorschach', 'CH');
$bill = QrCode::size(400)->margin(4)->swissQrBill('CH4431999123000889012', $creditor, amount: '1949.75', debtor: $debtor, reference: '210000000003139471430009017', message: 'Order 117');

$upi = (string) Upi::payee('shop@okaxis', 'Corner Shop')->amount('249.00')->note('Order 117');
$merchant = (string) Emvco::tags(['00' => '01', '01' => '11', 26 => ['00' => 'A0000006150001', '01' => '000000', '02' => '12345678'], 52 => '0000', 53 => '458', 58 => 'MY', 59 => 'Merchant', 60 => 'Kuantan']);
$pix = (string) Pix::key('fulano@example.com', 'Fulano de Tal', 'BRASILIA')->amount(10.5)->txid('Pedido123');
$promptPay = (string) PromptPay::account('0801234567')->amount('150.00');
```

## Crypto

`BTC` is the 4.x class, and `QrCode::BTC()` writes the same payload as 4.x. `Crypto` covers every `Currency`: Bitcoin, Litecoin, Dogecoin, Bitcoin Cash, Ethereum and the EVM chains Polygon, BNB Smart Chain, Arbitrum, Optimism, Base and Avalanche, Monero and Solana. Each address is checked with its real checksum, such as Base58Check, Bech32, CashAddr or EIP-55, and a bad one throws `InvalidPayload`. EVM chains write the chain id into the EIP-681 URI:

```php
use DefectiveCode\QrCode\DataTypes\BTC;
use DefectiveCode\QrCode\DataTypes\Crypto;
use DefectiveCode\QrCode\DataTypes\Lightning;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;
use DefectiveCode\QrCode\DataTypes\EthereumToken;

$donation = QrCode::size(300)->margin(4)->BTC('1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa', 0.001, ['label' => 'Donation']);
$legacy = (string) BTC::address('1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa')->amount(0.001);

$bitcoin = (string) Crypto::bitcoin('bc1qw508d6qejxtdg4y5r3zarvary0c5xw7kv8f3t4')->amount('0.001')->label('Ada');
$litecoin = (string) Crypto::litecoin('LVg2kJoFNg45Nbpy53h7Fe1wKyeXVRhMH9');
$dogecoin = (string) Crypto::dogecoin('DH5yaieqoZN36fDVciNyRueRGvGLR3mr7L');
$cash = (string) Crypto::bitcoinCash('bitcoincash:qpm2qsznhks23z7629mms6s4cwef74vcwvy22gdx6a')->amount('1');
$ether = (string) Crypto::ethereum('0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed')->amount('1.5');
$polygon = (string) Crypto::polygon('0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed')->amount('1.5');
$monero = (string) Crypto::monero('4AdUndXHHZ6cfufTMvppY6JwXNouMBzSkbLYfpAV5Usx3skxNgYeYTRj5UzqtReoS44qo9mtmXCqY45DJ852K5Jv2684Rge')->message('Rent');
$solana = (string) Crypto::solana('So11111111111111111111111111111111111111112')->amount('0.5');

$invoice = 'lnbc2500u1pvjluezsp5zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zyg3zygspp5qqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqqqsyqcyq5rqwzqfqypqdq5xysxxatsyp3k7enxv4jsxqzpu9qrsgquk0rl77nj30yxdy8j9vdx85fkpmdla2087ne0xh8nhedh8w27kyke0lp53ut353s06fv3qfegext0eh0ymjpf39tuven09sam30g4vgpfna3rh';
$coffee = (string) Lightning::invoice($invoice);
$unified = (string) Lightning::invoice($invoice)->fallback('bc1qw508d6qejxtdg4y5r3zarvary0c5xw7kv8f3t4');

$usdc = (string) EthereumToken::transfer('0xA0b86991c6218b36c1d19D4a2e9Eb0cE3606eB48', '0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed', '25', 6);
```

`Lightning` writes `LIGHTNING:` and the invoice in upper case. With a fallback it writes a BIP-321 `bitcoin:<fallback>?lightning=<invoice>` URI instead, so wallets without Lightning can still pay on chain. The EVM chains have no `label()` or `message()`, which throw `InvalidPayload` there. `EthereumToken` takes the token's decimals from you, since the package never looks a token up, and `chain()` takes the EVM `Currency` the token lives on, Ethereum by default.

## Brand logos

`BTC`, `Crypto` and `Lightning` draw their brand's logo in the middle of the code when you call them by name. The code then encodes at error correction High. A logo you merge yourself replaces it, and choosing a level below High drops it. `EPC`, `OneTimePassword` and the other types carry none, and the Swiss cross on a QR-bill is the spec's mandated overlay, not a brand logo.

| Logo         | Licence                            | Used by                    |
| ------------ | ---------------------------------- | -------------------------- |
| Bitcoin      | public domain                      | `BTC`, `Crypto::bitcoin()` |
| Lightning    | MIT; a generic lightning bolt      | `Lightning`                |
| Ethereum     | CC BY 4.0                          | `Crypto::ethereum()`       |
| Monero       | CC BY-SA 4.0                       | `Crypto::monero()`         |
| Bitcoin Cash | display grant from bitcoincash.org | `Crypto::bitcoinCash()`    |
| Dogecoin     | MIT                                | `Crypto::dogecoin()`       |

Each ships as SVG and as a 1,024 px PNG, so raster and EPS output works without libvips; SVG output embeds the SVG. The source and licence of every file are in [`resources/logos/LICENSES.md`](https://github.com/DefectiveCode/qrcode/blob/main/resources/logos/LICENSES.md). No logo implies endorsement by its owner.

Turn every brand logo off with `typeLogos: false`, or set one per type in `typeLogoOverrides`: `false` turns it off, and an absolute file path or a `Logo` replaces it. The keys are the lowercase type names, such as `lightning` or `ethereumtoken`; a `Crypto` key is `crypto.` and its `Currency` value, such as `crypto.ethereum`, `crypto.bnb` or `crypto.bitcoincash`:

```php
use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Encoder\Render\Logo;

Config::use(Config::current()->with(typeLogoOverrides: [
    'crypto.ethereum' => false,
    'crypto.monero' => false,
    'crypto.solana' => Logo::fromSvg(file_get_contents(base_path('logo.svg'))),
    'lightning' => base_path('logo.png'),
]));
```

> The Ethereum (CC BY 4.0) and Monero (CC BY-SA 4.0) logos are on by default and carry an attribution duty. Wherever you publish a code with one of them, credit it with "ETH diamond by ethereum.org, CC BY 4.0, https://ethereum.org/en/assets/" or "Monero logo by The Monero Project, CC BY-SA 4.0, https://creativecommons.org/licenses/by-sa/4.0/", or turn it off as above.

Pix, PromptPay, UPI, Solana, Litecoin, Polygon, BNB Smart Chain, Arbitrum, Optimism, Base, Avalanche and ERC-20 tokens such as Tether and USDC are trademark-restricted, so no file ships for them. Supply your own through `typeLogoOverrides` once you hold the rights; `ethereumtoken` takes one logo for every token.

# Custom data types, modules and eyes

Data types, module shapes and eye shapes are looked up by name in the current `Config`: its `dataTypes`, `modules` and `eyes` maps. Their defaults hold the built-ins. `DataTypes::register()`, `Modules::register()` and `Eyes::register()` add a name, or override a built-in of the same name, in the current `Config`. Names are lowercased.

```php
use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\Encoder\Render\Eyes;
use DefectiveCode\QrCode\Encoder\Render\Modules;
use DefectiveCode\QrCode\Encoder\Render\CircleBall;
use DefectiveCode\QrCode\Encoder\Render\LeafModule;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;
use DefectiveCode\QrCode\Encoder\Render\RoundedFrame;

Modules::register('soft-leaf', new LeafModule(0.7));
Eyes::register('soft', new Eye(new RoundedFrame, new CircleBall));

$svg = QrCode::style('soft-leaf')->eye('soft')->margin(4)->generate('https://defectivecode.com');
```

The names then work in `style()`, `eye()`, a type call such as `QrCode::myType(...)`, and the Blade component's `style` and `eye` attributes. The built-in module names are 4.x's `square`, `dot` and `round`, plus every shape in [Module shapes](#module-shapes) in kebab case (`rounded`, `leaf`, `classy-rounded`, `varied-dots`, …); the eye names are `square` and `circle`.

In Laravel, register them in a service provider's `register()`, or list them in `config/qrcode.php`, extending the built-ins, with class names rather than objects so `config:cache` can store them:

```php
use App\QrCode\Ticket;
use App\QrCode\InsetModule;
use App\QrCode\PortholeEye;
use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Encoder\Render\Eyes;
use DefectiveCode\QrCode\Encoder\Render\Modules;

return [
    'dataTypes' => [...DataTypes::TYPES, 'ticket' => Ticket::class],
    'modules' => [...Modules::BUILT_IN, 'inset' => InsetModule::class],
    'eyes' => [...Eyes::BUILT_IN, 'porthole' => PortholeEye::class],
];
```

## Writing a data type

A data type extends `DefectiveCode\QrCode\DataTypes\DataType`: it is a readonly class that casts to its payload and parses one back. A name must be lowercase letters and digits, and can't shadow a builder method. Reading tries the specific built-in types first, then your types, then `BTC`, and `Url` last, so a custom type parses before the generic URL:

```php
use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\DataTypes\DataType;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

readonly class Ticket extends DataType
{
    public function __construct(public string $code) {}

    public static function parse(string $payload): ?self
    {
        return preg_match('/^TICKET:([A-Z0-9]+)$/D', $payload, $match) === 1 ? new self($match[1]) : null;
    }

    public function __toString(): string
    {
        return "TICKET:{$this->code}";
    }
}

DataTypes::register('ticket', Ticket::class);

$svg = QrCode::margin(4)->ticket('A117');
$ticket = DataTypes::detect('TICKET:A117');
```

## Writing a module shape

A `ModuleShape` returns one `Path` for the dark modules, in module units, with each module at its `x` and `y`. The finder patterns are drawn by the eye shape, so the grid leaves them out:

```php
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Encoder\Render\Module;
use DefectiveCode\QrCode\Encoder\Render\Modules;
use DefectiveCode\QrCode\Encoder\Render\ModuleGrid;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;
use DefectiveCode\QrCode\Encoder\Render\ModuleShape;

class InsetModule implements ModuleShape
{
    public function path(ModuleGrid $grid): Path
    {
        return new Path($grid->darkModules()->flatMap(fn (Module $module) => (new Path)->rectangle($module->x + 0.1, $module->y + 0.1, 0.8, 0.8)->operations())->all());
    }
}

Modules::register('inset', InsetModule::class);

$svg = QrCode::style('inset')->margin(4)->generate('https://defectivecode.com');
$png = QrCode::format('png')->style(new InsetModule)->margin(4)->generate('https://defectivecode.com');
```

Custom shapes have no [scan limit](#scan-limits), so test them with the scanners your users have.

GD throws `UnsupportedShape` for a subpath with fewer than three points, a lone hole, a hole drawn before its outline, a hole outside its outline's bounds, or a hole that overlaps another outline. A hole must also sit inside its outline's actual shape, which GD doesn't check, and outlines must not cross themselves. Use Imagick or libvips for such paths. GD's polygon fill draws sharp tips up to about 5% heavier than libvips, which doesn't affect scanning.

## Writing an eye shape

An `EyeShape` returns the frame (`outer()`) and the ball (`inner()`) of one 7 × 7 finder pattern. Draw a hole counter-clockwise:

```php
use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Encoder\Render\Eyes;
use DefectiveCode\QrCode\Encoder\Render\EyeShape;
use DefectiveCode\QrCode\Encoder\Render\SquareBall;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;
use DefectiveCode\QrCode\Encoder\Render\RoundedFrame;

class PortholeEye implements EyeShape
{
    public function outer(): Path
    {
        return (new Path)->rectangle(0, 0, 7, 7)->circle(3.5, 3.5, 2.5, clockwise: false);
    }

    public function inner(): Path
    {
        return (new Path)->circle(3.5, 3.5, 1.5);
    }
}

Eyes::register('porthole', PortholeEye::class);
Eyes::register('rounded-square', new Eye(new RoundedFrame, new SquareBall));

$svg = QrCode::eye('porthole')->margin(4)->generate('https://defectivecode.com');
```

`Eye` combines any `EyeFrame` (`SquareFrame`, `RoundedFrame`, `CircleFrame`) with any `EyeBall` (`SquareBall`, `RoundedBall`, `CircleBall`).

# Styling

`Style` holds the size, the margin, the module shape, the eye shape, the `Fill` and an optional logo:

```php
use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Encoder\Render\EyeFill;
use DefectiveCode\QrCode\Encoder\Render\Renderers;
use DefectiveCode\QrCode\Encoder\Render\CircleBall;
use DefectiveCode\QrCode\Encoder\Render\LeafModule;
use DefectiveCode\QrCode\Encoder\Render\RoundedFrame;

$matrix = Encoders::make()->encode('https://defectivecode.com', new EncodeOptions);

$style = new Style(
    size: 600,
    margin: 4,
    module: new LeafModule,
    eye: new Eye(new RoundedFrame, new CircleBall),
    fill: new Fill(
        foreground: Color::hex('#1e3a8a'),
        background: Color::hex('#f8fafc'),
        topLeft: new EyeFill(frame: Color::hex('#be123c'), ball: Color::hex('#0f172a')),
    ),
);

$svg = Renderers::for('svg')->render($matrix, $style);
```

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

A parameter outside its range throws `InvalidShape`. The newer shapes reject sizes below their floor, the smallest size that scanned. Scan counts are Apple Vision decodes of 18 renders at the floor and version 25: 400, 480 and 600 px on GD, Imagick and libvips, with two payloads.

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

## Eyes

`Style`'s `eye` draws the three finder patterns. `Eye` combines a frame and a ball, `CircleEye` is a square frame with a round ball, and `ModuleEye` draws the eyes in the module shape, which is what the builder does unless you call `eye()`. See [Writing an eye shape](#writing-an-eye-shape) for your own.

## Colours

`Fill` paints the code. `foreground` is a `Color` or a gradient, `background` a `Color`, and `eye`, `topLeft`, `topRight` and `bottomLeft` take an `EyeFill` with a `frame` and a `ball` paint for every eye or one of them. `Color` takes 0–255 channels and an alpha of 0–255, or `Color::hex()` with `#rgb`, `#rrggbb` or `#rrggbbaa`.

Every colour in the fill must be darker than the background, with a WCAG contrast of at least 3:1, or `Fill` throws `InsufficientContrast`, so light-on-dark codes can't be drawn. The reader still reads them and sets `inverted`.

## Gradients

`LinearGradient` takes its stops and an angle in degrees; `RadialGradient` takes its stops, a centre and a radius as fractions of the symbol. A stop is an offset from 0 to 1 and a colour, and offsets must ascend, or the gradient throws `InvalidGradient`:

```php
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Encoder\Render\Color;
use DefectiveCode\QrCode\Encoder\Render\Space;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\Render\BarsModule;
use DefectiveCode\QrCode\Encoder\Render\LinearGradient;
use DefectiveCode\QrCode\Encoder\Render\RadialGradient;

$stops = [new Stop(0, Color::hex('#1e40af')), new Stop(1, Color::hex('#7c3aed'))];

$diagonal = new Style(size: 600, fill: new Fill(new LinearGradient($stops, 45)));
$radial = new Style(size: 600, fill: new Fill(new RadialGradient($stops, radius: 0.7)));
$perBar = new Style(size: 600, module: new BarsModule, fill: new Fill(new LinearGradient($stops, 90, Space::Shape)));
```

`Space::Symbol`, the default, stretches the gradient across the whole code. `Space::Shape` repeats it inside every connected piece of ink.

# Scan limits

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

`BarsModule` uses the horizontal figure in both directions. Custom `ModuleShape`s have no limit. The `Halftone` [image style](#image-paint) has its own limit, version 16, and [logos](#logo) lower some shapes' limits further.

A [Swiss QR-bill](#payments) is the exception: its spec, not these limits, governs it, so bills up to version 25 at error correction M render whatever the shape.

Saturated solid colours, anything that isn't grey or blue, such as red, green, orange, magenta or purple, can fail iPhone scans at version 12 with error correction L or M, whatever their contrast, while v11 and v13 scan. Use Q or H, or a different version.

The limits come from Apple Vision decodes of SVG, libvips, Imagick and GD renders at 600 px, each read clean and blurred. Every shape was rendered at its default parameters in black, in a 4.5:1 blue, in linear and radial gradients and in every image style, at error correction L, M, Q and H. A shape's limit is the highest version at which every render decodes, bar two misses that didn't reproduce with other payloads, taking the lowest across levels. EPS was left out, because its 72 dpi preview isn't what gets scanned from print. ZXing reads well beyond these limits.

To render above a limit anyway, add `ignoreScanLimits: true` to the `Style`:

```php
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\Render\DotModule;

$dots = new Style(size: 600, module: new DotModule, ignoreScanLimits: true);
```

# Image paint

`ImagePaint` colours the code itself with a logo or picture, across the whole symbol. Use it as the `Fill` foreground:

```php
use DefectiveCode\QrCode\Encoder\Render\Fit;
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\Render\DotModule;
use DefectiveCode\QrCode\Encoder\Render\ImagePaint;
use DefectiveCode\QrCode\Encoder\Render\ImageStyle;

$bytes = file_get_contents('logo.png');

$texture = new Style(size: 600, module: new DotModule, fill: new Fill(ImagePaint::fromPath('logo.png', tint: true)));
$mosaic = new Style(size: 600, fill: new Fill(ImagePaint::fromBytes($bytes, ImageStyle::Mosaic, Fit::Contain, contrast: 7)));
$halftone = new Style(size: 600, fill: new Fill(ImagePaint::fromPath('photo.png', ImageStyle::Halftone)));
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

| Style                   | Look                                                                                                   | Scan guard                                                                                                                          | Shapes                                       |
| ----------------------- | ------------------------------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------- |
| `Texture`               | the image inside the dark modules, light modules in the background colour                              | every pixel darkened to `contrast` against the background, with a BT.601 luma gap of at least 90                                    | all                                          |
| `Texture`, `tint: true` | the image across the whole symbol                                                                      | light pixels lifted to luminance 0.75 or more, and dark pixels clamped against that floor                                           | all                                          |
| `Mosaic`, ± `tint`      | pixel art, one flat colour per module                                                                  | each module's average colour, clamped the same way                                                                                  | all                                          |
| `Halftone`              | screen print: the image around every module, with a pure black or background centre half a module wide | the tinted clamps on the image; up to version 16, and a higher version throws `ScanLimitExceeded` (see [Scan limits](#scan-limits)) | `SquareModule` only, else `UnsupportedShape` |

`Halftone` is always tinted. The paint never rejects an image for its colours: it clamps them. Its `colors()` is black, so `Fill` rejects a background that black can't reach 3:1 against. A render throws `InsufficientContrast` when black can't reach `contrast` against the background, or against the 0.75 floor when tinted.

Check image codes with the scanners your users have:

- From v20 up, saturated images that change hue, such as rainbows or bright brand colours side by side, can fail Apple Vision even though every pixel passes the guard. ZXing still reads them, and so does Vision once the render is greyscale. Keep these codes below v20, raise `contrast` (7 matched black on white at v25), or test them on an iPhone.
- With `ignoreScanLimits: true`, `DotModule` image codes failed Vision at v25 in every style on SVG, libvips, Imagick and GD, though the same code in black decodes. Up to its v16 [scan limit](#scan-limits), `DotModule` image codes decoded in every style.
- `contrast: 3` is only safe up to v10. At v25 it lost 20 points of clean Vision decodes, and 40 points of blurred ZXing decodes, against black on white.

Each engine fills the modules with the clamped texture. SVG embeds it as a base64 PNG in a `<pattern>`, using the SVG 2 `href`, so the file is no longer pure vector: a tinted v25 photo at 600 px is about 370 KB. libvips renders that SVG. EPS embeds the texture with `colorimage`.

Transparent areas of the image, `Fit::Contain`'s empty bands and the area outside a scaled image render as a plain QR: black dark modules and light modules in the background colour. `Fit::Cover` crops a wide or tall image, so a logo can lose its edges, while `Fit::Contain` keeps the whole image but shows those plain-QR bands. Square marks work best with either fit, so crop or pad a logo to a square first.

## Image input

Image paints, raster logos, `merge()` and [reading](#reading-codes) share one image loader, and treat every image as untrusted:

- Any raster image an installed engine reads is accepted, tried in the order libvips, Imagick, GD: PNG, JPEG, GIF, WebP, BMP, TIFF, AVIF, HEIF and HEIC, JPEG XL, JPEG 2000, ICO and CUR, PSD, PNM and PAM, QOI, DDS, Radiance HDR, OpenEXR, PCX and SGI, wherever the engine was built with that format. A TGA has no signature, so it loads only from a path ending in `.tga`.
- Vector and script formats throw `InvalidImage`: SVG, PDF, PostScript, EPS, AI, MVG, MSL and ImageMagick's `text:` and `url:` pseudo-formats. Imagick and GD only ever see bytes whose signature matches a raster format, decoded with that format's own coder, and libvips refuses its SVG, PDF and ImageMagick loaders.
- The header must claim 1 to 2,048 px on each side for a paint or logo, and up to 8,192 px for reading. This is checked before decoding, so an oversized image is never decoded. At 2,048 px the costliest image to decode, a 16-bit RGBA PNG, needs about 33 MB of PHP memory.
- `fromPath()` reads only local files of up to 16 MiB. A URL or stream wrapper, such as `ftp://` or `phar://`, throws `InvalidImage` without being opened, and no message echoes the path or the file's bytes. Keeping an untrusted path inside an allowed directory is still your job.
- An animated GIF or WebP uses its first frame. GD can't read an animated WebP, so without libvips or Imagick it throws `InvalidImage`.
- The engine hands GD a PNG, and GD fits it, so `ImagePaint` needs `ext-gd` even when libvips or Imagick decodes the image or renders the code.
- The image is fitted and placed on a 256 × 256 texture and stored as PNG bytes, so the paint is serializable.

# Logo

`Logo` centres a logo on the code. The modules under it are cleared, not drawn over, so the logo sits on the background colour and every module shape stops cleanly at its edge. Pass it as `Style`'s `logo`. Logos need `ErrorCorrection::High`:

```php
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Encoder\Render\Renderers;

$bytes = file_get_contents('logo.png');
$svg = file_get_contents('logo.svg');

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

## Logo limits

Each cleared module is an error the scanner has to correct, and only High leaves enough room. Below High, a logo render throws `ScanLimitExceeded`, an `UnsupportedShape`. At High, it throws `ScanLimitExceeded` in two cases:

- The knock-out damages too many codewords. Damage is counted per Reed–Solomon block, and no block may lose more codewords than it can correct. The message names the worst block and asks for a smaller `scale` or `padding`.
- The version is above the module shape's logo scan limit.

To render anyway, add `ignoreScanLimits: true` to the `Style`. It overrides every logo check except `InvalidLogo`, and it also lifts the module shape's [scan limit](#scan-limits):

```php
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Style;

$anyway = new Style(size: 600, logo: Logo::fromPath('logo.png', scale: 0.3), ignoreScanLimits: true);
```

The logo scan limits were measured at error correction H over 76,980 decoded renders, on every engine, with square, wide and SVG logos at `scale` 0.1–0.5. Filled shapes and bars keep their plain scan limit. Shapes that leave each module as separate ink lose a few versions with a logo, however little the logo damages:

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

On `SquareModule` at High with `padding: 1`, the largest `scale` the damage check allows, in 0.05 steps:

| Version         | 2    | 3    | 4    | 5    | 7    | 10   |
| --------------- | ---- | ---- | ---- | ---- | ---- | ---- |
| Largest `scale` | 0.20 | 0.20 | 0.30 | 0.35 | 0.35 | 0.40 |

A knock-out that reaches a finder pattern, its separator, a timing pattern, the format or version information or the dark module throws `InvalidLogo`, and `ignoreScanLimits` can't bypass it, because error correction can't restore those modules. Version 1 is too small for the default logo: it fits only `scale` up to 1/7 with `padding: 0`. A payload short enough for version 1 needs `new EncodeOptions(ErrorCorrection::High, version: 2)` or a smaller logo.

The logo checks its own input when it is created. The knock-out checks depend on the matrix, so they run when the code renders.

## Logos on the builder

`merge()` reads a path relative to `base_path()` in Laravel, or an absolute path with `$absolute`. `mergeString()` takes the image's bytes. The logo is `$percentage` of the output's width, margin included, and keeps its aspect ratio:

```php
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$merged = QrCode::format('png')->size(600)->margin(4)->merge('/public/logo.png', .25)->generate('https://defectivecode.com');
$stored = QrCode::size(600)->margin(4)->mergeString(file_get_contents('logo.png'))->generate('https://defectivecode.com');
```

With no error correction chosen, a logo encodes at High and the builder grows the version until the logo fits the [logo limits](#logo-limits). An explicit `errorCorrection()` is kept, so a logo below `H` throws `ScanLimitExceeded` unless the encoder could raise the level to High at the same version.

`merge()` also fetches `http` and `https` URLs through `ext-curl`, such as `merge('https://example.com/logo.png', .2, true)`. Pass `absolute: true` for a URL, or Laravel prefixes it with `base_path()`. Every address the host resolves to must be public, the connection goes to the address that was checked, redirects aren't followed, and the whole fetch must return a 2xx of at most 16 MiB within 5 seconds. The image then passes the same [checks](#image-input) as a local file.

## Raster and SVG logos

Raster logos from `fromPath()`, `fromBytes()`, `merge()` and `mergeString()` follow the [image input](#image-input) rules. The logo is scaled down to 1,024 px on its longest side, keeping its alpha, and stored as PNG bytes, so it is serializable. Unserializing checks it again.

SVG logos are trusted input:

- `fromSvg()` takes SVG markup. It rejects any DOCTYPE, so no ENTITY declaration gets through in any encoding, and reads the size without loading anything external, but it doesn't sanitise the SVG, so never pass user-uploaded SVG.
- The root must be `svg`, with a `viewBox` or a `width` and `height`. The logo is stored as UTF-8 with a `viewBox`, added from the size when missing, and without `width` and `height`, so it always scales to its box at its own aspect ratio. This needs `ext-simplexml` and `ext-dom`.
- SVG output embeds the logo as an `<image>` with a base64 data URI, `image/svg+xml` for SVG logos and `image/png` for raster ones. An SVG drawn as an image runs no scripts and loads nothing external, and its ids can't clash with the code's.
- GD, Imagick and EPS rasterise an SVG logo through libvips, at 1,024 px on its longest side. Without libvips they throw `UnsupportedPaint`, so use a raster logo there. The bundled [brand logos](#brand-logos) and the Swiss cross carry a PNG fallback, so they render everywhere.

Every engine stretches the logo into its box. GD, Imagick and libvips blend its alpha over the background. EPS has no transparency, so it flattens the logo onto the background and embeds it with `colorimage`, sampled at twice the box's size in points, up to 1,024 px.

# Formats

`Renderers::for()` writes SVG, PNG, JPEG, GIF, WebP, AVIF, TIFF, BMP and EPS. A format name uses the defaults, and a format object carries its own settings:

```php
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Encoder\Render\Renderers;
use DefectiveCode\QrCode\Encoder\Render\Formats\Jpeg;
use DefectiveCode\QrCode\Encoder\Render\Formats\WebP;

$matrix = Encoders::make()->encode('https://defectivecode.com', new EncodeOptions);
$style = new Style(size: 600);

$jpeg = Renderers::for('jpeg')->render($matrix, $style);
$print = Renderers::for(new Jpeg(quality: 85, dpi: 300))->render($matrix, $style);
$lossless = Renderers::for(new WebP)->render($matrix, $style);
$lossy = Renderers::for(new WebP(80))->render($matrix, $style);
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

## Engines

Each format renders on the first installed engine that can really write it: libvips, then Imagick, then GD. SVG and EPS are written by the package itself. libvips loads through `jcupitt/vips`, which needs `ffi.enable=1`. When no engine can write a format, `Renderers::for()` throws `UnsupportedFormat`.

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

`Renderers::engines()` lists the installed engines in that order. `Renderers::engine()` pins an engine for one format, `Renderers::register()` replaces a format's renderer, and an engine that can't write the format throws `UnsupportedFormat`:

```php
use DefectiveCode\QrCode\Encoder\Render\Renderers;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\ImageRenderer;
use DefectiveCode\QrCode\Encoder\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\VipsBackend;

$engines = Renderers::engines();

Renderers::engine('gif', new GdBackend);
Renderers::register('png', new ImageRenderer(new VipsBackend, new Png(compression: 9)));
```

## GD memory

GD draws at up to 2,048 px and scales to the requested size, so memory grows with the output image beyond that. A render peaks at about 55 MB at 2,000 px, 150 MB at 4,000 px and 840 MB at 10,000 px. Under PHP's default 128M `memory_limit`, GD renders `SquareModule` codes as GIF up to about 2,500 px, BMP up to about 3,200 px and other formats up to about 3,500 px, so raise the limit before rendering larger.

Other shapes lower that ceiling: at v40, a PNG fails at 3,000 px for `ConnectedDotsModule`, which still renders at 2,500 px, and at 3,300 px for `PlusModule`, `StarModule`, `VariedDotsModule` and `DotModule`. Render those shapes at high versions and large sizes with libvips or Imagick, or raise `memory_limit` in apps with a heavy baseline. Running out of memory is a fatal error, not an exception. These figures hold for PHP builds with bundled GD, such as the official Docker images; a system libgd does not count image memory against `memory_limit`.

## Metadata

Every file names its generator as "Generated by defectivecode/qrcode &lt;version&gt;" in its metadata, never in the symbol:

| Format     | Where                                                       |
| ---------- | ----------------------------------------------------------- |
| SVG        | a `<metadata>` element                                      |
| PNG        | a `tEXt` `Software` chunk                                   |
| JPEG, GIF  | a comment                                                   |
| EPS        | the `%%Creator` line                                        |
| WebP, AVIF | the EXIF `Software` field on libvips; none on Imagick or GD |
| TIFF       | the `ImageDescription` on libvips and Imagick               |
| BMP        | none                                                        |

Turn it off with `Config::use(Config::current()->with(metadata: false))`, `QRCODE_METADATA=0` or `'metadata' => false` in `config/qrcode.php`.

# Encoding

`Encoders::make()` returns the native encoder when the library loads and the PHP encoder otherwise; both return identical matrices. `EncodeOptions` sets everything about the symbol:

```php
use DefectiveCode\QrCode\Shared\Mode;
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Shared\ErrorCorrection;

$matrix = Encoders::make()->encode('https://defectivecode.com', new EncodeOptions(ErrorCorrection::Quartile));
$pinned = Encoders::make()->encode('HELLO WORLD', new EncodeOptions(ErrorCorrection::Low, Mode::Alphanumeric, version: 5));
$labelled = Encoders::make()->encode('Grüße', new EncodeOptions(eci: 26));
```

| Option                 | Default                   | Notes                                                                                 |
| ---------------------- | ------------------------- | ------------------------------------------------------------------------------------- |
| `errorCorrection`      | `ErrorCorrection::Medium` | `Low` recovers about 7% of the codewords, `Medium` 15%, `Quartile` 25% and `High` 30% |
| `mode`                 | `Mode::Auto`              | or one forced `Numeric`, `Alphanumeric`, `Byte` or `Kanji` segment                    |
| `version`              | the smallest that fits    | 1–40; too little room throws `DataTooLong`                                            |
| `mask`                 | the lowest penalty        | a `Mask` to force one                                                                 |
| `eci`                  | none                      | an ECI designator, such as 26 for UTF-8                                               |
| `boostErrorCorrection` | `true`                    | raises the level as far as the chosen version allows                                  |
| `kanji`                | `true`                    | see below                                                                             |
| `optimizeFor`          | `Config::current()`'s     | `Optimize::Size` or `Optimize::Speed`                                                 |

The builder's `errorCorrection()` maps `L`, `M`, `Q` and `H` to these levels, with L by default. Its `encoding()` converts the text from UTF-8 before encoding and labels it with the charset's ECI: `ISO-8859-1`, the default, needs none, and every other charset with an ECI designator adds it, such as 4 for `ISO-8859-2`, 23 for `CP1252` or 26 for `UTF-8`. Text the charset can't hold throws `InvalidData`. `SHIFT-JIS` text that is all Kanji encodes in Kanji mode without an ECI, while `SJIS` and `SHIFT_JIS` add ECI 20 and encode in Byte mode.

## Segments

`Mode::Auto` splits valid UTF-8 into the mix of Numeric, Alphanumeric, Byte and Kanji segments that takes the fewest bits, then picks the smallest version that holds them. The search runs again for versions 10–26 and 27–40 when the input doesn't fit below them, because the character-count fields widen there. The PHP and native encoders split every input the same way.

| Input                                     | Segments                                                          |
| ----------------------------------------- | ----------------------------------------------------------------- |
| Valid UTF-8, no ECI                       | the cheapest Numeric, Alphanumeric and Byte mix, Kanji if allowed |
| Valid UTF-8 with `eci: 26`                | the cheapest Numeric, Alphanumeric and Byte mix, never Kanji      |
| Any other ECI, or bytes that aren't UTF-8 | one Numeric, Alphanumeric or Byte segment for the whole input     |
| A forced `mode`                           | one segment in that mode                                          |
| `optimizeFor: Optimize::Speed`            | one Numeric, Alphanumeric or Byte segment for the whole input     |

`EncodeOptions` never adds an ECI itself, so Byte segments carry the input's bytes unlabelled. Pass `eci: 26` to label them as UTF-8.

## Kanji

`kanji` is on by default and never mixed. Kanji segments are used only when every non-ASCII character is a Shift JIS Kanji-mode character and the result is strictly smaller, with ASCII runs around them in Numeric, Alphanumeric or Byte. If any other non-ASCII character is present, the whole input stays UTF-8, so Kanji never sits beside non-ASCII Byte segments. `kanji` is ignored under an ECI or a forced mode, and `kanji: false` keeps every input UTF-8:

```php
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\EncodeOptions;

$mixed = Encoders::make()->encode('Tokyo Tower 東京タワー 333m', new EncodeOptions);
$utf8 = Encoders::make()->encode('漢字テスト', new EncodeOptions(kanji: false));
```

The iPhone camera, Google ML Kit, ZXing and zxing-cpp read pure Kanji-mode segments as Shift JIS. No reader has been shown to read Kanji beside non-ASCII UTF-8, which is why the two are never mixed. Some strict readers guess one charset for the whole symbol, so scan Japanese codes on the phones your users have, and turn Kanji off if one of them garbles it.

## Optimizing for speed

`Optimize::Size`, the default, runs the segment search. `Optimize::Speed` skips it and encodes the whole input in one segment: Numeric if every byte is a digit, Alphanumeric if every byte is in that set, and Byte otherwise. It is the fastest, and sometimes one version larger:

```php
use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\Encoder\EncodeOptions;

$fast = Encoders::make()->encode('Order 1234567890', new EncodeOptions(optimizeFor: Optimize::Speed));

Config::use(Config::current()->with(optimizeFor: Optimize::Speed));
```

`EncodeOptions` takes `optimizeFor` from `Config::current()` unless you pass it. Set it for the whole app with `QRCODE_OPTIMIZE_FOR=speed` or `'optimizeFor'` in `config/qrcode.php`.

# Reading codes

`Decoders::make()` reads QR codes from image bytes through the native library, or through the [PHP reader](#php-reader) when FFI is unavailable:

```php
use DefectiveCode\QrCode\Decoder\Decoders;

$code = Decoders::make()->read(file_get_contents('qrcode.png'));
$text = $code->text;
$type = $code->type;

$codes = Decoders::make()->readAll(file_get_contents('codes.png'));
$wifi = $codes->firstWhere('text', 'WIFI:T:WPA;S:Home;P:secret;;');
```

`read()` returns the first code it finds and throws `CodeNotFound` when there is none. `readAll()` returns a `Collection` of every code in the image, or an empty one. Each is a `DecodedCode`:

| Property          | Value                                                                                                                             |
| ----------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| `text`            | The content as UTF-8, with ECI and Kanji converted; on the native reader it ends at the first NUL, so use `bytes` for binary data |
| `bytes`           | The raw payload bytes                                                                                                             |
| `type`            | The [data type](#data-types) whose grammar parses `text`, or `null`                                                               |
| `contentType`     | `ContentType::Text`, `Binary`, `Mixed`, `Gs1`, `Iso15434` or `UnknownEci`                                                         |
| `hasEci`          | Whether the symbol carries an ECI designator                                                                                      |
| `corners`         | `Corners` with `topLeft`, `topRight`, `bottomRight` and `bottomLeft` `Point`s, in image pixels                                    |
| `version`         | 1 to 40                                                                                                                           |
| `errorCorrection` | An `ErrorCorrection`                                                                                                              |
| `mask`            | A `Mask`                                                                                                                          |
| `inverted`        | Whether the code is light on dark                                                                                                 |
| `mirrored`        | Whether the code is mirrored                                                                                                      |
| `rotation`        | The symbol's rotation in degrees                                                                                                  |
| `sequence`        | A `StructuredAppend` with `index`, `size` and `parity`, or `null` outside a structured-append sequence                            |

`type` tries every data type's parser: the specific built-ins first, then [your own types](#writing-a-data-type), then `BTC`, and `Url` last. Reading also recognises the `MATMSG:`, `SMTP:`, `SMSTO:`, `MMSTO:` and `BIZCARD:` forms other generators write, and returns them as `Email`, `SMS` and `MeCard`.

Only QR Model 2 is read: not Micro QR, rMQR or Model 1.

The reader is tested against the zxing-cpp sample images, every module shape and style this package renders, and a corpus of real-world photos of QR codes from Wikimedia Commons.

## Choosing a reader

`QRCODE_DECODER`, read into `Config::current()->decoder`, selects the reader: `auto` (default) uses the native library when FFI can load it and falls back to the PHP reader, `php` forces the PHP reader, and `native` throws `NativeLibraryUnavailable` when the library can't load. A library without the reader counts as unavailable and is downloaded again.

## Reading input

Reading follows the [image input](#image-input) rules, with a larger size cap:

- PNG, JPEG, GIF, WebP, TIFF and BMP decode inside the native library. Every other raster format an installed engine reads, such as HEIC, AVIF or JPEG XL, goes through the image loader and reaches the native library as PNG.
- The image may be at most 16 MiB and 8,192 px on each side, which fits a 48-megapixel phone photo. The size comes from the header and is checked before decoding.
- Native decoding runs outside PHP's `memory_limit`. At 8,192 px it peaks at about 385 MiB for an 8-bit RGBA PNG or a GIF, 320 MiB for a baseline JPEG, 450 MiB for a lossless WebP, 515 MiB for a TIFF and 580 MiB for a progressive JPEG, and at about 230 MiB for a 48-megapixel JPEG. An image that would decode to more than 288 MiB, such as a 16-bit RGBA image over 6,144 px square, throws `InvalidImage`.
- EXIF orientation is ignored. The reader tries every rotation, inverted codes and mirrored codes itself.

## PHP reader

Without FFI, `read()` and `readAll()` use a reader written in PHP. It returns the same `DecodedCode`, finds every code in the image, and reads inverted, mirrored, rotated and perspective-distorted codes, but it reads fewer photos than the native library and is slower. Install FFI for best results.

| Limit      | PHP reader                                                                                                                                                                                                                                                    |
| ---------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Input      | The same formats, byte and side limits as above, through the image loader. Without Imagick or FFI, GD decodes the whole image inside `memory_limit`, about 8 bytes a pixel or 5 for a JPEG, and throws `InvalidImage` when that does not fit in what is left. |
| Resolution | The image is read at 1,280 px on its long side, then at 640 px and at 2,560 px when nothing was found.                                                                                                                                                        |
| Memory     | With GD, a 12-megapixel JPEG peaks at 62 MB and a 12-megapixel PNG at 104 MB. Imagick and vips decode outside `memory_limit`, so the same JPEG peaks at 19 MB in PHP. An image that reaches the 2,560 px pass adds about 65 MB.                               |
| Text       | Kanji decodes as Shift_JIS and byte segments without an ECI are guessed as UTF-8, Shift_JIS or ISO-8859-1, as zxing-cpp does. ECIs map to the same character sets through mbstring and iconv.                                                                 |
| Correction | Version 1 at Low and Medium and version 2 at Low keep ISO 18004's misdecode protection, so they correct one codeword error fewer than the native reader.                                                                                                      |
| Parity     | Hanzi mode is not read. A character split across two byte segments is joined, text keeps NUL bytes, and an empty symbol reads as empty text; the native reader decodes per segment, stops at a NUL and finds no code.                                         |

# Captions and frames

The package draws the code only. Put a caption or frame around it in HTML, or compose it with an image tool.

## HTML and CSS

Wrap the component in a `<figure>`, and draw the frame with a border or padding outside the code's quiet zone:

```blade
<figure style="display: inline-block; padding: 16px; border: 4px solid #111827; border-radius: 16px; text-align: center">
    <x-qrcode data="https://defectivecode.com/menu" size="240" margin="4" role="img" aria-label="Menu QR code" />
    <figcaption style="margin-top: 8px; font: 600 18px sans-serif">Scan for the menu</figcaption>
</figure>
```

## Image tools

Render a PNG with a margin first, then add the caption and a white or coloured border with libvips or ImageMagick:

```sh
vips flatten qrcode.png flat.png --background 255
vips text caption.png "Scan for the menu" --width 400 --dpi 200 --align centre
vips invert caption.png caption-dark.png
vips join flat.png caption-dark.png captioned.png vertical --expand --align centre --background 255 --shim 16
vips embed captioned.png framed.png 24 24 $(( $(vipsheader -f width captioned.png) + 48 )) $(( $(vipsheader -f height captioned.png) + 48 )) --extend white

magick qrcode.png -background white -gravity south -splice 0x80 -font DejaVu-Sans-Bold -pointsize 36 -annotate +0+20 'Scan for the menu' -bordercolor '#111827' -border 12 framed.png
```

## Frame rules

- Keep `margin()` at 4 or more inside any frame, so the quiet zone stays clear.
- A caption's contrast doesn't affect scanning, but the frame must not touch the code.
- Scan the composed image, not just the code, before you print it.

# Security

- **SVG logos are trusted input.** `Logo::fromSvg()` rejects a DOCTYPE and loads nothing external, but it isn't a sanitiser, so never pass user-uploaded SVG. See [Raster and SVG logos](#raster-and-svg-logos).
- **Images are untrusted input.** Image paints, raster logos, `merge()` and `read()` share one loader. Raster formats only, with vector and script formats refused, dimensions checked before decoding (2,048 px for logos and paints, 8,192 px for reading), a 16 MiB byte cap and local files only, apart from `merge()` URLs. See [Image input](#image-input).
- **Remote logos.** `merge()` URLs must be `http` or `https`. Every address the host resolves to must be public, so private, loopback, link-local and reserved addresses are refused. Redirects aren't followed, and the fetch has a 5-second deadline, the 16 MiB cap and the local-file image checks.
- **Payloads are validated and escaped.** EPC, Swiss QR-bill, crypto, UPI and EMVCo fields are checked before encoding, Calendar text is escaped per RFC 5545, and Wi-Fi, e-mail and SMS fields are escaped.
- **Native binaries are pinned.** Every download of the native library, by the plugin, a script, `qrcode:download` or the first use, is checked against the SHA-256 pinned in the package for its version.
- **Old documentation.** The original simple-qrcode documentation domain is no longer controlled by its authors, so don't follow old links to it. This site and the [GitHub repository](https://github.com/DefectiveCode/qrcode) are the only sources.
- **Reporting.** See the [security policy](https://github.com/DefectiveCode/qrcode/blob/main/SECURITY.md) to report a vulnerability.

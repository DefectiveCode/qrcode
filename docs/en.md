# Introduction

Generate a QR code in PHP or Laravel, or [read one from a photo](#reading-codes). A code can hold a URL, a message or [instructions for a phone](#data-types), such as how to join a Wi-Fi network.

Start with a black-on-white SVG. It works without an image extension. For a ticket or an email, [save a PNG](#quick-start) instead.

Already using simple-qrcode 4.x? [Migrate your existing code](#migration-from-simple-qrcode).

# Installation

Use 64-bit PHP 8.5 or later with `ext-iconv` and `ext-mbstring`. Composer installs `illuminate/collections` 12 or 13. If you use Laravel, choose Laravel 12 or 13.

```sh
composer require 'defectivecode/qrcode:^1.0@beta'
```

That's enough to generate an SVG. For PNG, install GD, Imagick with ImageMagick 7, or libvips. See [Optional dependencies](#optional-dependencies) for other formats and [Native library](#native-library) for faster encoding and reading.

## Example

**In Laravel**, use the `QrCode` facade. Laravel registers it automatically.

```php
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$svg = QrCode::size(300)
    ->margin(4)
    ->generate('https://defectivecode.com');
```

**In plain PHP**, load Composer and create a `Generator`. This produces the same SVG.

```php
use DefectiveCode\QrCode\Generator;

require 'vendor/autoload.php';

$svg = (new Generator)
    ->size(300)
    ->margin(4)
    ->generate('https://defectivecode.com');

file_put_contents('link.svg', $svg);
```

Open `link.svg` in a browser and scan it. All three designs below open the same URL: `https://defectivecode.com`.

|               Plain               |            [Styled](#styling)            |         [With a logo](#logo)         |
| :-------------------------------: | :--------------------------------------: | :----------------------------------: |
| ![Black and white QR code][plain] | ![Blue leaves with a red corner][styled] | ![QR code with a centred logo][logo] |

The small cells that make up the code are **modules**. The three large corner markers are **eyes**. `size(300)` sets the width and height in pixels. `margin(4)` leaves a blank border four cells wide on each side, called the **quiet zone**. It helps a camera find the edges.

Compare [module shapes](#module-shapes), see what a phone reads from a [Wi-Fi code](#wi-fi), or [fix a scan limit error](#scan-limits).

[plain]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/plain.png
[styled]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/styled.png
[logo]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/with-logo.png

# Quick start

To save a PNG, choose the format **and** pass a filename to `generate()`. Changing the file extension alone doesn't change the format.

```php
use DefectiveCode\QrCode\Generator;

(new Generator)
    ->format('png')
    ->size(600)
    ->margin(4)
    ->color(30, 64, 175)
    ->generate('https://defectivecode.com', 'ticket.png');
```

This writes a blue, 600 × 600 px code to `ticket.png` and returns `null`. Omit the filename to get the image back. If Laravel's `HtmlString` is installed, cast the result to `(string)` to get the image bytes.

To check what the PNG contains, read the file back:

```php
use DefectiveCode\QrCode\Decoder\Decoders;

$code = Decoders::make()->read(file_get_contents('ticket.png'));

echo $code->text;
```

This prints `https://defectivecode.com`. See [Reading codes](#reading-codes) for photos with more than one code.

## Choose the output

The builder keeps the simple-qrcode defaults: a 100 px SVG with no margin, `ISO-8859-1` text and error correction `L`.

- `format('png')` selects a [file format](#formats). `size(300)` sets the output width in pixels. Use `margin(4)` for a standard quiet zone.
- `encoding('UTF-8')` supports names, emoji and other text outside `ISO-8859-1`. If the chosen character set can't represent the text, you get `InvalidData`.
- `errorCorrection('H')` adds spare data so a reader can recover more of a damaged code. The levels are `L`, `M`, `Q` and `H`, from least to most protection. The builder raises the level when it can do so without enlarging the grid.
- Leave `version()` unset to let the builder choose the grid and make room for a logo. To fix the grid size, pass a [version](#encoding) from 1 to 40. For Japanese text, see [`kanji()`](#kanji).

## Change the design

- `color(30, 64, 175)` sets the ink. `backgroundColor(255, 255, 255)` sets the background. Both take red, green and blue, then an optional opacity from 0 to 100.
- `gradient()` replaces `color()`. Pass the starting and ending RGB values, then `vertical`, `horizontal`, `diagonal`, `inverse_diagonal` or `radial`.
- `style('dot', 0.84)` draws dots. Pass a [shape name or object](#module-shapes). The second argument defaults to `0.5` and only affects `dot`, `round` and `rounded`.
- `eye('square')` keeps square corner markers even when you change the modules. You can also pass `circle`, a registered name or a shape object. Otherwise the eyes follow the modules.
- `eyeColor()` takes a corner number (0 top left, 1 top right, 2 bottom left), then RGB values for its frame and centre. The first colour paints the frame, even though the 4.x argument names start with `inner`.
- `merge()` adds a [logo from a file](#logos-on-the-builder). `mergeString()` takes image bytes. Both default to 20% of the output width.

If a design fails, check [scan limits](#scan-limits) and [colour contrast](#colours) before overriding a check.

## Without the builder

Use the lower-level API when you want to draw the same grid in several styles. Encode the text once, then pass the grid (`$matrix`) and a `Style` to each renderer. `Style` defaults to 300 px with a four-module margin.

```php
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Encoder\Render\Renderers;

$matrix = Encoders::make()->encode(
    'https://defectivecode.com',
    new EncodeOptions(ErrorCorrection::Quartile),
);

$svg = Renderers::for('svg')->render($matrix, new Style(size: 600));
```

# Migration from simple-qrcode

The 4.x builder keeps the same helper names and defaults. The package name, imports and some validation rules change. See the [Upgrade Guide](https://github.com/DefectiveCode/qrcode/blob/main/UPGRADE.md) for the full list.

1. Swap the package:

```sh
composer remove simplesoftwareio/simple-qrcode
composer require 'defectivecode/qrcode:^1.0@beta'
```

2. Update every import. The facade moved under `Laravel`. The `QrCode` alias still works, but the old class names don't:

```diff
-use SimpleSoftwareIO\QrCode\Generator;
-use SimpleSoftwareIO\QrCode\Facades\QrCode;
+use DefectiveCode\QrCode\Generator;
+use DefectiveCode\QrCode\Laravel\Facades\QrCode;
```

3. Replace `create()` with a constructor. The six original types (`BTC`, `Email`, `Geo`, `PhoneNumber`, `SMS` and `WiFi`) still take the same constructor arguments:

```diff
-$payload = (new BTC)->create(['1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa', 0.5]);
+$payload = new BTC('1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa', 0.5);
```

4. Replace `getWriter()`, `getRenderer()` and other BaconQrCode accessors with builder methods. For logos, replace `Image` and `ImageMerge` with `merge()` or `mergeString()`.

5. Check the payload and rendering changes in the Upgrade Guide. Several payloads are now escaped or validated, and `QrCode::BTC()` draws the Bitcoin logo unless you turn [brand logos](#brand-logos) off.

After the swap, 4.x code reads the same:

```php
use DefectiveCode\QrCode\DataTypes\BTC;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$svg = QrCode::size(250)->margin(4)->generate('Make me into a QR code!');
$wifi = QrCode::wiFi(['ssid' => 'Cafe', 'encryption' => 'WPA', 'password' => 'secret']);
$payload = (string) new BTC('1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa', 0.5);
```

# Optional dependencies

SVG and EPS don't need an image engine for plain codes. For a raster format such as PNG, install **one** compatible engine. Without one, the renderer throws `UnsupportedFormat`.

| Extension or library                                | Adds                                                                                                                   |
| --------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------- |
| `ext-ffi`                                           | the native encoder and the native reader                                                                               |
| libvips through `jcupitt/vips`                      | the first-choice engine for PNG, JPEG, GIF, WebP, TIFF and AVIF, and SVG logos on raster formats; needs `ffi.enable=1` |
| `ext-imagick`, built on ImageMagick 7               | PNG, JPEG, GIF, WebP, TIFF, BMP, and AVIF with a libheif AV1 encoder plugin                                            |
| `ext-gd`                                            | PNG, GIF and BMP, plus JPEG, WebP and AVIF when built with them; required by `ImagePaint`                              |
| `ext-dom`, `ext-simplexml`                          | SVG logos, including the bundled brand logos                                                                           |
| `illuminate/support`                                | the Laravel facade and the Blade component                                                                             |
| `symfony/http-client` and `symfony/http-foundation` | [`merge()`](#logos-from-a-url) from a URL                                                                              |

**Composer reports a conflict with `lib-imagick-imagemagick`.** Your `ext-imagick` uses ImageMagick 6. Upgrade to ImageMagick 7 and rebuild the extension, or remove the extension and use GD or libvips. Installing GD alone won't clear the conflict.

ImageMagick 6 draws translucent gradients incorrectly. Version 6.9.11 also loses AVIF transparency and 6.9.12 ignores WebP quality. If you bypass Composer's check, automatic selection skips that engine. Selecting it explicitly throws `UnsupportedFormat`.

## Native library

For faster encoding and better results on photos, install `ext-ffi` and the native library. It uses Rust to encode the same grid as PHP and [zxing-cpp](https://github.com/zxing-cpp/zxing-cpp) to read images. Without it, the [PHP reader](#php-reader) needs an image engine to open the file.

Add this script to your application's `composer.json`. If `post-autoload-dump` already exists, append the entry to that list:

```json
{
    "scripts": {
        "post-autoload-dump": ["DefectiveCode\\QrCode\\Shared\\Native\\PullBinary::current"]
    }
}
```

Run `composer dump-autoload` to download the library now. `composer install` and `composer update` also run the script. It verifies the release's SHA-256 checksum before saving the file to `vendor/defectivecode/qrcode/bin/`. A failed download or checksum stops the script. No download happens during a web request.

**Building on one machine and running on another?** `current` selects the machine running Composer. It stops the script if that platform isn't listed below. In that case, name the deployment platform explicitly or [build the library yourself](#other-platforms).

For example, if you build on a Mac and deploy to Alpine Linux on ARM64, add a second entry ending in `::linux-arm64-musl`. Use `::all` if you need all seven builds.

| Operating system | Architecture | Composer script                                                   |
| ---------------- | ------------ | ----------------------------------------------------------------- |
| All              | All          | `DefectiveCode\QrCode\Shared\Native\PullBinary::all`              |
| Darwin (macOS)   | arm64        | `DefectiveCode\QrCode\Shared\Native\PullBinary::darwin-arm64`     |
| Darwin (macOS)   | x64          | `DefectiveCode\QrCode\Shared\Native\PullBinary::darwin-x64`       |
| Linux (glibc)    | arm64        | `DefectiveCode\QrCode\Shared\Native\PullBinary::linux-arm64`      |
| Linux (glibc)    | x64          | `DefectiveCode\QrCode\Shared\Native\PullBinary::linux-x64`        |
| Linux (musl)     | arm64        | `DefectiveCode\QrCode\Shared\Native\PullBinary::linux-arm64-musl` |
| Linux (musl)     | x64          | `DefectiveCode\QrCode\Shared\Native\PullBinary::linux-x64-musl`   |
| Windows          | x64          | `DefectiveCode\QrCode\Shared\Native\PullBinary::windows-x64`      |

On Alpine, also install the C++ runtime with `apk add libstdc++`.

The native library links zxing-cpp (Apache-2.0), the zint and libzueci libraries it bundles (BSD-3-Clause), and the Rust image decoders and their dependencies. Their notices are in [NOTICE](https://github.com/DefectiveCode/qrcode/blob/main/NOTICE).

## FFI and preloading

FFI lets PHP call the native library. The default setting, `ffi.enable=preload`, allows those calls from the command line and from preloaded code. A successful command-line test doesn't tell you which encoder handles web requests.

For PHP-FPM, download the library **before** starting the server. To preload it once at startup, put these settings in your server's PHP configuration and adjust the path:

```ini
ffi.enable=preload
opcache.preload=/var/www/app/vendor/defectivecode/qrcode/preload.php
; only when PHP-FPM's master process runs as root:
opcache.preload_user=www-data
```

Restart PHP-FPM after each package update. Preloading reads `QRCODE_NATIVE_LIBRARY` at startup and skips a missing or unloadable file. A preloaded library takes precedence over the `library` setting.

Alternatively, `ffi.enable=1` allows FFI throughout PHP. Change this system setting in the server configuration.

Every library is checked against the package, preloaded or not. It must report the release the package pins, or the hash of the package's own C header. Anything else is ignored.

To see which encoder your application is using, run this where you generate codes:

```php
use DefectiveCode\QrCode\Encoder\Encoders;

echo Encoders::make()::class;
```

Look for `NativeEncoder`. With `auto`, PHP takes over if the library can't load. Set `QRCODE_ENCODER=native` to make that failure visible: you'll get `NativeLibraryUnavailable` or, if FFI rejects the library, `FFI\Exception`.

## Other platforms

Build the library yourself for an unlisted platform or a `dev-*` package version. Development versions don't accept release binaries.

1. Check out the same commit as the installed package.
2. Run `cargo build --release` in `native/` with Rust 1.99.0, CMake 3.16 or later and a C++20 compiler.
3. Set `QRCODE_NATIVE_LIBRARY` or `library` to the file in `native/target/release/`: `libqrcode.so`, `libqrcode.dylib` or `qrcode.dll`.

# Configuration

For most apps, the defaults work as they are. To use a specific encoder or reader, set `QRCODE_ENCODER` or `QRCODE_DECODER` to `auto`, `php` or `native`. With `auto`, PHP takes over if the native library can't load. With `native`, the same problem stops the operation.

In plain PHP, `Config::current()` reads the environment on its first call. Use `with()` to make a copy with different settings, then `Config::use()` to apply it. This example selects PHP and favours speed over a smaller code:

```php
use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\Encoder\EncoderDriver;

Config::use(Config::current()->with(encoder: EncoderDriver::Php, optimizeFor: Optimize::Speed));
```

| Setting             | Environment variable    | Default               | Controls                                                                                                                                                |
| ------------------- | ----------------------- | --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `encoder`           | `QRCODE_ENCODER`        | `EncoderDriver::Auto` | `auto` uses the native encoder when FFI can load it, else PHP; `php` forces PHP; `native` throws `NativeLibraryUnavailable` when the library can't load |
| `decoder`           | `QRCODE_DECODER`        | `DecoderDriver::Auto` | the same choice for the [reader](#reading-codes)                                                                                                        |
| `optimizeFor`       | `QRCODE_OPTIMIZE_FOR`   | `Optimize::Size`      | `size` searches for the smallest encoding; `speed` skips the search, see [Encoding](#encoding)                                                          |
| `kanji`             | `QRCODE_KANJI`          | `false`               | lets the builder use [Kanji mode](#kanji)                                                                                                               |
| `typeLogos`         | —                       | `true`                | [brand logos](#brand-logos) on payment types                                                                                                            |
| `typeLogoOverrides` | —                       | `[]`                  | a brand logo per type: `false`, an image path or a `Logo`                                                                                               |
| `dataTypes`         | —                       | `DataTypes::TYPES`    | data type names, see [Custom data types, modules and eyes](#custom-data-types-modules-and-eyes)                                                         |
| `modules`           | —                       | `Modules::BUILT_IN`   | module shape names                                                                                                                                      |
| `eyes`              | —                       | `Eyes::BUILT_IN`      | eye shape names                                                                                                                                         |
| `library`           | `QRCODE_NATIVE_LIBRARY` | `null`                | the path of the [native library](#native-library); a build in `native/target/release/` wins over `bin/`                                                 |

Use `1`, `true`, `0` or `false` for `QRCODE_KANJI`. The driver and optimisation names are case-insensitive. Leave a variable empty or unset to use its default.

An unknown environment value throws `ValueError`. Invalid configuration, such as an unknown logo key, an abstract data type or an uppercase shape name, throws `InvalidOptions`.

## Laravel configuration

Publish the config file to change the settings in Laravel:

```sh
php artisan vendor:publish --tag=qrcode-config
```

`config/qrcode.php` uses the keys in the table above. Laravel ignores unknown keys. To keep `config:cache` working, use class names for shapes and a path or `false` instead of a `Logo` object in `typeLogoOverrides`.

Package discovery loads `DefectiveCode\QrCode\Laravel\QrCodeServiceProvider` first. Register [custom types and shapes](#custom-data-types-modules-and-eyes) in your own service provider so they extend the loaded settings.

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

`<x-qrcode>` and `<x-qr-code>` render `data` as text. SVG renders inline; other formats render as an `<img>` with a data URI:

```blade
@use('DefectiveCode\QrCode\Encoder\Render\LeafModule')

<x-qrcode data="https://defectivecode.com" size="200" margin="4" class="w-32" />
<x-qrcode data="https://defectivecode.com" format="png" size="300" alt="Scan me" />
<x-qrcode data="https://defectivecode.com" color="#1e40af" :eye-color="[[0, 255, 0, 0]]" module="dot" :module-size="0.8" />
<x-qrcode data="https://defectivecode.com" module="classy-rounded" eye="circle" margin="4" />
<x-qrcode data="https://defectivecode.com" :module="new LeafModule(0.7)" merge="/public/logo.png" error-correction="H" />
```

Use `module` to change the shape of the cells. `style` sets the HTML style of the element.

- **Content and size:** `data`, `size`, `format` and `margin`.
- **Encoding:** `encoding`, `error-correction`, `version` and `kanji`.
- **Logo:** `merge`, `merge-percentage` and `merge-absolute`.
- `color` and `background-color` take `#rgb`, `#rrggbb`, `#rrggbbaa` or `[red, green, blue, alpha]`, whose alpha is the builder's 0–100.
- `eye-color` takes a list of `eyeColor()` argument lists, and `gradient` the seven `gradient()` arguments.
- `module` and `module-size` are the arguments of `style()`. `module` and `eye` take any registered name, including [your own](#custom-data-types-modules-and-eyes), or a shape object.

The component has no `mergeString()`, `ignoreScanLimits()` or data type methods, so use the facade for those. [`EPC` and `SwissQrBill`](#data-types) in particular can't be rendered correctly through the component.

Every other attribute, including `style`, `class` and `alt`, passes through to the `<svg>` or `<img>`. By default an inline SVG gets `role="img"` and `aria-label="QR code"`, and an `<img>` gets `alt="QR code"`. Browsers don't display `format="eps"` in an `<img>`, so serve EPS as a file instead.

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

The **payload** is the text a scanner reads. Use `generate()` for plain text or a URL. For an action such as joining Wi-Fi, let a data type put the fields in the order a phone expects.

**To get an image**, call the type by name on the builder or facade. Names are case-insensitive. Pass the same arguments you would give the type's constructor:

```php
use DefectiveCode\QrCode\DataTypes\Currency;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$wifi = QrCode::wiFi(['ssid' => 'Cafe', 'encryption' => 'WPA', 'password' => 'secret']);
$email = QrCode::email(address: 'ada@example.com', subject: 'Hello');
$crypto = QrCode::crypto(Currency::Ethereum, '0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed');
```

**To get the text**, create a data type and cast it to a string. Each setter returns a new copy. For fields that support validation, a bad value throws `InvalidPayload` as soon as you set it.

Here, `$email` holds the message, `$png` holds the image and `$text` is what a scanner sees:

```php
use DefectiveCode\QrCode\DataTypes\Email;
use DefectiveCode\QrCode\Decoder\Decoders;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$email = Email::to('ada@example.com')->subject('Hello')->body('See you at 6.');

$png = (string) QrCode::format('png')->size(300)->margin(4)->generate((string) $email);
$text = Decoders::make()->read($png)->text;
```

![Email to Ada with the subject Hello](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/email.png)

A mail app can open a draft with the subject **Hello** and the message **See you at 6.** The [reader](#reading-codes) gets this text from the PNG:

```text
mailto:ada@example.com?subject=Hello&body=See%20you%20at%206.
```

**For SEPA and Swiss QR-bills, call `EPC()` or `swissQrBill()` directly.** Passing a string to `generate()` loses the type's rules. For example, the text of a Swiss QR-bill doesn't include the required cross.

When you call a type by name, it can set its own character set, error correction, [brand logo](#brand-logos), required overlay and scan limits.

The type's character set takes precedence over `encoding()`. You can override its correction level with `errorCorrection()` unless it's a Swiss QR-bill. The type decides whether the encoder can raise that level.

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
| `oneTimePassword` | `OneTimePassword` | `OneTimePassword::totp($secret, $account)`, `::hotp(…, $counter)` | `otpauth://`                             |
| `wiFi`            | `WiFi`            | `WiFi::network($ssid)`                                            | `WIFI:`                                  |
| `EPC`             | `EPC`             | `EPC::payee($name, $iban)`                                        | a SEPA credit transfer                   |
| `swissQrBill`     | `SwissQrBill`     | `SwissQrBill::creditor($iban, $address, $reference)`              | a Swiss QR-bill                          |
| `upi`             | `Upi`             | `Upi::payee($address, $name)`                                     | `upi://pay`                              |
| `emvco`           | `Emvco`           | `Emvco::tags($tags)`                                              | an EMVCo merchant payload                |
| `pix`             | `Pix`             | `Pix::key($key, $name, $city)`                                    | an EMVCo Pix payload                     |
| `promptPay`       | `PromptPay`       | `PromptPay::account($account)`                                    | an EMVCo PromptPay payload               |
| `BTC`             | `BTC`             | `BTC::address($address)`                                          | `bitcoin:`, as 4.x wrote it              |
| `crypto`          | `Crypto`          | `Crypto::bitcoin($address)`, `::ethereum()`, …                    | a BIP-21, EIP-681, Monero or Solana URI  |
| `lightning`       | `Lightning`       | `Lightning::invoice($invoice)`                                    | `LIGHTNING:` or a BIP-321 `bitcoin:` URI |
| `ethereumToken`   | `EthereumToken`   | `EthereumToken::transfer($token, $recipient, $amount, $decimals)` | an ERC-20 transfer                       |

Every class lives in `DefectiveCode\QrCode\DataTypes`.

## Contacts, messages and links

The six 4.x types (`BTC`, `Email`, `Geo`, `PhoneNumber`, `SMS` and `WiFi`) keep their 4.x positional constructors.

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

$launch = Calendar::event('Launch party', new DateTimeImmutable('2027-03-02 18:00', new DateTimeZone('Europe/London')))
    ->end(new DateTimeImmutable('2027-03-02 21:00', new DateTimeZone('Europe/London')))
    ->location('The Old Library');

$event = QrCode::size(300)->margin(4)->generate((string) $launch);
$twoFactor = QrCode::size(300)->margin(4)->oneTimePassword('JBSWY3DPEHPK3PXP', 'ada@example.com', 'Defective Code');
$totp = (string) OneTimePassword::totp('JBSWY3DPEHPK3PXP', 'ada@example.com')->issuer('Defective Code')->digits(8);
$hotp = (string) OneTimePassword::hotp('JBSWY3DPEHPK3PXP', 'ada@example.com', 1);
```

Pass one of the strings above to `generate()`, for example `QrCode::format('png')->size(300)->margin(4)->generate($sms)`. The last column shows what the [reader](#reading-codes) returns.

| Input     |                                            QR&nbsp;code&nbsp;preview                                            | Decoded text                                         |
| --------- | :-------------------------------------------------------------------------------------------------------------: | ---------------------------------------------------- |
| `$phone`  |            ![Phone number](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/phone.png)            | `tel:+1-555-0100`                                    |
| `$sms`    |   ![Text message asking for a table](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/sms.png)    | `sms:+1-555-0100?body=Table%20for%20two%20at%207%3F` |
| `$place`  | ![Location on the Golden Gate Bridge](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/place.png) | `geo:37.822214,-122.481769`                          |
| `$link`   |   ![Link with a campaign parameter](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/link.png)    | `https://defectivecode.com?utm_source=poster`        |
| `$mecard` |  ![Ada Lovelace's contact details](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/mecard.png)   | `MECARD:N:Lovelace,Ada;TEL:+44 20 7946 0000;;`       |

What each one writes and checks:

- `Email` rejects an invalid address, percent-encodes the address, subject and body, and writes body line breaks as CRLF.
- `PhoneNumber` doesn't validate the number. Spaces become hyphens and `#` is escaped.
- `SMS` doesn't validate the number. It writes `sms:<number>?body=…` (RFC 5724) with both percent-encoded.
- `Geo` takes plain decimals, a latitude within ±90 and a longitude within ±180, with an optional altitude and uncertainty.
- `Url` takes only `http` and `https`.
- `VCard` and `MeCard` escape their text and reject a line break in the URL. vCard lines are folded and end in CRLF. MeCard's `ORG` and `TITLE` are extensions that not every reader keeps.
- `Calendar` takes any `DateTimeInterface`, writes it in UTC and requires the end to be after the start. Its `UID` and `DTSTAMP` are derived from the event, so the same event always gives the same payload. Reading recognises only UTC times.
- `OneTimePassword` takes an uppercase Base32 secret, an issuer and account without colons, `SHA1`, `SHA256` or `SHA512`, 6 or 8 digits and a positive period. It writes `otpauth://totp`, which authenticator apps scan on a two-factor setup screen; `hotp()` takes a counter instead.

## Wi-Fi

Pass the network name and password as you would type them on a phone. `WiFi` escapes `\ ; , : "` for you. For a hidden network, set `'hidden' => true` on the builder or call `hidden()` on the data type.

```php
use DefectiveCode\QrCode\DataTypes\WiFi;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$cafe = (string) QrCode::format('png')->size(300)->margin(4)->wiFi([
    'ssid' => 'Cafe',
    'encryption' => 'WPA',
    'password' => 'secret',
    'hidden' => true,
]);

$office = (string) WiFi::network('Corp')
    ->password('secret')
    ->enterprise('PEAP', 'ada', 'anonymous', 'MSCHAPV2');

$home = (string) WiFi::network('Home')
    ->encryption('SAE')
    ->password('secret')
    ->transitionDisable(1);
```

![Wi-Fi code for the hidden Cafe network](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/wifi.png)

`$cafe` reads back as `WIFI:T:WPA;S:Cafe;P:secret;H:true;;`. The `H:true` field marks the network as hidden.

Besides WPA and WEP, you can use WPA2-Enterprise (`E:`, `A:`, `I:`, `PH2:`) or WPA3 (`T:SAE`). For Enterprise, supply an identity with an EAP method. For WPA3, `transitionDisable` is a bitmap from 0 to 15 written as `R:`. An empty configuration writes `WIFI:;`.

## Payments

Use a named builder method for SEPA and Swiss payments. For UPI, Pix, PromptPay and other EMVCo payments, the examples below build the payment text. Pass that text to `generate()` to create the image.

```php
use DefectiveCode\QrCode\DataTypes\Pix;
use DefectiveCode\QrCode\DataTypes\Upi;
use DefectiveCode\QrCode\DataTypes\Emvco;
use DefectiveCode\QrCode\DataTypes\Address;
use DefectiveCode\QrCode\DataTypes\PromptPay;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$sepa = QrCode::size(300)->margin(4)->EPC(
    'Müller GmbH',
    'DE71110220330123456789',
    amount: '12.30',
    text: 'Invoice 117',
);

$creditor = new Address('Robert Schneider AG', 'Rue du Lac', '1268', '2501', 'Biel', 'CH');
$debtor = new Address('Pia-Maria Rutschmann-Schnyder', 'Grosse Marktgasse', '28', '9400', 'Rorschach', 'CH');
$bill = QrCode::size(400)->margin(4)->swissQrBill(
    'CH4431999123000889012',
    $creditor,
    amount: '1949.75',
    debtor: $debtor,
    reference: '210000000003139471430009017',
    message: 'Order 117',
);

$upi = (string) Upi::payee('shop@okaxis', 'Corner Shop')->amount('249.00')->note('Order 117');
$merchant = (string) Emvco::tags([
    '00' => '01',
    '01' => '11',
    26 => ['00' => 'A0000006150001', '01' => '000000', '02' => '12345678'],
    52 => '0000',
    53 => '458',
    58 => 'MY',
    59 => 'Merchant',
    60 => 'Kuantan',
]);
$pix = (string) Pix::key('fulano@example.com', 'Fulano de Tal', 'BRASILIA')->amount('10.50')->txid('Pedido123');
$promptPay = (string) PromptPay::account('0801234567')->amount('150.00');
```

### SEPA credit transfers

For `EPC` (EPC069-12, version 002), supply either an `RF` creditor reference or free text. You can't use both. `EPC()` uses UTF-8 and keeps error correction at `M` unless you explicitly select another level.

The writer checks the IBAN checksum, BIC, amount (0.01–999,999,999.99), purpose code, reference and field lengths. The whole payload must fit in 331 bytes.

### Swiss QR-bills

`swissQrBill()` draws the required Swiss cross, fixes error correction at `M` and skips the usual [scan limits](#scan-limits). Adding your own logo with `merge()` throws `InvalidLogo`.

- Use a Swiss or Liechtenstein IBAN and an amount in CHF or EUR. A QR-IBAN requires a QR reference. For other IBANs, use an ISO 11649 reference or omit it.
- The writer checks the amount, addresses and permitted characters. The message and bill information share a 140-character limit. The whole payload must fit in 997 bytes.
- You control the print layout. Use black squares on white, a four-module margin, version 25 or below and the physical size required by the Swiss guidelines.

### UPI and merchant payments

- `Upi` takes a UPI address and payee name. Use INR for the amount and four digits for the merchant category code.
- `Emvco` builds a merchant-presented code and appends the CRC-16 checksum. Start with tag `00` set to `01`. Use printable ASCII and keep the payload within 512 characters.
- `Pix` is an EMVCo preset. Use a valid CPF or CNPJ, an E.164 phone number starting with `+`, a lowercase email address or a lowercase random key.
- `PromptPay` is another preset. It accepts a 10-digit mobile number or a 13-digit national or tax ID. It doesn't verify the ID's check digit.

Amounts are passed as strings or numbers and never written in exponent notation.

## Crypto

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

Use `Crypto` for address and amount validation. Invalid values throw `InvalidPayload`. The `BTC` class keeps the 4.x behaviour and checks neither field.

### Address checks

- Bitcoin, Litecoin, Dogecoin and Bitcoin Cash use Base58Check, Bech32 or CashAddr as appropriate. Monero has its own checksum.
- Ethereum, Polygon, BNB Smart Chain, Arbitrum, Optimism, Base and Avalanche use EIP-55 for mixed-case addresses. All-lowercase or all-uppercase addresses have no checksum to verify.
- Solana addresses have no checksum. The writer checks that the decoded address is 32 bytes long.

An EVM payment always includes the chain ID, for example `@1` for Ethereum. Calling `label()` or `message()` on these chains throws `InvalidPayload`.

### Lightning invoices

`Lightning` checks the BOLT11 invoice structure, not its signature. It writes `LIGHTNING:` followed by the uppercase invoice.

For wallets that can only pay on chain, add a fallback address to a mainnet (`lnbc`) invoice. The result is a BIP-321 URI: `bitcoin:<fallback>?amount=…&lightning=<invoice>`.

The writer includes `amount` when the invoice sets a price. The reader accepts a missing amount but rejects a conflicting one. LNURL and `bitcoin:?lightning=` without an address aren't supported.

### ERC-20 tokens

`EthereumToken` writes an ERC-20 transfer. It takes the token's decimals from you, since the package never looks a token up, and `chain()` takes the EVM `Currency` the token lives on, Ethereum by default.

## Brand logos

When you call `BTC`, `Crypto` or `Lightning` by name, the builder adds the matching logo if one is available. It uses High error correction. Your own `merge()` replaces the brand logo.

**Missing a brand logo?** Choosing a level below High turns it off. The builder also retries without the brand if it would cover a required pattern, exceed the code's capacity or break a [scan limit](#scan-limits). The Swiss cross is mandatory and is never dropped.

| Logo         | Licence                            | Used by                    |
| ------------ | ---------------------------------- | -------------------------- |
| Bitcoin      | public domain                      | `BTC`, `Crypto::bitcoin()` |
| Lightning    | MIT; a generic lightning bolt      | `Lightning`                |
| Ethereum     | CC BY 4.0                          | `Crypto::ethereum()`       |
| Monero       | CC BY-SA 4.0                       | `Crypto::monero()`         |
| Bitcoin Cash | display grant from bitcoincash.org | `Crypto::bitcoinCash()`    |
| Dogecoin     | MIT                                | `Crypto::dogecoin()`       |

Each ships as SVG and as a PNG fallback, so raster and EPS output works without libvips; SVG output embeds the SVG. The source, licence and terms of every file are in [`resources/logos/LICENSES.md`](https://github.com/DefectiveCode/qrcode/blob/main/resources/logos/LICENSES.md). No logo implies endorsement by its owner.

Set `typeLogos: false` to turn off brand logos. To change just one, set its `typeLogoOverrides` entry to `false`, an image path or a `Logo` object.

Use lowercase type names (`btc`, `lightning`, `ethereumtoken`). For `Crypto`, add the currency after a dot, for example `crypto.ethereum`, `crypto.bnb` or `crypto.bitcoincash`. An unknown key throws `InvalidOptions`.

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

Give a design a name to reuse it. Here, `soft-leaf` sets the shape of the cells and `soft` sets the corner markers.

Call `Modules::register()`, `Eyes::register()` or `DataTypes::register()` when the app starts. They store names in lowercase and replace any existing entry with the same name. In long-running processes such as Laravel Octane, those changes carry over to later requests.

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

The names then work in `style()`, `eye()`, a type call such as `QrCode::myType(...)`, and the Blade component's `module` and `eye` attributes. The built-in module names are listed under [Module shapes](#module-shapes); the eye names are `square` and `circle`.

In Laravel, register them in your app's service providers, or list them in `config/qrcode.php`, extending the built-ins, with class names rather than objects:

```php
use App\QrCode\Voucher;
use App\QrCode\ChamferedEye;
use App\QrCode\ChamferedModule;
use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Encoder\Render\Eyes;
use DefectiveCode\QrCode\Encoder\Render\Modules;

return [
    'dataTypes' => [...DataTypes::TYPES, 'voucher' => Voucher::class],
    'modules' => [...Modules::BUILT_IN, 'chamfered' => ChamferedModule::class],
    'eyes' => [...Eyes::BUILT_IN, 'chamfered' => ChamferedEye::class],
];
```

## Writing a data type

Extend `DefectiveCode\QrCode\DataTypes\DataType` with a readonly class. Write the text in `__toString()` and read it back in `parse()`. Make both accept the same values so the reader recognises every code you generate.

Pick a name that starts with a letter and contains only lowercase letters and digits. It can't match a builder method. The reader tries specific built-in types first, then your types, then `BTC` and finally `Url`.

```php
namespace App\QrCode;

use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\DataTypes\DataType;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

readonly class Voucher extends DataType
{
    public function __construct(public string $code)
    {
        if (preg_match('/^[A-Z0-9]{4,12}$/D', $code) !== 1) {
            throw new InvalidPayload("The voucher code {$code} must be 4 to 12 capital letters or digits.");
        }
    }

    public static function parse(string $payload): ?static
    {
        return preg_match('/^VOUCHER:([A-Z0-9]{4,12})$/D', $payload, $match) === 1 ? new static($match[1]) : null;
    }

    public function __toString(): string
    {
        return "VOUCHER:{$this->code}";
    }
}

DataTypes::register('voucher', Voucher::class);

$svg = QrCode::margin(4)->voucher('SPRING27');
$voucher = DataTypes::detect('VOUCHER:SPRING27');
```

`parse()` returns `null` for anything that isn't your payload; it shouldn't throw, because reading a code calls it on every scanned text. A data type can also override the static methods `encoding()`, `errorCorrection()`, `boostErrorCorrection()`, `overlay()` and `ignoreScanLimits()`, and the `logo()` method.

## Writing a module shape

A `ModuleShape` returns one `Path` for the dark modules, in module units, with each module at its `x` and `y`. The finder patterns are drawn by the eye shape, so the grid leaves them out. `$grid->cells()` builds a path from one shape per dark module:

```php
namespace App\QrCode;

use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Encoder\Render\Module;
use DefectiveCode\QrCode\Encoder\Render\Modules;
use DefectiveCode\QrCode\Encoder\Render\ModuleGrid;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;
use DefectiveCode\QrCode\Encoder\Render\ModuleShape;

class ChamferedModule implements ModuleShape
{
    public function path(ModuleGrid $grid): Path
    {
        return $grid->cells(fn (Module $module) => $this->chamfered($module->x, $module->y));
    }

    protected function chamfered(float $x, float $y): Path
    {
        return (new Path)->polygon([
            [$x + 0.2, $y], [$x + 0.8, $y], [$x + 1, $y + 0.2], [$x + 1, $y + 0.8],
            [$x + 0.8, $y + 1], [$x + 0.2, $y + 1], [$x, $y + 0.8], [$x, $y + 0.2],
        ]);
    }
}

Modules::register('chamfered', ChamferedModule::class);

$svg = QrCode::size(300)->style('chamfered')->eye('square')->margin(4)->generate('https://defectivecode.com');
$png = QrCode::format('png')->size(300)->style(new ChamferedModule)->eye('square')->margin(4)->generate('https://defectivecode.com');
```

![QR code with clipped corners on the modules and square eyes](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/chamfered.png)

Both calls cut the corners off each module. `eye('square')` keeps the three finder patterns intact. The code reads `https://defectivecode.com`.

Custom shapes have no [scan limit](#scan-limits), so test them with the scanners your users have.

GD throws `UnsupportedShape` for a subpath with fewer than three points, a lone hole, a hole drawn before its outline, a hole outside its outline's bounds, or a hole that overlaps another outline. A hole must also sit inside its outline's actual shape, which GD doesn't check, and outlines must not cross themselves. Use Imagick or libvips for such paths.

## Writing an eye shape

An `EyeShape` returns the frame (`outer()`) and the ball (`inner()`) of one 7 × 7 finder pattern. Draw a hole counter-clockwise. A custom shape can combine its own geometry with a built-in part:

```php
namespace App\QrCode;

use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\Encoder\Render\Path;
use DefectiveCode\QrCode\Encoder\Render\Eyes;
use DefectiveCode\QrCode\Encoder\Render\EyeShape;
use DefectiveCode\QrCode\Encoder\Render\SquareBall;
use DefectiveCode\QrCode\Encoder\Render\RoundedBall;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;
use DefectiveCode\QrCode\Encoder\Render\RoundedFrame;

class ChamferedEye implements EyeShape
{
    public function outer(): Path
    {
        return (new Path)
            ->polygon([[1, 0], [6, 0], [7, 1], [7, 6], [6, 7], [1, 7], [0, 6], [0, 1]])
            ->rectangle(1, 1, 5, 5, clockwise: false);
    }

    public function inner(): Path
    {
        return (new RoundedBall(0.5))->path();
    }
}

Eyes::register('chamfered', ChamferedEye::class);
Eyes::register('rounded-square', new Eye(new RoundedFrame, new SquareBall));

$svg = QrCode::size(300)->eye('chamfered')->margin(4)->generate('https://defectivecode.com');
```

![QR code with chamfered frames and rounded centres](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/chamfered-eye.png)

`Eye` combines any `EyeFrame` (`SquareFrame`, `RoundedFrame`, `CircleFrame`) with any `EyeBall` (`SquareBall`, `RoundedBall`, `CircleBall`).

# Styling

To change just the colour or shape, use the [builder](#quick-start). For finer control, pass a `Style` to the renderer. This example draws blue leaves, rounds the corner markers and gives just the top-left marker a red frame:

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

![Leaf modules with rounded frames, circular centres and a red top-left frame][styled]

The red frame comes from `topLeft`. The other two frames use the blue foreground. This code and the style comparisons below all encode `https://defectivecode.com`.

## Module shapes

`Style`'s `module` controls how each dark cell is drawn. Some shapes, like dots, stand alone. Others, like bars, join neighbouring cells. Every shape renders on SVG, libvips, Imagick, GD and EPS:

```php
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\Render\Direction;
use DefectiveCode\QrCode\Encoder\Render\BarsModule;
use DefectiveCode\QrCode\Encoder\Render\StarModule;

$bars = new Style(size: 600, module: new BarsModule(Direction::Vertical));
$stars = new Style(size: 600, module: new StarModule(inner: 0.8));
```

Each close-up shows the same five-by-five patch of the code beside it. The previews use square eyes and the class defaults, with a second row for vertical bars. Scan any row to get `https://defectivecode.com`.

To match a preview on the builder, pass the module object to `style()` and call `eye('square')`:

```php
use DefectiveCode\QrCode\Generator;
use DefectiveCode\QrCode\Encoder\Render\RoundedModule;

$png = (new Generator)->format('png')->size(198)->margin(4)
    ->style(new RoundedModule)->eye('square')->generate('https://defectivecode.com');
```

By name, `style('dot')` uses a smaller dot (0.5) and `style('round')` or `style('rounded')` uses a smaller radius (0.25). Use `style('dot', 0.84)` or `style(new RoundedModule)` for the sizes shown here.

| Name               |                           Close-up                           |      QR&nbsp;code&nbsp;preview       | Class                 | Parameters (default)                                                            |
| ------------------ | :----------------------------------------------------------: | :----------------------------------: | --------------------- | ------------------------------------------------------------------------------- |
| `square`           |               ![Solid squares][square-detail]                |         ![Square QR][square]         | `SquareModule`        | none                                                                            |
| `dot`              |               ![Separate circles][dot-detail]                |            ![Dot QR][dot]            | `DotModule`           | `size` above 0 to 1 (0.84)                                                      |
| `round`, `rounded` |     ![Joined cells with rounded corners][rounded-detail]     |        ![Rounded QR][rounded]        | `RoundedModule`       | `radius` above 0 to 0.5 (0.5)                                                   |
| `leaf`             |               ![Leaf-shaped ends][leaf-detail]               |           ![Leaf QR][leaf]           | `LeafModule`          | `radius` 0.5–1 (1.0); a larger radius rounds more and scans less easily         |
| `classy`           |          ![Opposite corners rounded][classy-detail]          |         ![Classy QR][classy]         | `ClassyModule`        | `radius` above 0 to 0.5 (0.5)                                                   |
| `classy-rounded`   | ![Softer corners on the classy shape][classy-rounded-detail] | ![Classy rounded QR][classy-rounded] | `ClassyRoundedModule` | `radius` above 0 to 0.5 (0.5), `soft` 0–0.5 (0.15)                              |
| `bars`             |               ![Horizontal bars][bars-detail]                |      ![Horizontal bar QR][bars]      | `BarsModule`          | `direction` (`Direction::Horizontal`), `width` 0.84–1 (0.9)                     |
| `bars`             |              ![Vertical bars][vertical-detail]               |     ![Vertical bar QR][vertical]     | `BarsModule`          | `Direction::Vertical` as in `$bars` above, same `width` range                   |
| `connected-dots`   |   ![Circles linked by thin bridges][connected-dots-detail]   | ![Connected dot QR][connected-dots]  | `ConnectedDotsModule` | `size` 0.7–1 (0.8), `bridge` 0.2 to `size` (0.3)                                |
| `diamond`          |                 ![Diamonds][diamond-detail]                  |        ![Diamond QR][diamond]        | `DiamondModule`       | `size` above 0 to 1 (0.9)                                                       |
| `gapped-square`    |   ![Squares with space between them][gapped-square-detail]   |  ![Gapped square QR][gapped-square]  | `GappedSquareModule`  | `size` 0.7–1 (0.8)                                                              |
| `heart`            |                   ![Hearts][heart-detail]                    |          ![Heart QR][heart]          | `HeartModule`         | `size` 0.9–1 (0.95)                                                             |
| `hexagon`          |                 ![Hexagons][hexagon-detail]                  |        ![Hexagon QR][hexagon]        | `HexagonModule`       | `size` 0.9–1 (0.95)                                                             |
| `plus`             |                  ![Plus signs][plus-detail]                  |           ![Plus QR][plus]           | `PlusModule`          | `size` 0.9–1 (1.0), `arm` 1/3 to below 1 (1/3)                                  |
| `squircle`         |    ![Separate squares with curved sides][squircle-detail]    |       ![Squircle QR][squircle]       | `SquircleModule`      | `size` 0.8–1 (0.9)                                                              |
| `star`             |                    ![Stars][star-detail]                     |           ![Star QR][star]           | `StarModule`          | `inner` 0.7 to below 1 (0.7); above about 0.81 the star loses its notches       |
| `triangle`         |                ![Triangles][triangle-detail]                 |       ![Triangle QR][triangle]       | `TriangleModule`      | `size` 0.9–1 (1.0)                                                              |
| `varied-dots`      |      ![Circles of different sizes][varied-dots-detail]       |    ![Varied dot QR][varied-dots]     | `VariedDotsModule`    | `seed` (0), `min` 0.6–1 (0.6), `max` `min`–1 (1.0); their average at least 0.75 |

[square]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/square.png
[square-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/square-detail.png
[dot]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/dot.png
[dot-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/dot-detail.png
[rounded]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/rounded.png
[rounded-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/rounded-detail.png
[leaf]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/leaf.png
[leaf-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/leaf-detail.png
[classy]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/classy.png
[classy-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/classy-detail.png
[classy-rounded]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/classy-rounded.png
[classy-rounded-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/classy-rounded-detail.png
[bars]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/bars.png
[bars-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/bars-detail.png
[vertical]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/vertical.png
[vertical-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/vertical-detail.png
[connected-dots]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/connected-dots.png
[connected-dots-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/connected-dots-detail.png
[diamond]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/diamond.png
[diamond-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/diamond-detail.png
[gapped-square]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/gapped-square.png
[gapped-square-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/gapped-square-detail.png
[heart]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/heart.png
[heart-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/heart-detail.png
[hexagon]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/hexagon.png
[hexagon-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/hexagon-detail.png
[plus]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/plus.png
[plus-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/plus-detail.png
[squircle]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/squircle.png
[squircle-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/squircle-detail.png
[star]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/star.png
[star-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/star-detail.png
[triangle]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/triangle.png
[triangle-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/triangle-detail.png
[varied-dots]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/varied-dots.png
[varied-dots-detail]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/varied-dots-detail.png

A parameter outside its range throws `InvalidShape`. The lower ends of the ranges are the smallest sizes that still scanned. "Above 0" and "below 1" are exclusive bounds.

The second argument to `style()` sets the dot size or twice the corner radius. It must be below `1`. For a full-size dot, use `style(new DotModule(1.0))` instead of `style('dot', 1)`. Other names use their class defaults, and a shape object uses its own parameters.

Test the final design on the phones your users have. Separate shapes such as dots become harder to scan as the grid gets denser. For [versions](#scan-limits) 25 and above, render at 400 px or more.

## Eyes

The three large corner markers help a scanner locate and orient the code. Each has an outer **frame** and a solid centre (the **ball**).

The builder uses the module shape for the markers (`ModuleEye`). If a dotted design is hard to scan, try `eye('square')` to keep the dots but make the corners easier to recognise. `eye('circle')` uses a square frame with a round centre. You can also [combine your own frame and centre](#writing-an-eye-shape).

With `style('leaf')`, look at the three corners:

|          `eye('square')`           |                                                  `eye('circle')`                                                   |                                                    No&nbsp;`eye()`&nbsp;call                                                    |
| :--------------------------------: | :----------------------------------------------------------------------------------------------------------------: | :-----------------------------------------------------------------------------------------------------------------------------: |
| ![Square frames and centres][leaf] | ![Square frames with round centres](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/circle-eye.png) | ![Leaf-shaped corners on the frames and centres](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/module-eye.png) |

## Colours

Start with dark ink on a light background. If you get `InsufficientContrast`, darken the ink or lighten the background. By default, every ink colour, including the eyes and gradient stops, must be darker than the background and reach a WCAG contrast ratio of at least 3:1.

With `Fill`, choose the colours by part:

- `foreground` takes a `Color`, a gradient or an [image](#image-paint). `background` takes a `Color`.
- `eye` sets the `EyeFill` for all three corners. Override one with `topLeft`, `topRight` or `bottomLeft`. Each `EyeFill` can set a separate `frame` and `ball`.
- `Color::hex()` accepts `#rgb`, `#rrggbb` or `#rrggbbaa`. `new Color()` uses 0–255 for all four channels, including opacity. The builder uses 0–100 for opacity.

To reproduce an existing light-on-dark code, you can turn off the contrast check on `Fill`. Test the result on your target devices. The reader marks light-on-dark codes as `inverted`.

```php
use DefectiveCode\QrCode\Encoder\Render\Fill;
use DefectiveCode\QrCode\Encoder\Render\Color;

$inverted = new Fill(
    foreground: Color::white(),
    background: Color::black(),
    checkContrast: false,
);
```

Pass `$inverted` as the `fill` of a `Style`. This setting only affects contrast. The builder's `ignoreScanLimits()` controls a different set of checks.

## Gradients

A **stop** places a colour along a gradient. Here, blue starts at `0` and violet ends at `1`. Use at least two stops in ascending order or you'll get `InvalidGradient`.

`LinearGradient` takes an angle in degrees. `RadialGradient` takes `centreX`, `centreY` and `radius` as fractions of the box. All three default to `0.5`.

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

|                                                    `$diagonal`                                                     |                                                           `$radial`                                                            |                                                     `$perBar`                                                      |
| :----------------------------------------------------------------------------------------------------------------: | :----------------------------------------------------------------------------------------------------------------------------: | :----------------------------------------------------------------------------------------------------------------: |
| ![Blue to violet across the diagonal](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/diagonal.png) | ![Blue at the centre fading to violet at the edges](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/radial.png) | ![Blue to violet repeated on each bar](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/per-bar.png) |

`Space::Symbol`, the default, stretches the gradient across the whole symbol. `Space::Shape` paints each connected piece of ink with its own gradient: a run of joined squares or rounded modules, a whole bar, or a single dot. EPS draws a radial gradient only up to a radius of 10000.

# Scan limits

**If you get `ScanLimitExceeded`, read the first sentence.** It tells you whether the problem is the grid, the logo or a halftone image.

A QR **version** describes the grid. Version 1 has 21 × 21 cells. Each step adds four cells per side, up to 177 × 177 at version 40. More text or more error correction can require a denser grid. Changing `size(300)` to `size(600)` makes the same grid bigger on screen. It doesn't change its version.

For example, you might see this message:

> DotModule with a logo scans reliably on iPhone cameras up to version 11 (version 12 given).

Your code is version 12. With dots and a logo, the highest allowed version is 11.

- **Keep the logo:** switch from `style('dot')` to `style('square')`. The limit goes up to 19.
- **Keep the dots:** remove the logo. The limit goes up to 16 in colour or 17 in black and white.
- **Keep both:** remove any fixed `version()` and shorten the text, for example by using a shorter URL. The result must fit version 11 or below.

**No logo?** Check the ink and background. A blue square code at version 22 exceeds the colour limit of 19. Switching to solid black on white raises the limit to 40. You can also shorten the text or choose a shape with a higher limit.

If the message mentions **error correction** or **damage**, [check the logo](#logo-limits). For **halftone**, use square modules and stay at version 16 or below, or choose a different [image style](#image-paint).

## Find your version limit

Find your [shape](#module-shapes) in the first column. The numbers are the **highest versions allowed**, including the number shown.

- **Logo:** Use this column whenever a logo covers the centre, even on a black-and-white code. The [logo checks](#logo-limits) also apply.
- **Plain:** All ink, including the eyes, is solid black on solid white. No logo.
- **Colour:** Anything else without a logo, including a coloured eye, a gradient or an image.

| Shape          | Plain | Colour | Logo |
| -------------- | ----: | -----: | ---: |
| Square         |    40 |     19 |   19 |
| Round          |    40 |     20 |   20 |
| Dot            |    17 |     16 |   11 |
| Bars           |    19 |     16 |   16 |
| Classy         |    40 |     20 |   20 |
| Classy rounded |    40 |     20 |   20 |
| Connected dots |    17 |     16 |   11 |
| Diamond        |    17 |     15 |    8 |
| Gapped square  |    17 |     16 |   12 |
| Heart          |    17 |     16 |   10 |
| Hexagon        |    17 |     16 |   12 |
| Leaf           |    23 |     20 |   20 |
| Plus           |    20 |     15 |    9 |
| Squircle       |    20 |     16 |   14 |
| Star           |    17 |     16 |   10 |
| Triangle       |    17 |     16 |   10 |
| Varied dots    |    17 |     17 |   11 |

`round` and `rounded` share a row. Both bar directions have the same limits. [Halftone](#image-paint) requires square modules and stops at version 16, even with a logo. Custom shapes have no shape-specific cap. [Swiss QR-bills](#payments) have their own rules.

These limits come from tests with Apple Vision. They reduce the risk of printing a code that an iPhone can't read. Other readers, including ZXing, can sometimes read denser codes. Test the finished design at the size people will scan it.

One case to check even **below** the limit: version 12 with saturated ink such as red or purple and error correction `L` or `M`. Some iPhone scans fail despite good contrast. Try `Q` or `H`, or a different version.

## Override a scan limit

If you've tested the final design on the scanners you use, you can render it anyway. Use `ignoreScanLimits()` on the builder or `ignoreScanLimits: true` on `Style`:

```php
use DefectiveCode\QrCode\Generator;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\Render\DotModule;

$svg = (new Generator)
    ->size(600)
    ->margin(4)
    ->style('dot', 0.8)
    ->eye('square')
    ->version(18)
    ->ignoreScanLimits()
    ->generate('https://defectivecode.com');

$style = new Style(
    size: 600,
    module: new DotModule(0.8),
    ignoreScanLimits: true,
);
```

This bypasses **all** `ScanLimitExceeded` checks, including the logo's error correction and damage checks. It doesn't fix a code that won't scan. It also doesn't bypass [contrast](#colours), an invalid logo position, an unsupported shape or a payload too large for the grid. `ScanLimitExceeded` extends `UnsupportedShape`.

# Image paint

Use `ImagePaint` to colour the cells with a picture. If you want a separate image in the middle of the code, [add a logo](#logo) instead. Image paint needs `ext-gd`.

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
$halftone = new Style(size: 600, fill: new Fill(ImagePaint::fromPath('logo.png', ImageStyle::Halftone)));
$corner = new Style(size: 600, fill: new Fill(ImagePaint::fromPath('logo.png', tint: true, scale: 0.4, x: 0.7, y: 0.3)));
```

These four codes use the same [source image][source] and encode `https://defectivecode.com`.

[source]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/logo.png

|                                                           `$texture`                                                            |                                                         `$mosaic`                                                          |
| :-----------------------------------------------------------------------------------------------------------------------------: | :------------------------------------------------------------------------------------------------------------------------: |
|  ![Image tinting dots and the spaces between them](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/texture.png)  |         ![One colour per square module](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/mosaic.png)         |
|                                                         **`$halftone`**                                                         |                                                       **`$corner`**                                                        |
| ![Image visible around the centres of the modules](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/halftone.png) | ![Image scaled down and moved to the top right](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/corner.png) |

`fromPath()` and `fromBytes()` take the same settings:

- `style`: `ImageStyle::Texture` (default), `ImageStyle::Mosaic` or `ImageStyle::Halftone`.
- `fit`: how the image fills the square symbol. `Fit::Cover` (default) crops it to its centre square, `Fit::Contain` keeps all of it and leaves the bands empty, and `Fit::Stretch` distorts it to a square.
- `contrast`: the minimum WCAG contrast of every dark pixel, 3–21 (4.5).
- `tint`: also colours the light modules (false).
- `scale`: the image's width as a fraction of the symbol's, above 0 to 1 (1).
- `x` and `y`: the image's centre as a fraction of the symbol, 0–1 (0.5). An image placed near an edge is clipped there.

The image is prepared as soon as you create the paint. Invalid bytes or out-of-range `contrast`, `scale`, `x` or `y` values throw `InvalidImage` at that point.

The eyes use the same image as the dark modules. An `EyeFill` overrides them, as with any other paint, but not with the `Halftone` style, which throws `InvalidStyle` there.

| Style                   | Look                                                                                                   | Scan guard                                                                                | Shapes                                       |
| ----------------------- | ------------------------------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------- | -------------------------------------------- |
| `Texture`               | the image inside the dark modules, light modules in the background colour                              | every pixel darkened to `contrast` against the background, with a luma gap of at least 90 | all                                          |
| `Texture`, `tint: true` | the image across the whole symbol                                                                      | light pixels lifted to a luminance of 0.75 or more, and dark pixels clamped against that  | all                                          |
| `Mosaic`, ± `tint`      | pixel art, one flat colour per module                                                                  | each module's average colour, clamped the same way                                        | all                                          |
| `Halftone`              | screen print: the image around every module, with a pure black or background centre half a module wide | the tinted clamps; up to version 16                                                       | `SquareModule` only, else `UnsupportedShape` |

The paint adjusts image colours to meet the requested contrast. `Halftone` always uses tint. For any tinted image, set `contrast` to 16 or less.

If you get `InsufficientContrast`, check the tint limit first. Then try a lighter background. Black must reach the requested contrast against it, and its luma must be at least 90 above black.

With `tint`, light modules are painted as whole squares behind the shapes. A shape that doesn't fill its module, such as a dot, leaves the background colour around each dark module.

Test on an iPhone if you use several saturated colours. At version 20 and above these can be hard to scan even when every pixel passes the contrast check. Shorten the text or raise `contrast`. A setting of 3 worked reliably only up to about version 10 in testing. Dots are particularly sensitive to [scan limits](#scan-limits).

SVG embeds the texture as a base64 PNG in a `<pattern>`, so the file is no longer pure vector, and libvips renders that SVG. EPS embeds it with `colorimage`.

For a wide or tall picture, `Fit::Cover` crops the edges. `Fit::Contain` keeps the whole picture and leaves bands on two sides. The bands, transparent areas and space outside a scaled picture use black ink on the background colour. Crop or pad the picture to a square to avoid both effects.

## Image input

For logos and image paints, use a raster image such as a PNG or JPEG. Keep it within **2,048 × 2,048 px and 16 MiB**. The [reader](#reading-input) accepts larger dimensions, up to 8,192 px per side.

The package identifies the format from the file contents and tries libvips, then Imagick, then GD. The formats available depend on how those engines were built.

- Common formats: PNG, JPEG, GIF, WebP, BMP, TIFF, AVIF, HEIF and HEIC.
- Other supported formats: JPEG XL, JPEG 2000, ICO, CUR, PSD, PNM, PAM, QOI, DDS, Radiance HDR, OpenEXR, PCX and SGI.
- TGA has no signature. Load it from a local file with a `.tga` extension.

**If you get `InvalidImage`, check the file and how you load it:**

- SVG, PDF, PostScript and EPS aren't raster images. For a trusted SVG logo use [`Logo::fromSvg()`](#raster-and-svg-logos).
- Both dimensions must be positive and within the limits above. The header is checked before decoding. A JPEG can contain at most 100 scans.
- PHP checks available memory against `memory_limit` before decoding. The native reader works outside that limit.
- `fromPath()` opens local files only. It rejects URLs, stream wrappers such as `phar://` and network shares without revealing the path or bytes in the error. Restrict user-supplied paths to an allowed directory.
- An animated GIF or WebP uses its first frame. GD can't read an animated WebP, so without libvips or Imagick it throws `InvalidImage`.

An `ImagePaint` is fitted and placed on a 256 × 256 texture and stored as PNG bytes, so it is serializable.

# Logo

To put your logo in the centre, start with a small PNG and let the [builder](#logos-on-the-builder) choose the grid. This example uses the default width of 20% and sets error correction to High automatically:

```php
use DefectiveCode\QrCode\Generator;

$png = (new Generator)
    ->format('png')
    ->size(600)
    ->margin(4)
    ->mergeString(file_get_contents('logo.png'))
    ->generate('https://defectivecode.com');
```

For a tighter border or an SVG logo, use `Logo` with `Style`. Set `ErrorCorrection::High` when you encode the grid. The example below uses `logo.png` for the raster version and as a fallback for `logo.svg`.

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
$vector = new Style(size: 600, logo: Logo::fromSvg($svg, fallback: $bytes));

$png = Renderers::for('png')->render($matrix, $raster);
```

Compare the white space around the [same logo][source]. Both codes read `https://defectivecode.com`.

|        `$raster` (default padding)        |                                             `$tight` (no padding)                                             |
| :---------------------------------------: | :-----------------------------------------------------------------------------------------------------------: |
| ![Centred logo with a white border][logo] | ![Larger logo with no extra border](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/tight.png) |

`fromPath()`, `fromBytes()` and `fromSvg()` share two settings. `fromPath()` treats a `.svg` file as SVG.

- `scale: 0.2` makes the longest side of the logo 20% of the grid width, **excluding** the quiet zone. Use a value greater than 0 and at most 1. The logo keeps its proportions.
- `padding: 1` clears one extra row of cells on each side of the logo. Use 0 to 4.

Outside the range, `scale` and `padding` throw `InvalidLogo`.

The renderer clears a rectangle of whole cells around the logo, including its padding. This rectangle is called the **knock-out**. It's centred on the middle cell and clears all layers, including alignment marks, tint and halftone.

Transparent areas show the background colour. Prefer solid shapes. A scanner can mistake fine stripes or hatching for data.

## Logo limits

The scanner has to reconstruct the data hidden by the logo. If you get `ScanLimitExceeded`, use the message to choose a fix:

- **Error correction below High:** remove your `errorCorrection()` call or set it to `H`. With the lower-level API, use `ErrorCorrection::High`.
- **Shape over its version limit:** check the [Logo column](#find-your-version-limit). Switch shapes, shorten the text or remove the logo. Shrinking the logo alone doesn't change the limit for that shape.
- **Too much damage in a block:** reduce the percentage in `merge()` or `mergeString()`. With `Logo`, reduce `scale` or `padding`. A QR code protects groups of data called blocks. Even a small logo can hide too many data units (codewords) in one block.

For example, these are the largest square logos that passed the damage check in steps of `0.05`, using square modules, High correction and `padding: 1`. These figures use `Logo`'s `scale`, not the builder's percentage.

| QR version | Largest `scale` |
| ---------- | --------------: |
| 2 or 3     |            0.20 |
| 4          |            0.30 |
| 5 or 7     |            0.35 |
| 10         |            0.40 |

**`InvalidLogo` needs a different fix.** Check the file, scale and padding first. If the error names a pattern, the cleared area covers part of the grid that error correction can't restore. These include the three corner markers, their separators, timing patterns, format and version information and the fixed dark module.

On the builder, remove `version()` and any `errorCorrection()` below `H` so the grid can grow. If the grid has to stay the same size, reduce the percentage. With `margin(4)`, the default 20% square logo is too large even for version 2 because the builder includes the margin in its calculation.

With the lower-level `Logo` API, version 1 fits a square logo only up to `scale: 1/7` with `padding: 0`. For a short message and the default `scale: 0.2, padding: 1`, use `new EncodeOptions(ErrorCorrection::High, version: 2)`.

The logo's own settings are checked when you create it. The grid checks run when you render. [Overriding scan limits](#override-a-scan-limit) skips the three `ScanLimitExceeded` checks above, but can't bypass `InvalidLogo`.

## Logos on the builder

In Laravel, `merge('/public/logo.png')` looks inside the project's `public` folder. Start the path with a slash because the builder prepends `base_path()`. For a full filesystem path, pass `absolute: true`. For image bytes, use `mergeString()`.

Both methods measure the logo's width against the **entire output, including the margin**. At 600 px, `0.25` gives you a 150 px wide logo. The maximum fraction is 1.

```php
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$merged = QrCode::format('png')
    ->size(600)
    ->margin(4)
    ->merge('/public/logo.png', 0.25)
    ->generate('https://defectivecode.com');

$stored = QrCode::size(600)
    ->margin(4)
    ->mergeString(file_get_contents('logo.png'))
    ->generate('https://defectivecode.com');
```

By default, the builder uses High correction and tries larger grids until the logo fits or it reaches the [version limit](#find-your-version-limit). Calling `version()` stops that search.

If you select a lower correction level, the encoder can still raise it to High when there's room in the same grid. Otherwise you'll get `ScanLimitExceeded`, or `InvalidLogo` if the logo overlaps a required pattern.

`merge()` and `mergeString()` take raster images only. They work with any engine's image loader, but a GD or EPS render of the logo needs `ext-gd`.

## Logos from a URL

`merge()` also fetches `http` and `https` URLs. This needs both `symfony/http-client` and `symfony/http-foundation`; without them it throws `InvalidImage` saying what to install. Pass `absolute: true`, or Laravel prefixes the URL with `base_path()`:

```php
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$remote = QrCode::size(600)->margin(4)->merge('https://example.com/logo.png', .2, true)->generate('https://defectivecode.com');
```

The fetch runs through Symfony's `NoPrivateNetworkHttpClient`:

- Addresses on private networks, including loopback and link-local ones, are refused. Redirects are followed, and every hop is checked the same way.
- It uses no proxy, has 5 seconds in total, stops past 16 MiB and requires a successful response.
- The bytes then pass the same [checks](#image-input) as a local file. Errors name only the host.

Blocking private networks doesn't limit which public hosts your app contacts. If a URL comes from a user, apply your own allow-list, or fetch the image with your own HTTP client and pass the bytes to `mergeString()`.

## Raster and SVG logos

A raster logo follows the [image input](#image-input) rules. With `ext-gd` it is scaled down to 1,024 px on its longest side. It is stored as PNG bytes, keeping its alpha, so it is serializable, and unserializing checks it again.

SVG logos are trusted input:

- Use them only for files your application controls. `fromSvg()` rejects any DOCTYPE and reads without loading anything external, but it doesn't sanitise the SVG, so never pass a user-uploaded one. Take uploads through the raster factories.
- The root must be `svg` in the SVG namespace (`xmlns="http://www.w3.org/2000/svg"`), with a `viewBox` of four numbers or a `width` and `height` in pixels or without units. The markup is at most 16 MiB.
- The logo is stored as UTF-8 with a `viewBox`, added from the size when missing, and without `width` and `height`. This needs `ext-simplexml` and `ext-dom`.
- SVG output embeds the logo as an `<image>` with a base64 data URI. An SVG drawn as an image runs no scripts and loads nothing external, and its ids can't clash with the code's.
- libvips renders an SVG logo itself. GD, Imagick and EPS rasterise it through libvips, and without libvips use the PNG you pass as `fallback`; with neither, they throw `UnsupportedPaint`. The bundled [brand logos](#brand-logos) and the Swiss cross carry a fallback.

Every engine stretches the logo into its box and blends its alpha over the background. EPS has no transparency, so it flattens the logo onto the background.

# Formats

Use SVG for a scalable graphic or PNG for a lossless image that works in email. For print, check the physical size as well as the format.

Pass a name to `Renderers::for()` to use the defaults. Pass a format object to set options such as print resolution or JPEG quality:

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

For JPEG, GIF, BMP and EPS, the renderer makes the background solid and blends translucent ink into the colour beneath it.

**For print, multiply inches by dots per inch.** A 2-inch label at 300 dpi needs `size: 600`. Changing `dpi` alone only updates the print metadata. WebP has a 16,383 px limit. EPS uses `size` points for its bounding box.

## Engines

SVG and EPS are built in. For other formats, the package tries libvips, Imagick and GD in that order. If you get `UnsupportedFormat` (a `RuntimeException`), check which installed engine can write the format you chose.

For libvips, install `jcupitt/vips`, enable `ffi.enable=1` and use a build with the SVG loader. For Imagick, use ImageMagick 7.

| Format | libvips                             | Imagick                             | GD                   | Built in     |
| ------ | ----------------------------------- | ----------------------------------- | -------------------- | ------------ |
| `svg`  | —                                   | —                                   | —                    | `SvgBackend` |
| `png`  | ✓                                   | ✓                                   | ✓                    | —            |
| `jpeg` | ✓                                   | ✓                                   | ✓ with `--with-jpeg` | —            |
| `gif`  | ✓ (cgif)                            | ✓                                   | ✓                    | —            |
| `webp` | ✓                                   | ✓                                   | ✓ with `--with-webp` | —            |
| `avif` | ✓ with a libheif AV1 encoder plugin | ✓ with a libheif AV1 encoder plugin | ✓ with `--with-avif` | —            |
| `tiff` | ✓                                   | ✓                                   | —                    | —            |
| `bmp`  | —                                   | ✓                                   | ✓                    | —            |
| `eps`  | —                                   | —                                   | —                    | `EpsBackend` |

- `Renderers::engines()` lists installed engines in priority order.
- `Renderers::engine()` selects one engine for a format name or object. The engine must support the format.
- `Renderers::register()` replaces a format's renderer by name. It also takes precedence when you pass a format object.
- `Renderers::flush()` clears selections, registrations and cached choices. Use it between tests or jobs in a long-running process.

```php
use DefectiveCode\QrCode\Encoder\Render\Renderers;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\ImageRenderer;
use DefectiveCode\QrCode\Encoder\Render\Backend\GdBackend;
use DefectiveCode\QrCode\Encoder\Render\Backend\VipsBackend;

$engines = Renderers::engines();

Renderers::engine('gif', new GdBackend);
Renderers::register('png', new ImageRenderer(new VipsBackend, new Png(compression: 9)));

Renderers::flush();
```

## Large renders

GD and Imagick draw into a buffer of at most 2,048 px, then scale to the requested size. Very large codes with curved shapes therefore get soft edges; libvips, SVG and EPS stay sharp.

GD memory grows with the output size. Before drawing, GD estimates what it needs and throws `UnsupportedFormat` when `memory_limit` leaves too little. Install libvips or Imagick, render smaller, or raise `memory_limit`.

## Metadata

Files name their generator with the fixed string `defectivecode/qrcode https://defectivecode.com/packages/qrcode` in their metadata, never in the symbol. It carries no version, so output doesn't change between releases because of it, and there is no setting to turn it off.

| Format     | Where                                                  |
| ---------- | ------------------------------------------------------ |
| SVG        | a `<metadata>` element                                 |
| PNG        | a `tEXt` `Software` chunk                              |
| JPEG, GIF  | a comment                                              |
| EPS        | the `%%Creator` line                                   |
| WebP, AVIF | the EXIF `Software` field on libvips; none on others   |
| TIFF       | the image description on libvips, a comment on Imagick |
| BMP        | none                                                   |

# Encoding

An encoder turns text into a grid of light and dark cells, called a **matrix**. You can [render the same matrix](#without-the-builder) at several sizes or in different formats. By default, `Encoders::make()` uses the native library if available. Both encoders produce the same grid.

Use `EncodeOptions` to choose how much damage the code can withstand, fix the grid size or tell readers which character set to use:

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
| `eci`                  | none                      | an ECI designator from 1 to 999999, such as 26 for UTF-8; ECI 0 can't be written      |
| `boostErrorCorrection` | `true`                    | raises the level as far as the chosen version allows                                  |
| `kanji`                | `false`                   | see [Kanji](#kanji)                                                                   |
| `optimizeFor`          | `Config::current()`'s     | `Optimize::Size` or `Optimize::Speed`                                                 |

**Using the builder?** `errorCorrection()` takes `L`, `M`, `Q` or `H`. The builder starts at Low, while `EncodeOptions` starts at Medium. The recovery percentages refer to data units, not the area you can safely cover with a logo.

`encoding()` converts your UTF-8 text to the chosen character set. If that fails with `InvalidData`, try `encoding('UTF-8')`.

An **ECI** is a number that tells a reader how to interpret the bytes. The builder's default, `ISO-8859-1`, needs no label. Other character sets have their own numbers, such as 4 for `ISO-8859-2`, 23 for `CP1252` or 26 for `UTF-8`.

## Segments

Different parts of a message can use different encodings. For example, a long number inside a URL can take less space as digits than as text. Each part is a **segment**. `Mode::Auto` looks for the smallest combination, then picks the smallest grid that fits.

| Input                                     | Segments                                                            |
| ----------------------------------------- | ------------------------------------------------------------------- |
| Valid UTF-8, no ECI                       | the cheapest Numeric, Alphanumeric and Byte mix, Kanji if turned on |
| Valid UTF-8 with `eci: 26`                | the cheapest Numeric, Alphanumeric and Byte mix, never Kanji        |
| Any other ECI, or bytes that aren't UTF-8 | one segment for the whole input                                     |
| A forced `mode`                           | one segment in that mode                                            |
| `optimizeFor: Optimize::Speed`            | one Numeric, Alphanumeric or Byte segment for the whole input       |

`EncodeOptions` never adds an ECI itself, so Byte segments carry the input's bytes unlabelled. Pass `eci: 26` to label them as UTF-8.

## Kanji

For Japanese text, try `kanji()` if the code is too dense. Test it on the phones you support. Some scanners return raw Shift JIS bytes or treat the entire message as Shift JIS, so this option is off by default.

Kanji mode stores a supported character in 13 bits instead of two or three UTF-8 bytes. The JIS X 0208 set includes kana, kanji, Cyrillic, unaccented Greek and symbols such as `§ ° ±`.

Use `kanji()` for one code or `QRCODE_KANJI=true` for all builder calls. When using `EncodeOptions`, pass `kanji: true` directly.

```php
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$mixed = Encoders::make()->encode('Tokyo Tower 東京タワー 333m', new EncodeOptions(kanji: true));
$svg = QrCode::kanji()->margin(4)->generate('東京タワー');
```

**When does the encoder use Kanji?**

- In automatic mode, every non-ASCII character must be supported and the result must be smaller. ASCII parts can use other modes. An unsupported character keeps the message in UTF-8 when encoding UTF-8 bytes directly.
- An explicit `eci` disables the Kanji search. Combining a forced `Mode::Kanji` with an ECI throws `InvalidOptions`.
- The builder checks your original text when using `Optimize::Size` and either the default character set or `UTF-8`. For eligible text, `kanji()` needs no `encoding()` call and adds no ECI.

For compatibility with 4.x, `encoding('SHIFT-JIS')` uses Kanji mode for all-Kanji text without an ECI. The spellings `SJIS` and `SHIFT_JIS` select Byte mode with ECI 20 instead.

If text that could use Kanji mode fails with `DataTooLong` or `ScanLimitExceeded`, the message says to turn it on. Scan Japanese codes on the phones your users have.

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

Pass the **image bytes**, not a filename, to `read()`. Use `text` for a URL or message, `bytes` for binary data and `type` for a recognised format such as Wi-Fi. This reads the `ticket.png` from [Quick start](#quick-start):

```php
use DefectiveCode\QrCode\Decoder\Decoders;

$code = Decoders::make()->read(file_get_contents('ticket.png'));
$text = $code->text;
$type = $code->type;
```

For a photo with several codes, use `readAll()`. Here, `firstWhere()` looks for a particular Wi-Fi network in `codes.png`:

```php
use DefectiveCode\QrCode\Decoder\Decoders;

$codes = Decoders::make()->readAll(file_get_contents('codes.png'));
$wifi = $codes->firstWhere('text', 'WIFI:T:WPA;S:Home;P:secret;;');
```

- **One code:** `read()` returns the first match or throws `CodeNotFound` if it finds none.
- **Several codes:** `readAll()` returns a `Collection`, which can be empty. The native reader returns up to 255 codes. The PHP reader returns each distinct code once, starting at the top left.
- **Unreadable image:** both methods throw `InvalidImage` for a corrupt, oversized or unsupported image. Check the [input limits](#reading-input).

Each match is a `DecodedCode` with the following properties:

| Property          | Value                                                                                          |
| ----------------- | ---------------------------------------------------------------------------------------------- |
| `text`            | The content as UTF-8, with ECI and Kanji converted; empty for `ContentType::UnknownEci`        |
| `bytes`           | The raw payload bytes; use these for binary data                                               |
| `type`            | The [data type](#data-types) whose grammar parses `text`, or `null`                            |
| `contentType`     | `ContentType::Text`, `Binary`, `Mixed`, `Gs1`, `Iso15434` or `UnknownEci`                      |
| `hasEci`          | Whether the symbol carries an ECI designator                                                   |
| `corners`         | `Corners` with `topLeft`, `topRight`, `bottomRight` and `bottomLeft` `Point`s, in image pixels |
| `version`         | 1 to 40                                                                                        |
| `errorCorrection` | An `ErrorCorrection`                                                                           |
| `mask`            | A `Mask`                                                                                       |
| `inverted`        | Whether the code is light on dark                                                              |
| `mirrored`        | Whether the code is mirrored                                                                   |
| `rotation`        | The symbol's rotation in degrees                                                               |
| `sequence`        | A `StructuredAppend` with `index`, `size` and `parity`, or `null` outside a sequence           |

On the native reader, `text` ends at the first NUL character. Truncated text gets no `type`. Zero bytes in complete UTF-16 or UTF-32 text with an ECI designator don't prevent type detection.

`type` tries every data type's parser: the specific built-ins first, then [your own types](#writing-a-data-type), then `BTC`, and `Url` last. Reading also recognises the `MATMSG:`, `SMTP:`, `SMSTO:`, `MMSTO:` and `BIZCARD:` forms other generators write, and returns them as `Email`, `SMS` and `MeCard`.

Only QR Model 2 is read: not Micro QR, rMQR or Model 1.

## Choosing a reader

For photos, use the [native library](#native-library) when possible. Set `QRCODE_DECODER` or the `decoder` setting to choose a reader:

- `auto` (default) uses the native library if it loads, otherwise PHP.
- `php` always uses the [PHP reader](#php-reader).
- `native` requires the library. If it isn't available, you get `NativeLibraryUnavailable`.

## Reading input

Reading follows the [image input](#image-input) rules, with a larger size cap:

- An image is at most 16 MiB and 8,192 px on each side. The native reader also refuses more than about 50 million pixels, an image that would decode to more than 288 MiB, and unusual JPEG and BMP variants, with `InvalidImage`.
- The native library decodes PNG, JPEG, GIF, WebP, TIFF and BMP itself. Other raster formats an installed engine reads, such as HEIC, AVIF or JPEG XL, go through the image loader first, where GD, if it is the engine used, caps them at 2,048 px.
- `read()` takes bytes, so it can't recognise a TGA.
- An animated image, including an animated PNG, is read from its first frame or poster.
- EXIF orientation is ignored. The reader tries every rotation, inverted codes and mirrored codes itself.
- Native decoding runs outside PHP's `memory_limit` and can use several hundred MiB on a large image, so limit upload sizes to what your workers can hold.

## PHP reader

Without FFI, `read()` and `readAll()` use a reader written in PHP. It returns the same `DecodedCode` and reads inverted, mirrored, rotated and perspective-distorted codes, but it reads fewer photos than the native library and is slower. Install FFI for best results.

- It scans the image at 1,280 px on its long side, then at 640 px and 2,560 px. `read()` stops at the first code; `readAll()` scans every size.
- It decodes within `memory_limit`. A larger pass that doesn't fit in what is left is skipped, and if the first one doesn't fit it throws `InvalidImage`.
- Byte segments without an ECI are guessed as UTF-8, Shift JIS or ISO-8859-1, as zxing-cpp does.
- Version 1 at Low and Medium and version 2 at Low keep ISO 18004's misdecode protection, so they correct one codeword error fewer than the native reader.
- Hanzi mode isn't read. A character split across two byte segments is joined, text keeps NUL bytes, and an empty symbol reads as empty text; the native reader decodes per segment, stops at a NUL and finds no code.

# Captions and frames

The package draws the code only. Put a caption or frame around it in HTML, or compose it with an image tool.

## HTML and CSS

Wrap the component in a `<figure>`, and draw the frame with a border or padding outside the code's quiet zone:

```blade
<figure style="display: inline-block; padding: 16px; border: 4px solid #111827; border-radius: 16px; text-align: center">
    <x-qrcode data="https://defectivecode.com/menu" size="240" margin="4" aria-label="Menu QR code" />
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
- **Images are untrusted input.** Image paints, raster logos, `merge()` and `read()` take raster formats only, check dimensions before decoding, and cap size at 16 MiB. See [Image input](#image-input).
- **Remote logos.** `merge()` URLs are fetched through Symfony's private-network protection, with redirects checked hop by hop, no proxy, a 5-second limit and a 16 MiB cap. Which public hosts your app may contact is your decision. See [Logos from a URL](#logos-from-a-url).
- **Payloads are only as checked as their type.** Some data types validate their fields and some, such as `PhoneNumber`, `SMS` and `BTC`, don't. Read each type under [Data types](#data-types) before passing user input to it.
- **Native binaries are pinned.** Every download of the native library by the Composer script is checked against the SHA-256 pinned in the package for its version.
- **Old documentation.** The original simple-qrcode documentation domain is no longer controlled by its authors, so don't follow old links to it. This site and the [GitHub repository](https://github.com/DefectiveCode/qrcode) are the only sources.
- **Reporting.** See the [security policy](https://github.com/DefectiveCode/qrcode/blob/main/SECURITY.md) to report a vulnerability.

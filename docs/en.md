# Introduction

A Laravel-first QR code package for PHP. It writes QR codes as SVG, PNG, JPEG, GIF, WebP, AVIF, TIFF, BMP and EPS, styles them with module shapes, eye shapes, colours, gradients, images and logos, builds the payloads phones understand, from Wi-Fi and contacts to SEPA, Swiss QR-bills and crypto, and reads codes back from photos.

Encoding runs in pure PHP, or in a native Rust library over FFI when it can load. Both return the same symbols. Reading runs through the native library, which wraps [zxing-cpp](https://github.com/zxing-cpp/zxing-cpp), or through a reader written in PHP when FFI is unavailable.

The package keeps the simple-qrcode 4.x builder, with the same helper names and defaults. Laravel isn't required. Inside Laravel, package discovery registers the `QrCode` facade and the `<x-qrcode>` component.

## Example

```php
use DefectiveCode\QrCode\Generator;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$svg = QrCode::size(300)->margin(4)->generate('https://defectivecode.com');

$png = (new Generator)->format('png')->size(300)->margin(4)->generate('https://defectivecode.com');
```

The PNG on the left and the two styled versions all scan to `https://defectivecode.com`.

|               Plain               |            [Styled](#styling)            |         [With a logo](#logo)         |
| :-------------------------------: | :--------------------------------------: | :----------------------------------: |
| ![Black and white QR code][plain] | ![Blue leaves with a red corner][styled] | ![QR code with a centred logo][logo] |

Compare the [module shapes](#module-shapes) or see what a scan returns for [messages and links](#contacts-messages-and-links) and [Wi-Fi](#wi-fi).

[plain]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/plain.png
[styled]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/styled.png
[logo]: https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/with-logo.png

# Migration from simple-qrcode

The [Upgrade Guide](https://github.com/DefectiveCode/qrcode/blob/main/UPGRADE.md) lists every changed default, payload fix and removed method.

1. Once the first beta is on Packagist, swap the package:

```sh
composer remove simplesoftwareio/simple-qrcode
composer require 'defectivecode/qrcode:^1.0@beta'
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

5. Check the payload and rendering changes in the Upgrade Guide. Several payloads are now escaped or validated, and `QrCode::BTC()` draws the Bitcoin logo unless you turn [brand logos](#brand-logos) off.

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

Once the first beta is on Packagist, allow beta releases for this package only:

```sh
composer require 'defectivecode/qrcode:^1.0@beta'
```

The package needs 64-bit PHP 8.5 or newer with `ext-iconv` and `ext-mbstring`, and `illuminate/collections` 12 or 13, so a Laravel app needs Laravel 12 or newer. Everything else is optional:

| Extension or library                                | Adds                                                                                                                   |
| --------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------- |
| `ext-ffi`                                           | the native encoder and the native reader                                                                               |
| libvips through `jcupitt/vips`                      | the first-choice engine for PNG, JPEG, GIF, WebP, TIFF and AVIF, and SVG logos on raster formats; needs `ffi.enable=1` |
| `ext-imagick`, built on ImageMagick 7               | PNG, JPEG, GIF, WebP, TIFF, BMP, and AVIF with a libheif AV1 encoder plugin                                            |
| `ext-gd`                                            | PNG, GIF and BMP, plus JPEG, WebP and AVIF when built with them; required by `ImagePaint`                              |
| `ext-dom`, `ext-simplexml`                          | SVG logos, including the bundled brand logos                                                                           |
| `illuminate/support`                                | the Laravel facade and the Blade component                                                                             |
| `symfony/http-client` and `symfony/http-foundation` | [`merge()`](#logos-from-a-url) from a URL                                                                              |

SVG and EPS need no image engine. Without one, raster formats throw `UnsupportedFormat`.

The Imagick engine needs ImageMagick 7: ImageMagick 6 draws translucent gradients wrongly, 6.9.11 drops AVIF transparency and 6.9.12 ignores WebP quality. Composer refuses to install the package next to an `ext-imagick` built on ImageMagick 6. If it reports a conflict with `lib-imagick-imagemagick`, upgrade ImageMagick and rebuild `ext-imagick` against it, or remove `ext-imagick` so libvips or GD render instead. An install that skipped the check passes over Imagick when picking an engine, and pinning it throws `UnsupportedFormat`.

In Laravel, package discovery registers `DefectiveCode\QrCode\Laravel\QrCodeServiceProvider` and the `QrCode` facade alias.

## Native library

The native library is optional. Without it, or wherever FFI can't load it, the PHP encoder and the PHP reader run instead. The package never downloads it at runtime.

Use the download script only with a release that includes `VERSION` and `SHA256SUMS`. For a development checkout, use PHP or [build the library from source](#other-platforms).

To pull it, add the following to your app's `composer.json`. The library is downloaded after you run `install`, `update` or `dump-autoload`. If your app already has `post-autoload-dump` scripts, add this one after them:

```json
{
    "scripts": {
        "post-autoload-dump": ["DefectiveCode\\QrCode\\Shared\\Native\\PullBinary::all"]
    }
}
```

The library is saved in the `bin/` directory of this package, and only after it matches the SHA-256 pinned in the package for its version. A download that fails or doesn't match stops the Composer script with an exception. Make sure the libraries for both your local and production environments are pulled.

By default, `all` pulls every library we ship. We recommend scoping this down to the operating systems and architectures you need to save on bandwidth and install times. `PullBinary::current` pulls the one for the machine running Composer.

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

FFI must be allowed to load the library. `ffi.enable` is `INI_SYSTEM`, and its default, `preload`, allows FFI only in the CLI and in preloaded code. For PHP-FPM, either set `ffi.enable=1`, or preload the library, which also skips parsing its header on every request:

```ini
ffi.enable=preload
opcache.preload=/var/www/app/vendor/defectivecode/qrcode/preload.php
; only when PHP-FPM's master process runs as root:
opcache.preload_user=www-data
```

Restart PHP-FPM after every update of the package. Pull the library with the Composer script before PHP-FPM starts: preloading skips a library that is missing or can't load. `QRCODE_NATIVE_LIBRARY` is read when PHP-FPM starts, and a preloaded library is used in place of the `library` setting.

Every library is checked against the package, preloaded or not. It must report the release the package pins, or the hash of the package's own C header. Anything else is ignored.

The `auto` setting falls back to PHP when the library can't load. A forced `native` setting doesn't: it throws `NativeLibraryUnavailable`, or an `FFI\Exception` when FFI itself rejects the library.

## Other platforms

On a platform without a release library, clone the repository, run `cargo build --release` in `native/` with Rust 1.99.0, CMake 3.16 or newer and a C++20 compiler, and set `QRCODE_NATIVE_LIBRARY`, or the `library` setting, to the built `target/release/libqrcode.so`, `.dylib` or `qrcode.dll`. Build from the same commit as the installed package. A `dev-*` install doesn't accept release libraries, so it needs a library built this way.

# Configuration

Package settings live in one readonly `DefectiveCode\QrCode\Config` object. `Config::current()` reads the environment the first time it is called. Change a setting with `with()`, which returns a new `Config`, and make it current with `Config::use()`:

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

Environment values are read in any case. An unset or empty variable means the default, and any other unknown value throws `ValueError`. `QRCODE_KANJI` takes a boolean such as `1`, `true`, `0` or `false`. An invalid setting, such as an unknown `typeLogoOverrides` key, an abstract data type or an uppercase shape name, throws `InvalidOptions`.

## Laravel configuration

Publish the config file to change the settings in Laravel:

```sh
php artisan vendor:publish --tag=qrcode-config
```

`config/qrcode.php` uses the same keys as `Config`, and unknown keys are ignored. The provider builds `Config::current()` from it when it registers, so call `DataTypes::register()`, `Modules::register()` and `Eyes::register()` from your app's service providers, which register after package providers. Every value in the file must survive `config:cache`: use class names for shapes, and a path or `false` rather than a `Logo` object in `typeLogoOverrides`.

# Quick start

`DefectiveCode\QrCode\Generator` is the builder. Without Laravel, create one with `new Generator`. The defaults are simple-qrcode's: 100 px, no margin, `ISO-8859-1` and error correction L. Add a quiet zone with `margin()`; four modules is the standard:

```php
use DefectiveCode\QrCode\Generator;

$svg = (new Generator)->size(300)->margin(4)->generate('https://defectivecode.com');

(new Generator)->format('png')->size(600)->margin(4)->color(30, 64, 175)->generate('https://defectivecode.com', 'ticket.png');
```

`generate()` returns the image, or writes it to the file you pass as its second argument and returns `null`. When Laravel's `HtmlString` class exists the image comes back as an `HtmlString`, so cast it with `(string)` for raster bytes.

| Method                                                                                                                            | Notes                                                                                                                                      |
| --------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------ |
| `format(string $format)`                                                                                                          | every format in [Formats](#formats); `svg` by default                                                                                      |
| `size(int $pixels)`, `margin(int $margin)`                                                                                        | 100 and 0 by default; the margin is in modules                                                                                             |
| `color(int $red, int $green, int $blue, ?int $alpha = null)`, `backgroundColor(…)`                                                | alpha 0–100, where 100 is opaque                                                                                                           |
| `eyeColor(int $eyeNumber, int $innerRed, …, int $outterRed = 0, …)`                                                               | eye 0, 1 or 2; the first colour fills the frame and the second the ball, as 4.x rendered them                                              |
| `gradient($startRed, …, $endBlue, string $type)`                                                                                  | `vertical`, `horizontal`, `diagonal`, `inverse_diagonal` or `radial`; it replaces `color()`                                                |
| `style(string\|ModuleShape $style, float $size = 0.5)`                                                                            | a registered name or a shape object, see [Module shapes](#module-shapes); `$size`, from 0 up to 1, applies to `dot`, `round` and `rounded` |
| `eye(string\|EyeShape $style)`                                                                                                    | `square`, `circle`, a registered name or a shape object; without it, the eyes use the module shape                                         |
| `encoding(string $encoding)`                                                                                                      | text the charset can't hold throws `InvalidData`; `encoding('UTF-8')` takes any text and adds ECI 26                                       |
| `kanji(bool $enabled = true)`                                                                                                     | lets Japanese text use [Kanji mode](#kanji)                                                                                                |
| `errorCorrection(string $errorCorrection)`                                                                                        | `L`, `M`, `Q` or `H`; it is raised when a higher level fits the same version                                                               |
| `version(int $version)`                                                                                                           | 1–40; skips the automatic version growth for logos                                                                                         |
| `ignoreScanLimits(bool $ignore = true)`                                                                                           | renders past the [scan limits](#scan-limits)                                                                                               |
| `merge(string $filepath, float $percentage = .2, bool $absolute = false)`, `mergeString(string $content, float $percentage = .2)` | a centred logo on every format, see [Logo](#logo)                                                                                          |

The builder keeps the contrast check and the scan limits. `ignoreScanLimits()` lifts the scan limits only.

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

`<x-qrcode>` and `<x-qr-code>` render `data` as text. SVG renders inline; other formats render as an `<img>` with a data URI:

```blade
@use('DefectiveCode\QrCode\Encoder\Render\LeafModule')

<x-qrcode data="https://defectivecode.com" size="200" margin="4" class="w-32" />
<x-qrcode data="https://defectivecode.com" format="png" size="300" alt="Scan me" />
<x-qrcode data="https://defectivecode.com" color="#1e40af" :eye-color="[[0, 255, 0, 0]]" module="dot" :module-size="0.8" />
<x-qrcode data="https://defectivecode.com" module="classy-rounded" eye="circle" margin="4" />
<x-qrcode data="https://defectivecode.com" :module="new LeafModule(0.7)" merge="/public/logo.png" error-correction="H" />
```

The attributes are `data`, `size`, `format`, `margin`, `color`, `background-color`, `eye-color`, `gradient`, `module`, `module-size`, `eye`, `encoding`, `error-correction`, `version`, `kanji`, `merge`, `merge-percentage` and `merge-absolute`. Each matches a builder method:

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

A data type builds a payload that phones act on, such as joining a Wi-Fi network or opening a payment. Call a type by name on the builder or the facade, in any case, and its arguments go to its constructor:

```php
use DefectiveCode\QrCode\DataTypes\Currency;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$wifi = QrCode::wiFi(['ssid' => 'Cafe', 'encryption' => 'WPA', 'password' => 'secret']);
$email = QrCode::email(address: 'ada@example.com', subject: 'Hello');
$crypto = QrCode::crypto(Currency::Ethereum, '0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed');
```

Every type is also an immutable object with a fluent form: a static entry point takes the required fields, and each setter returns a new copy. Cast it to a string for the payload. A type that validates a field throws `InvalidPayload` as soon as it is set:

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

A type's own rules apply only when you call it by name: the charset it requires, the error correction it asks for, whether that level may be raised, its [brand logo](#brand-logos), any overlay its spec mandates and any scan limit exemption. Its charset wins over `encoding()`, and `errorCorrection()` wins over its level, except on `SwissQrBill`. `generate()` with a cast payload treats it as plain text in the builder's charset and level, so render `EPC` and `SwissQrBill` by name: from a cast payload they can break their specs.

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

`WiFi` escapes `\ ; , : "` in every field and ends the payload with `;;`. Nothing is required, so an empty config writes `WIFI:;`. Besides WPA and WEP, it writes WPA2-Enterprise (`E:`, `A:`, `I:`, `PH2:`), where an EAP method needs an identity, and WPA3 (`T:SAE`, with a `transitionDisable` bitmap from 0 to 15 as `R:`):

```php
use DefectiveCode\QrCode\DataTypes\WiFi;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$cafe = (string) QrCode::format('png')->size(300)->margin(4)->wiFi(['ssid' => 'Cafe', 'encryption' => 'WPA', 'password' => 'secret', 'hidden' => true]);
$office = (string) WiFi::network('Corp')->password('secret')->enterprise('PEAP', 'ada', 'anonymous', 'MSCHAPV2');
$home = (string) WiFi::network('Home')->encryption('SAE')->password('secret')->transitionDisable(1);
```

![Wi-Fi code for the hidden Cafe network](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/wifi.png)

`$cafe` reads back as `WIFI:T:WPA;S:Cafe;P:secret;H:true;;`. The `H:true` field marks the network as hidden.

## Payments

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
$pix = (string) Pix::key('fulano@example.com', 'Fulano de Tal', 'BRASILIA')->amount('10.50')->txid('Pedido123');
$promptPay = (string) PromptPay::account('0801234567')->amount('150.00');
```

`EPC` writes a SEPA credit transfer (EPC069-12, version 002). It checks the IBAN checksum, the BIC, an amount of 0.01–999,999,999.99, the purpose code, an `RF` creditor reference, every field length and the 331-byte limit, and it takes a reference or free text, not both. Called by name, it is encoded in UTF-8 at exactly error correction M, without raising it, unless you choose a level.

`SwissQrBill` writes the payload of a Swiss QR-bill. It checks a CH or LI IBAN, CHF or EUR, the amount, a QR reference for a QR-IBAN or otherwise an ISO 11649 reference or none, the addresses and their character set, 140 characters of message and bill information together, and the 997-byte limit. Called by name, it always encodes at error correction M without raising it, draws the mandated Swiss cross and is exempt from the [scan limits](#scan-limits). A `merge()` before it throws `InvalidLogo`. The package doesn't enforce the bill's print rules, so follow them yourself: keep the default square modules in black on white, add a four-module margin and print at the size the Swiss guidelines require, no larger than version 25.

`Upi` takes a UPI address, a payee name, an amount in INR and a four-digit merchant category code. `Emvco` writes any EMVCo merchant-presented payload from its tags and adds the CRC-16: tag `00` must come first with `01`, values are printable ASCII and the payload is at most 512 characters. `Pix` and `PromptPay` are its presets. A Pix key must be a valid CPF or CNPJ, a `+` E.164 phone number, a lowercase e-mail address or a lowercase random key. A PromptPay account is a 10-digit mobile number or a 13-digit national or tax ID, whose check digit isn't verified.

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

`BTC` is the 4.x class, and it doesn't validate its address or amount.

`Crypto` covers every `Currency`: Bitcoin, Litecoin, Dogecoin, Bitcoin Cash, Ethereum and the EVM chains Polygon, BNB Smart Chain, Arbitrum, Optimism, Base and Avalanche, Monero and Solana. A bad address or amount throws `InvalidPayload`. Addresses are checked with Base58Check, Bech32 or CashAddr checksums and Monero's own. For EVM chains, a mixed-case address must pass the EIP-55 checksum, while an all-lowercase or all-uppercase one has none to check. A Solana address carries no checksum, so only its 32-byte length is checked. EVM URIs always name the chain, so Ethereum writes `@1`. EVM chains have no `label()` or `message()`, which throw `InvalidPayload` there.

`Lightning` checks the BOLT11 structure of the invoice, but not its signature, and writes `LIGHTNING:` and the invoice in upper case. With a fallback it writes a BIP-321 `bitcoin:<fallback>?amount=…&lightning=<invoice>` URI instead, so wallets without Lightning can still pay on chain. The fallback needs a mainnet (`lnbc`) invoice. If the invoice sets a price, the writer includes it as `amount=`. The reader accepts an omitted amount but rejects one that conflicts with the invoice. LNURL and a `bitcoin:?lightning=` URI without an address aren't supported.

`EthereumToken` writes an ERC-20 transfer. It takes the token's decimals from you, since the package never looks a token up, and `chain()` takes the EVM `Currency` the token lives on, Ethereum by default.

## Brand logos

`BTC`, `Crypto` and `Lightning` draw their brand's logo in the middle of the code when you call them by name. The code then encodes at error correction High. A logo you merge yourself replaces it, and choosing a level below High drops it. The builder retries without the brand logo if it can't fit, would cover a finder or another required pattern, or would push the code past a [scan limit](#scan-limits) or its capacity. The Swiss cross on a QR-bill is a required overlay, so the builder never drops it.

| Logo         | Licence                            | Used by                    |
| ------------ | ---------------------------------- | -------------------------- |
| Bitcoin      | public domain                      | `BTC`, `Crypto::bitcoin()` |
| Lightning    | MIT; a generic lightning bolt      | `Lightning`                |
| Ethereum     | CC BY 4.0                          | `Crypto::ethereum()`       |
| Monero       | CC BY-SA 4.0                       | `Crypto::monero()`         |
| Bitcoin Cash | display grant from bitcoincash.org | `Crypto::bitcoinCash()`    |
| Dogecoin     | MIT                                | `Crypto::dogecoin()`       |

Each ships as SVG and as a PNG fallback, so raster and EPS output works without libvips; SVG output embeds the SVG. The source, licence and terms of every file are in [`resources/logos/LICENSES.md`](https://github.com/DefectiveCode/qrcode/blob/main/resources/logos/LICENSES.md). No logo implies endorsement by its owner.

Turn every brand logo off with `typeLogos: false`, or set one per type in `typeLogoOverrides`: `false` turns it off, and an image path or a `Logo` replaces it. The keys are registered type names in lowercase, such as `btc`, `lightning` or `ethereumtoken`; a `Crypto` key is `crypto.` and its `Currency` value, such as `crypto.ethereum`, `crypto.bnb` or `crypto.bitcoincash`. An unknown key throws `InvalidOptions`:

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

The registry is process-wide and stays set across requests, for instance under Laravel Octane, so register while your app boots, not while handling a request.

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

A data type extends `DefectiveCode\QrCode\DataTypes\DataType`: it is a readonly class that casts to its payload and parses one back. Make the constructor accept only what `parse()` accepts, so every payload it writes reads back. A name must start with a letter, use only lowercase letters and digits, and can't be a builder method. Reading tries the specific built-in types first, then your types, then `BTC`, and `Url` last:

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

`Style` holds the size, the margin, the module shape, the eye shape, the `Fill`, an optional logo and `ignoreScanLimits`. Pass the arguments by name:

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

The builder's `$size` argument sets the dot size or twice the corner radius. Other names use their class defaults, and a shape object uses its own parameters.

Check a styled code with the scanners your users have. Shapes built from separate modules are the first to fail on iPhones, and render dense codes (version 25 and up) at 400 px or more.

## Eyes

`Style`'s `eye` draws the three finder patterns. `Eye` combines a frame and a ball, `CircleEye` is a square frame with a round ball, and `ModuleEye` draws the eyes in the module shape, which is what the builder does unless you call `eye()`. See [Writing an eye shape](#writing-an-eye-shape) for your own.

With `style('leaf')`, look at the three corners:

|          `eye('square')`           |                                                  `eye('circle')`                                                   |                                                    No&nbsp;`eye()`&nbsp;call                                                    |
| :--------------------------------: | :----------------------------------------------------------------------------------------------------------------: | :-----------------------------------------------------------------------------------------------------------------------------: |
| ![Square frames and centres][leaf] | ![Square frames with round centres](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/circle-eye.png) | ![Leaf-shaped corners on the frames and centres](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/module-eye.png) |

## Colours

`Fill` paints the code. `foreground` is a `Color`, a gradient or an [`ImagePaint`](#image-paint), `background` a `Color`, and `eye`, `topLeft`, `topRight` and `bottomLeft` take an `EyeFill` with a `frame` and a `ball` paint for every eye or one of them. `Color` takes 0–255 channels and an alpha of 0–255, or `Color::hex()` with `#rgb`, `#rrggbb` or `#rrggbbaa`.

Every colour in the fill must be darker than the background, with a WCAG contrast of at least 3:1, or `Fill` throws `InsufficientContrast`, so light-on-dark codes can't be drawn. The reader still reads them and sets `inverted`. Contrast and scan limits are separate: `ignoreScanLimits` doesn't bypass the contrast check.

## Gradients

`LinearGradient` takes its stops and an angle in degrees; `RadialGradient` takes its stops, `centreX` and `centreY` (0.5) and a `radius` (0.5) as fractions of the box. A stop is an offset from 0 to 1 and a colour. A gradient needs at least two stops with offsets in ascending order, or it throws `InvalidGradient`:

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

Every built-in shape stops scanning on Apple Vision, the iPhone camera's decoder, above a certain version. Rendering a code above its shape's limit throws `ScanLimitExceeded`, which extends `UnsupportedShape`. Opaque black on a white background, without a logo, has its own, higher limits:

| Shape                 | Black on white | Colour, gradient or image | With a logo |
| --------------------- | -------------- | ------------------------- | ----------- |
| `SquareModule`        | 40             | 19                        | 19          |
| `RoundedModule`       | 40             | 20                        | 20          |
| `ClassyModule`        | 40             | 20                        | 20          |
| `ClassyRoundedModule` | 40             | 20                        | 20          |
| `LeafModule`          | 23             | 20                        | 20          |
| `BarsModule`          | 19             | 16                        | 16          |
| `SquircleModule`      | 20             | 16                        | 14          |
| `PlusModule`          | 20             | 15                        | 9           |
| `DotModule`           | 17             | 16                        | 11          |
| `ConnectedDotsModule` | 17             | 16                        | 11          |
| `GappedSquareModule`  | 17             | 16                        | 12          |
| `HexagonModule`       | 17             | 16                        | 12          |
| `VariedDotsModule`    | 17             | 17                        | 11          |
| `StarModule`          | 17             | 16                        | 10          |
| `HeartModule`         | 17             | 16                        | 10          |
| `TriangleModule`      | 17             | 16                        | 10          |
| `DiamondModule`       | 17             | 15                        | 8           |

"Black on white" means every paint is opaque black and the background is opaque white. `BarsModule` uses one figure in both directions. The `Halftone` [image style](#image-paint) stops at version 16, and [logos](#logo-limits) have their own checks. Custom shapes have no limit. ZXing reads well beyond these limits. A [Swiss QR-bill](#payments) is exempt.

Saturated solid colours, such as red, green, orange, magenta or purple, can fail iPhone scans at version 12 with error correction L or M, whatever their contrast. Use Q or H, or a different version.

To render above a limit anyway, call `ignoreScanLimits()` on the builder, or add `ignoreScanLimits: true` to the `Style`:

```php
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Encoder\Render\DotModule;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$dots = new Style(size: 600, module: new DotModule, ignoreScanLimits: true);

$svg = QrCode::style('dot', 0.8)->margin(4)->ignoreScanLimits()->generate('https://defectivecode.com');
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

Outside the range, `contrast`, `scale`, `x` and `y` throw `InvalidImage`. The paint decodes, fits and places the image when it is created, so bad bytes throw from `fromPath()`, `fromBytes()` or `new ImagePaint`, not at render time. It needs `ext-gd`.

The eyes use the same image as the dark modules. An `EyeFill` overrides them, as with any other paint, but not with the `Halftone` style, which throws `InvalidStyle` there.

| Style                   | Look                                                                                                   | Scan guard                                                                                | Shapes                                       |
| ----------------------- | ------------------------------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------- | -------------------------------------------- |
| `Texture`               | the image inside the dark modules, light modules in the background colour                              | every pixel darkened to `contrast` against the background, with a luma gap of at least 90 | all                                          |
| `Texture`, `tint: true` | the image across the whole symbol                                                                      | light pixels lifted to a luminance of 0.75 or more, and dark pixels clamped against that  | all                                          |
| `Mosaic`, ± `tint`      | pixel art, one flat colour per module                                                                  | each module's average colour, clamped the same way                                        | all                                          |
| `Halftone`              | screen print: the image around every module, with a pure black or background centre half a module wide | the tinted clamps; up to version 16                                                       | `SquareModule` only, else `UnsupportedShape` |

`Halftone` is always tinted. Tinted and `Halftone` paints reach a contrast of at most 16:1, and a higher `contrast` throws `InsufficientContrast`. The paint never rejects an image for its colours: it clamps them. A render also throws `InsufficientContrast` when black can't reach `contrast` against the background, or when the background is less than 90 luma above black.

With `tint`, light modules are painted as whole squares behind the shapes. A shape that doesn't fill its module, such as a dot, leaves the background colour around each dark module.

Check image codes with the scanners your users have. At version 20 and up, saturated images that change hue can fail iPhone scans even though every pixel passes the guard, so keep them smaller, raise `contrast` or test them on an iPhone. A `contrast` of 3 is only safe up to about version 10, and dense image codes with `DotModule` past their scan limit often fail.

SVG embeds the texture as a base64 PNG in a `<pattern>`, so the file is no longer pure vector, and libvips renders that SVG. EPS embeds it with `colorimage`.

Transparent areas of the image, `Fit::Contain`'s empty bands and the area outside a scaled image render as a plain QR: black dark modules and light modules in the background colour. `Fit::Cover` crops a wide or tall image, so a logo can lose its edges, while `Fit::Contain` keeps the whole image but shows those plain-QR bands. Square marks work best with either fit, so crop or pad a logo to a square first.

## Image input

Image paints, raster logos, `merge()` and [reading](#reading-codes) treat every image as untrusted:

- Raster images are accepted by their signature, wherever an installed engine was built with that format, trying libvips, then Imagick, then GD: PNG, JPEG, GIF, WebP, BMP, TIFF, AVIF, HEIF and HEIC, JPEG XL, JPEG 2000, ICO and CUR, PSD, PNM and PAM, QOI, DDS, Radiance HDR, OpenEXR, PCX and SGI. A TGA has no signature, so it loads only from a path ending in `.tga`.
- Vector and script formats, such as SVG, PDF, PostScript and EPS, throw `InvalidImage`. SVG logos go through [`Logo`](#logo) instead.
- The header must claim 1 to 2,048 px on each side for a paint or logo, and up to 8,192 px for reading. This is checked before decoding.
- An image is at most 16 MiB, and a JPEG may have at most 100 scans.
- Decoding in PHP that wouldn't fit in what `memory_limit` leaves throws `InvalidImage` before it starts. The native reader decodes outside that limit.
- `fromPath()` reads only local files. A URL, a stream wrapper such as `phar://` or a network share path throws `InvalidImage` without being opened, and no message echoes the path or the file's bytes. Keeping an untrusted path inside an allowed directory is still your job.
- An animated GIF or WebP uses its first frame. GD can't read an animated WebP, so without libvips or Imagick it throws `InvalidImage`.

An `ImagePaint` is fitted and placed on a 256 × 256 texture and stored as PNG bytes, so it is serializable.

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
$vector = new Style(size: 600, logo: Logo::fromSvg($svg, fallback: $bytes));

$png = Renderers::for('png')->render($matrix, $raster);
```

Compare the white space around the [same logo][source]. Both codes read `https://defectivecode.com`.

|        `$raster` (default padding)        |                                             `$tight` (no padding)                                             |
| :---------------------------------------: | :-----------------------------------------------------------------------------------------------------------: |
| ![Centred logo with a white border][logo] | ![Larger logo with no extra border](https://github.com/DefectiveCode/qrcode/raw/main/docs/examples/tight.png) |

`fromPath()`, `fromBytes()` and `fromSvg()` take the same settings. `fromPath()` reads a path ending in `.svg` as SVG:

- `scale`: the logo's longest side as a fraction of the symbol's width, quiet zone excluded, above 0 to 1 (0.2). A wide or tall logo keeps its aspect ratio.
- `padding`: the ring of extra cleared modules around the logo, 0–4 (1).

Outside the range, `scale` and `padding` throw `InvalidLogo`.

The knock-out is the smallest module-aligned rectangle around the logo, centred on the symbol's middle module and grown by `padding` modules on every side. Every module inside it is left out, alignment patterns included, on every module shape, tint and `Halftone` layer. Transparent areas of the logo show the background colour. Prefer solid shapes: fine stripes or hatching inside a logo can be mistaken for modules.

## Logo limits

Each cleared module is an error the scanner has to correct, and only High leaves enough room. Below High, a logo render throws `ScanLimitExceeded`. At High, it throws it when:

- the knock-out damages more codewords in a Reed–Solomon block than that block can correct. The message names the block and asks for a smaller `scale` or `padding`; or
- the version is above the module shape's limit with a logo, in the [scan limits](#scan-limits) table.

To render anyway, set `ignoreScanLimits`, which skips every one of these checks:

```php
use DefectiveCode\QrCode\Encoder\Render\Logo;
use DefectiveCode\QrCode\Encoder\Render\Style;

$anyway = new Style(size: 600, logo: Logo::fromPath('logo.png', scale: 0.3), ignoreScanLimits: true);
```

On `SquareModule` at High with `padding: 1`, the largest `scale` of a square logo that the damage check allows, in 0.05 steps:

| Version         | 2    | 3    | 4    | 5    | 7    | 10   |
| --------------- | ---- | ---- | ---- | ---- | ---- | ---- |
| Largest `scale` | 0.20 | 0.20 | 0.30 | 0.35 | 0.35 | 0.40 |

A knock-out that reaches a finder pattern, its separator, a timing pattern, the format or version information or the dark module throws `InvalidLogo`, and `ignoreScanLimits` can't bypass it, because error correction can't restore those modules. Version 1 is too small for the default logo: it fits only `scale` up to 1/7 with `padding: 0`. A payload short enough for version 1 needs `new EncodeOptions(ErrorCorrection::High, version: 2)` or a smaller logo.

The logo checks its own input when it is created. The knock-out checks depend on the matrix, so they run when the code renders.

## Logos on the builder

`merge()` reads a path relative to `base_path()` in Laravel, so start it with a slash, or an absolute path with `absolute: true`. `mergeString()` takes the image's bytes. The logo is `$percentage` of the output's width, margin included, at most 1, and keeps its aspect ratio:

```php
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$merged = QrCode::format('png')->size(600)->margin(4)->merge('/public/logo.png', .25)->generate('https://defectivecode.com');
$stored = QrCode::size(600)->margin(4)->mergeString(file_get_contents('logo.png'))->generate('https://defectivecode.com');
```

With no error correction chosen, a logo encodes at High and the builder grows the version until the logo fits the [logo limits](#logo-limits). An explicit `errorCorrection()` is kept, so a logo below `H` throws `ScanLimitExceeded` unless the encoder could raise the level to High at the same version.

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

JPEG, GIF, BMP and EPS have no transparency, so they flatten onto an opaque copy of the background colour. A transparent background turns solid, and translucent ink is blended over what lies beneath it.

`size` is always pixels, and `dpi` only labels the file for print. A 600 px code at 300 dpi prints 2 in wide, so pick the size as inches × dpi. WebP can't be larger than 16,383 px. EPS is vector, with a BoundingBox of `size` points.

## Engines

Each format renders on the first installed engine that can write it: libvips, then Imagick, then GD. SVG and EPS are written by the package itself. libvips loads through `jcupitt/vips`, which needs `ffi.enable=1` and a libvips with its SVG loader. Imagick needs ImageMagick 7. When no engine can write a format, `Renderers::for()` throws `UnsupportedFormat`, which extends `RuntimeException`.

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

`Renderers::engines()` lists the installed engines in that order. `Renderers::engine()` pins an engine for one format, given by name or object, and the pinned engine must be able to write it. `Renderers::register()` replaces the renderer of a format name, which then also wins over that format's objects. `Renderers::flush()` clears every pin, registration and cached engine choice, for tests and long-running processes:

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
| `eci`                  | none                      | an ECI designator from 1 to 999999, such as 26 for UTF-8; ECI 0 can't be written      |
| `boostErrorCorrection` | `true`                    | raises the level as far as the chosen version allows                                  |
| `kanji`                | `false`                   | see [Kanji](#kanji)                                                                   |
| `optimizeFor`          | `Config::current()`'s     | `Optimize::Size` or `Optimize::Speed`                                                 |

The builder's `errorCorrection()` maps `L`, `M`, `Q` and `H` to these levels, with L by default. Its `encoding()` converts the text from UTF-8 before encoding and labels it with the charset's ECI: `ISO-8859-1`, the default, needs none, and other charsets with an ECI add it, such as 4 for `ISO-8859-2`, 23 for `CP1252` or 26 for `UTF-8`. Text the charset can't hold throws `InvalidData`.

## Segments

`Mode::Auto` splits valid UTF-8 into the mix of Numeric, Alphanumeric and Byte segments, plus Kanji when you turn it on, that takes the fewest bits, then picks the smallest version that holds them. The PHP and native encoders split every input the same way.

| Input                                     | Segments                                                            |
| ----------------------------------------- | ------------------------------------------------------------------- |
| Valid UTF-8, no ECI                       | the cheapest Numeric, Alphanumeric and Byte mix, Kanji if turned on |
| Valid UTF-8 with `eci: 26`                | the cheapest Numeric, Alphanumeric and Byte mix, never Kanji        |
| Any other ECI, or bytes that aren't UTF-8 | one segment for the whole input                                     |
| A forced `mode`                           | one segment in that mode                                            |
| `optimizeFor: Optimize::Speed`            | one Numeric, Alphanumeric or Byte segment for the whole input       |

`EncodeOptions` never adds an ECI itself, so Byte segments carry the input's bytes unlabelled. Pass `eci: 26` to label them as UTF-8.

## Kanji

Kanji mode is off by default. It stores a JIS X 0208 character, which covers Japanese kana and kanji, Cyrillic, unaccented Greek and symbols such as `§ ° ±`, in 13 bits instead of two or three UTF-8 bytes. It is off because some scanners hand over the raw Shift JIS bytes, not text, and some treat any Kanji segment as a switch of the whole message to Shift JIS.

Turn it on per code with `kanji()` on the builder or `kanji: true` in `EncodeOptions`, or for every builder code with `QRCODE_KANJI=true` or the `kanji` setting. `EncodeOptions` takes it only as an argument.

```php
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$mixed = Encoders::make()->encode('Tokyo Tower 東京タワー 333m', new EncodeOptions(kanji: true));
$svg = QrCode::kanji()->margin(4)->generate('東京タワー');
```

Kanji segments are used only when every non-ASCII character is a Kanji-mode character and the result is strictly smaller, with ASCII runs around them in the other modes. If any other non-ASCII character is present, the whole input stays UTF-8, so Kanji never sits beside non-ASCII Byte segments. Kanji never combines with an ECI: it is ignored when you pass `eci`, and a forced `Mode::Kanji` with an ECI throws `InvalidOptions`.

On the builder, `kanji()` applies to text in `ISO-8859-1` or `UTF-8`, needs `Optimize::Size`, and looks only at your original text, so Japanese text needs no `encoding()` call and gets no ECI. `encoding('SHIFT-JIS')` keeps its 4.x behaviour: all-Kanji text uses Kanji mode and no ECI is added. `SJIS` and `SHIFT_JIS` add ECI 20 and encode in Byte mode.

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

`Decoders::make()` reads QR codes from image bytes through the native library, or through the [PHP reader](#php-reader) when FFI is unavailable:

```php
use DefectiveCode\QrCode\Decoder\Decoders;

$code = Decoders::make()->read(file_get_contents('qrcode.png'));
$text = $code->text;
$type = $code->type;

$codes = Decoders::make()->readAll(file_get_contents('codes.png'));
$wifi = $codes->firstWhere('text', 'WIFI:T:WPA;S:Home;P:secret;;');
```

`read()` returns the first code it finds and throws `CodeNotFound` when there is none. `readAll()` returns a `Collection` of the codes the reader detects, or an empty one: the native reader reports at most 255, and the PHP reader returns each distinct code once, ordered from the top left. An image that can't be read at all, such as a corrupt or oversized one, throws `InvalidImage` instead. Each result is a `DecodedCode`:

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

`QRCODE_DECODER`, or the `decoder` setting, selects the reader: `auto` (default) uses the native library when FFI can load it and falls back to the PHP reader, `php` forces the PHP reader, and `native` throws `NativeLibraryUnavailable` when the library can't load.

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

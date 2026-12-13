# Upgrading from simple-qrcode 4.x

`defectivecode/qrcode` keeps the 4.x fluent API: the same helper names and defaults. What changed is the engine underneath. Bacon is gone, so the bacon-typed accessors went with it, and several payload and rendering changes alter some output.

## Install

Wait for the first beta on Packagist before removing `simple-qrcode`. The `@beta` flag applies only to `defectivecode/qrcode`.

```sh
composer remove simplesoftwareio/simple-qrcode
composer require 'defectivecode/qrcode:^1.0@beta'
```

- 64-bit PHP 8.5 or newer (4.x ran on 7.2), with `ext-iconv` and `ext-mbstring`, and Composer 2.
- `illuminate/collections` 12 or 13, so a Laravel app needs Laravel 12 or newer.
- `bacon/bacon-qr-code` and `ext-gd` are no longer required.
- PNG no longer needs Imagick: the package uses libvips, then Imagick, then GD, whichever can write the format first. libvips needs `jcupitt/vips` and `ffi.enable=1`.
- The Imagick engine needs ImageMagick 7. ImageMagick 6 draws translucent gradients wrongly, 6.9.11 drops AVIF transparency and 6.9.12 ignores WebP quality, so Composer refuses to install the package next to an `ext-imagick` built on ImageMagick 6. Ubuntu 24.04 and Debian 12 ship ImageMagick 6. If `composer require` reports a conflict with `lib-imagick-imagemagick`, upgrade ImageMagick to 7 and rebuild `ext-imagick` against it, or remove `ext-imagick` so libvips or GD render instead.

## What stays the same

- Every fluent helper keeps its 4.x name and defaults: `size()` 100, `margin()` 0, `encoding()` ISO-8859-1 and error correction L. Arguments now declare scalar types, so a file with `declare(strict_types=1)` gets a `TypeError` for `size('250')`.
- `generate($text)` returns the markup, or writes it to the file you pass as its second argument. You get an `HtmlString` whenever Laravel is installed.
- The `QrCode` facade alias, and `app('qrcode')`.
- The six data-type helpers: `BTC`, `email`, `geo`, `phoneNumber`, `SMS` and `wiFi`.

## Namespaces

| 4.x                                             | Now                                                                             |
| ----------------------------------------------- | ------------------------------------------------------------------------------- |
| `SimpleSoftwareIO\QrCode\Generator`             | `DefectiveCode\QrCode\Generator`                                                |
| `SimpleSoftwareIO\QrCode\Facades\QrCode`        | `DefectiveCode\QrCode\Laravel\Facades\QrCode` (the `QrCode` alias is unchanged) |
| `SimpleSoftwareIO\QrCode\QrCodeServiceProvider` | `DefectiveCode\QrCode\Laravel\QrCodeServiceProvider`                            |
| `SimpleSoftwareIO\QrCode\DataTypes\*`           | `DefectiveCode\QrCode\DataTypes\*`                                              |

The new provider is discovered automatically, so remove any manual registration of the old one.

Data-type methods now resolve in any casing. 4.x looked up `ucfirst($method)` as a class name, so on case-sensitive filesystems `btc()`, `sms()` and `wifi()` failed.

## Removed

- `getWriter()`, `getRenderer()`, `getRendererStyle()`, `getFormatter()`, `getModule()`, `getEye()`, `getFill()` and `createColor()`. They returned bacon objects.
- The protected `createClass()` and `formatClass()`. Add data types with `DataTypes::register()`.
- `Image` and `ImageMerge`. Use `merge()` or `mergeString()` for a logo.
- The data types' `create(array)` and `DataTypeInterface`. Data types are now readonly: write `new BTC($address, $amount)`, or call `QrCode::BTC(...)` as before.

## Payload changes

| Type           | Change                                                                                                                                                                                                          |
| -------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| WiFi           | Special characters (`\ ; , : "`) are escaped and the payload ends in `;;`, so an empty config gives `WIFI:;`. `H:true` is written for a true `hidden`, and `H` is left out for false.                           |
| SMS            | The message is written as RFC 5724 `sms:<number>?body=…` (4.x wrote `&body=`), and the number and message are percent-encoded.                                                                                  |
| Email          | The address, subject and body are percent-encoded (`%20`, not `+`), and body line breaks are written as CRLF. An invalid address throws `InvalidPayload`.                                                       |
| BTC            | Query values are percent-encoded per RFC 3986 (`%20`, not `+`), and amounts are never written in exponent notation.                                                                                             |
| Phone number   | Spaces become hyphens, and `#` is escaped.                                                                                                                                                                      |
| Geo            | Coordinates must be plain decimals within ±90 and ±180, or it throws `InvalidPayload`. Floats are never written in exponent notation.                                                                           |
| Data arguments | The constructors are typed and still take numbers where 4.x did. `null` for a phone number, a geo coordinate or the BTC address now throws a `TypeError`. WiFi `hidden` goes through `FILTER_VALIDATE_BOOLEAN`. |

## Behaviour changes

| Area             | Change                                                                                                                                                                                                                                                                                                                                                                                                               |
| ---------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Logos            | `merge()` works on every format (4.x ignored it for SVG and EPS). Modules under the logo are cleared, and the builder uses error correction H unless you called `errorCorrection()`. A logo can grow the version so it fits.                                                                                                                                                                                         |
| Logo sources     | Local paths keep the `base_path()` rule and must be raster images of at most 16 MiB and 2,048 px. `merge()` of an `http` or `https` URL needs `symfony/http-client` and `symfony/http-foundation`; it refuses private networks, checks every redirect, and takes at most 5 seconds and 16 MiB. Other wrappers, such as `s3://`, `ftp://` and `data://`, now throw: read the bytes yourself and call `mergeString()`. |
| Brand logos      | `BTC`, `Crypto` and `Lightning` payloads draw their logo by default, so `QrCode::btc()` now renders version 5 at H with the Bitcoin mark. They need `ext-dom` and `ext-simplexml`. Turn them off with `'typeLogos' => false` in `config/qrcode.php`, or one type with `'typeLogoOverrides' => ['btc' => false]`.                                                                                                     |
| Scan limits      | Each module style has a maximum version: 40 for black-on-white square or rounded modules, and 19 for a square code in colour. A code above it throws `ScanLimitExceeded`. `ignoreScanLimits()` overrides it.                                                                                                                                                                                                         |
| Error correction | The default is still L, but it is raised to the highest level that fits in the same version. The symbol never grows, and it may carry more redundancy than in 4.x.                                                                                                                                                                                                                                                   |
| Contrast         | A foreground or eye colour with less than 3:1 contrast against the background throws `InsufficientContrast` when you call `generate()`. 4.x drew any colour.                                                                                                                                                                                                                                                         |
| Encoding         | Auto mode mixes numeric, alphanumeric and byte segments, so a code can be a smaller version than in 4.x. `QRCODE_OPTIMIZE_FOR=speed` restores single-mode encoding. `encoding('SHIFT-JIS')` with all-Kanji text still uses Kanji mode. Otherwise Kanji mode is off unless you call `kanji()`.                                                                                                                        |
| Charsets         | Text the chosen charset can't hold throws `InvalidData`. Call `encoding('UTF-8')` for any text.                                                                                                                                                                                                                                                                                                                      |
| Output bytes     | The decoded content is the same, but the symbol can differ in segments, version and mask. SVG has no XML prolog and uses a module-unit `viewBox`. PNG pixels differ. Compare decoded content, not bytes.                                                                                                                                                                                                             |
| Metadata         | Files name their generator as `defectivecode/qrcode https://defectivecode.com/packages/qrcode` in an SVG `<metadata>` element, PNG `Software` text, JPEG and GIF comments, the EPS `%%Creator` line and, depending on the engine, WebP, AVIF and TIFF fields. It can't be turned off.                                                                                                                                |
| Exceptions       | Bacon's exceptions are replaced by the package's own. Validation errors such as `UnknownFormat`, `InvalidPayload` and `InvalidStyle` extend `\InvalidArgumentException`. `UnsupportedFormat`, `CodeNotFound`, `NativeLibraryUnavailable` and `BinaryUnavailable` extend `\RuntimeException`. A bad `QRCODE_*` value throws `ValueError`.                                                                             |
| Image input      | `merge()`, `Logo` and `ImagePaint` take every raster format an installed engine reads. SVG, PDF, PostScript and other vector or script input is refused with `InvalidImage`, except through `Logo::fromSvg()`.                                                                                                                                                                                                       |
| Native binaries  | The native library is optional and is never downloaded at runtime. Add the `PullBinary` `post-autoload-dump` script to your app's `composer.json` to pull it. Without the library, the PHP encoder and reader run.                                                                                                                                                                                                   |

## New, additive

- **Data types**: Calendar, EPC, vCard, MeCard, Url, OneTimePassword, Upi, Crypto (Bitcoin, Litecoin, Dogecoin, Bitcoin Cash, Ethereum and EVM chains, Monero and Solana), Lightning, EthereumToken, Emvco with Pix and PromptPay, and SwissQrBill, plus WPA2-Enterprise and WPA3 Wi-Fi fields. Every type also has an immutable fluent form, such as `Email::to($address)->subject('Hi')`.
- **Formats and styles**: JPEG, GIF, WebP, AVIF, TIFF and BMP beside SVG, PNG and EPS, more module and eye shapes, gradients, image paints and logos.
- **Builder methods**: `version()`, `kanji()` and `ignoreScanLimits()`; `style()` and `eye()` also accept shape objects.
- **Blade**: the `<x-qrcode>` component.
- **Reading codes**: `Decoders::make()->read()`.
- **Registries**: `DataTypes::register()`, `Modules::register()` and `Eyes::register()` add names or override built-ins.

## Docs

The documentation is on [defectivecode.com](https://www.defectivecode.com/packages/qrcode/en). The original project's documentation domain is no longer controlled by its authors, so don't follow old links to it. The translations have been dropped.

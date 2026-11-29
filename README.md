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

A Laravel-first QR code package for PHP. It writes styled QR codes in nine formats, builds the payloads phones understand, from Wi-Fi and contacts to SEPA, Swiss QR-bills and crypto, and reads codes back from photos.

Encoding runs in pure PHP, or in a native Rust library over FFI when it can load. It keeps the simple-qrcode 4.x builder, so upgrading is mostly a namespace change.

## Example

```php
use DefectiveCode\QrCode\Generator;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;

$svg = QrCode::size(300)->margin(4)->generate('https://defectivecode.com');

$png = (new Generator)->format('png')->size(300)->margin(4)->generate('https://defectivecode.com');
```

# Installation

```sh
composer require defectivecode/qrcode
```

Upgrading from simple-qrcode 4.x? Read the [Upgrade Guide](UPGRADE.md).

## Native library

The native library is optional. Without it, or wherever FFI can't load it, the PHP encoder and the PHP reader run instead. The package never downloads it at runtime.

To pull it, add the following to your app's `composer.json`. The library is downloaded after you run `install`, `update` or `dump-autoload`. If your app already has `post-autoload-dump` scripts, add this one after them:

```json
{
    "scripts": {
        "post-autoload-dump": ["DefectiveCode\\QrCode\\Shared\\Native\\PullBinary::all"]
    }
}
```

The library is saved in the `bin/` directory of this package, and only after it matches the SHA-256 pinned in the package for its version. Make sure the libraries for both your local and production environments are pulled.

By default, `all` pulls every library we ship. We recommend scoping this down to the operating systems and architectures you need to save on bandwidth and install times:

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

# Documentation

You may read the [documentation on our website](https://www.defectivecode.com/packages/qrcode/en).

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

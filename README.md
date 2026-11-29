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

Illuminate is suggested rather than required at runtime. Testbench provides Laravel for development; no package provider or facade is registered.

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

The `fixtures` binary regenerates `tests/Fixtures/encoder.tsv`.

PNG renders with libvips when it loads (through `jcupitt/vips`, which needs `ffi.enable=1`), otherwise Imagick when the extension is loaded, otherwise GD. With none of them, `Renderers::for('png')` throws `NoRasterEngine`. Pick an engine explicitly by registering it:

```php
use DefectiveCode\QrCode\Render\Backend\VipsBackend;
use DefectiveCode\QrCode\Render\ImageRenderer;
use DefectiveCode\QrCode\Render\Renderers;

Renderers::register('png', new ImageRenderer(new VipsBackend));
```

GD throws `UnsupportedShape` for a subpath with fewer than three points, a lone hole, a hole drawn before its outline, a hole outside its outline's bounds, or a hole that overlaps another outline. A hole must also sit inside its outline's actual shape, which GD doesn't check, and outlines must not cross themselves. Use Imagick or libvips for such paths.

GD draws at up to 2,048 px and scales to the requested size, so memory grows with the output image beyond that. A render peaks at about 55 MB at 2,000 px, 150 MB at 4,000 px and 840 MB at 10,000 px, so raise `memory_limit` above PHP's default 128M before GD renders larger than about 3,000 px. Running out of memory is a fatal error, not an exception.

The Docker `dev` image and CI provide GD, Imagick and libvips, so the `imagick` and `vips` test groups run only there:

```sh
docker compose run --rm dev composer test -- --group imagick --group vips
```

The host can't load the container's Linux library or the optional engines, so run host tests with `composer test -- --exclude-group imagick --exclude-group vips --exclude-group native`.

`QRCODE_ENCODER` selects the encoder: `auto` (default) uses the native library when FFI can load it and falls back to PHP, `php` forces PHP, and `native` throws when the library can't load. `QRCODE_NATIVE_LIBRARY` overrides the library path, which defaults to `native/target/release/`.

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

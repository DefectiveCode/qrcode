# Contributing

The user manual is [`docs/en.md`](docs/en.md), which the Defective Code website renders. Keep this file for working on the package itself.

## Setup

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

Use `composer lint` and `bun --bun run format` to apply formatting. Bun is pinned in `package.json`, and formatter scripts force the Bun runtime. Keep `bun.lock` with the repository; `composer.lock` remains ignored for independent library dependency resolution.

## Docker and the native library

The Rust library in `native/` builds and tests inside the Docker `dev` service, which provides Rust 1.99.0, CMake, a C++20 compiler and PHP with FFI enabled:

```sh
docker compose build dev
docker compose run --rm dev cargo build --release --manifest-path native/Cargo.toml
docker compose run --rm dev composer test -- --group native
docker compose run --rm -w /app/native dev sh -c 'cargo test && cargo clippy --all-targets -- -D warnings && cargo fmt --check'
docker compose run --rm dev cargo run --release --manifest-path native/Cargo.toml --bin fixtures
```

`QRCODE_NATIVE_LIBRARY` overrides the library path. Without it, a build in `native/target/release/` wins over a downloaded library in `bin/`, and the first-use download is skipped. A development checkout has to rebuild `native/` after every change to the reader or the encoder.

## Fixtures

The `fixtures` binary regenerates `tests/Fixtures/encoder.tsv`, which both encoders must match, and `tests/Fixtures/kanji.tsv`, the Kanji value of every character the native encoder accepts. After it, regenerate `tests/Fixtures/reference.tsv`:

```sh
docker run --rm -v "$PWD":/app -w /app python:3.13-slim sh -c 'pip install --no-cache-dir segno==1.6.6 qrcode==8.2 && python tools/reference.py'
```

`tools/reference.py` checks every mode and error correction level at all 40 versions, and every encoded fixture row except those under an ECI other than 26, ECI 26 rows with more than one data segment or a non-Byte one, and rows with no data or an empty forced-mode segment, which stay covered by encoder parity only. Each row runs through segno 1.6.6 with its padding fix, and through python-qrcode 8.2 too when it has no Kanji or ECI, and the script stops on any disagreement. Both encoders must match the version, error correction, mask and module hash of every row.

## Test groups

The Docker `dev` image and CI provide GD, Imagick, libvips and Ghostscript, so the `imagick`, `vips`, `eps` and `docs` test groups run only there:

```sh
docker compose run --rm dev composer test -- --group imagick --group vips --group eps --group docs
```

The host can't load the container's Linux library, the optional engines or Ghostscript, so run host tests with `composer test -- --exclude-group imagick --exclude-group vips --exclude-group eps --exclude-group native --exclude-group docs`.

Replay random test order with the reported seed by adding `--random-order-seed <seed>`. CI checks both lowest and stable Composer dependency resolutions on PHP 8.5 against Laravel 12 and 13, with randomized test order.

## Documentation

`tests/DocsTest.php` runs every `php` block in `docs/en.md`, `README.md` and `UPGRADE.md` in its own process, and renders every `blade` block, inside a temporary directory seeded with `logo.png`, `logo.svg`, `photo.png`, `qrcode.png`, `codes.png` and `public/logo.png`. Keep every sample complete: its own `use` imports, no variables from another block, no `echo`, no `try`/`catch`, and no network. Shell, ini and JSON go in `sh`, `ini` and `json` blocks, and 4.x code only in `diff` blocks, since neither runs.

`tests/DocsStructureTest.php` checks what the website's renderer needs: H1 and H2 headings only for anything linked, in-page links that match those headings, absolute links everywhere else, a language on every fence, and no support or license sections, which the site appends itself.

## Tools

- `composer capabilities` prints which engine writes each format on the current system.
- `composer gallery` renders every module shape with every eye, the scan, image and logo probes, and the encoding examples as SVG and PNG on each engine, each with a description of what it shows.
- `composer logos` regenerates the bundled logos' PNG fallbacks from their SVGs.

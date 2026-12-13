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

`QRCODE_NATIVE_LIBRARY` overrides the library path. Without it, a build in `native/target/release/` wins over a pulled library in `bin/`. A development checkout has to rebuild `native/` after every change to the reader or the encoder. A local build reports the hash of `native/qrcode.h`, and the package ignores a library built from a different header.

Run `build/build.sh` on macOS from a clean checkout. Install Wrangler and `jq`. In `.env`, set `MAC_DEVELOPER_KEY` to the Developer ID Application signing identity, `MACOS_NOTARIZATION` to the `notarytool` Keychain profile, and `CLOUDFLARE_ACCOUNT_ID` and `CLOUDFLARE_API_TOKEN` for an account that can list and write objects in the `defectivecode-packages` R2 bucket.

The script refuses a version that already has files in R2. It signs both macOS libraries and waits for Apple to accept them before uploading all seven libraries, `NOTICE` and `SHA256SUMS`. It compares each download with the local file before committing `VERSION` and `SHA256SUMS`.

Open a pull request with the pins. The Windows release check downloads the pinned DLL, loads it through PHP FFI and checks its version. Wait for that check to pass before merging, then tag the merged commit.

## Fixtures

The `fixtures` binary regenerates `tests/Fixtures/encoder.tsv`, which both encoders must match, and `tests/Fixtures/kanji.tsv`, the Kanji value of every character the native encoder accepts. After it, regenerate `tests/Fixtures/reference.tsv`:

```sh
docker run --rm -v "$PWD":/app -w /app python:3.13-slim sh -c 'pip install --no-cache-dir segno==1.6.6 qrcode==8.2 && python tests/Fixtures/reference.py'
```

`tests/Fixtures/reference.py` checks every mode and error correction level at all 40 versions, and every encoded fixture row except those under an ECI other than 26, ECI 26 rows with more than one data segment or a non-Byte one, and rows with no data or an empty forced-mode segment, which stay covered by encoder parity only. Each row runs through segno 1.6.6 with its padding fix, and through python-qrcode 8.2 too when it has no Kanji or ECI, and the script stops on any disagreement. Both encoders must match the version, error correction, mask and module hash of every row.

## Test groups

The Docker `dev` image and CI provide GD, Imagick, libvips and Ghostscript, so the `imagick`, `vips` and `eps` test groups run only there:

```sh
docker compose run --rm dev composer test -- --group imagick --group vips --group eps
```

The host can't load the container's Linux library, the optional engines or Ghostscript, so run host tests with `composer test -- --exclude-group imagick --exclude-group vips --exclude-group eps --exclude-group native`.

The `scan-limits` group renders every module shape, paint and engine at its scan limit and decodes it, and checks that one version higher throws unless limits are ignored. It runs with `composer test`, and its decoding half needs the native library and the optional engines. `tests/CapabilitiesTest.php` checks which engine writes each format.

The reader's real-world photo test downloads its corpus into `.cache/corpus` the first time it runs.

Replay random test order with the reported seed by adding `--random-order-seed <seed>`. CI checks both lowest and stable Composer dependency resolutions on PHP 8.5 against Laravel 12 and 13, with randomized test order.

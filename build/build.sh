#!/bin/bash

set -e

prompt_version() {
    read -p "Enter version for this release: " VERSION
    VERSION="${VERSION#v}"
    if [ -z "$VERSION" ]; then
        echo "Error: Version cannot be empty"
        exit 1
    fi
    echo "Version set to: $VERSION"
}

require_clean_tree() {
    if [ -n "$(git status --porcelain)" ]; then
        echo "Error: Commit or remove local changes before releasing"
        exit 1
    fi
}

spaces() {
    s3cmd --host https://nyc3.digitaloceanspaces.com \
        --host-bucket "defectivecode-packages.nyc3.digitaloceanspaces.com" \
        --access_key "$SPACES_KEY" \
        --secret_key "$SPACES_SECRET" \
        "$@"
}

require_new_version() {
    local existing
    existing="$(spaces ls s3://defectivecode-packages/packages/qrcode/"$VERSION"/)"
    if [ -n "$existing" ]; then
        echo "Error: Version $VERSION is already published"
        exit 1
    fi
}

build_macos() {
    echo "Building macOS libraries..."
    for pair in "aarch64-apple-darwin:darwin-arm64" "x86_64-apple-darwin:darwin-x64"
    do
        target="${pair%%:*}"
        echo "Building: $target -> qrcode-${pair##*:}.dylib"
        (cd native && rustup target add "$target" && QRCODE_VERSION="$VERSION" cargo build --release --locked --target "$target")
        cp native/target/"$target"/release/libqrcode.dylib bin/qrcode-"${pair##*:}".dylib
    done
}

build_linux() {
    echo "Building Linux libraries via Docker..."
    docker build -t qrcode-zigbuild -f build/Dockerfile.zigbuild build
    for pair in "x86_64-unknown-linux-gnu.2.17:linux-x64" "aarch64-unknown-linux-gnu.2.17:linux-arm64" \
                "x86_64-unknown-linux-musl:linux-x64-musl" "aarch64-unknown-linux-musl:linux-arm64-musl"
    do
        target="${pair%%:*}"
        echo "Building: $target -> qrcode-${pair##*:}.so"
        docker run --rm -e QRCODE_VERSION="$VERSION" -v "$(pwd)":/io -w /io/native qrcode-zigbuild \
            sh -c "rustup target add ${target%.2.17} && cargo zigbuild --release --locked --target $target"
        cp native/target/"${target%.2.17}"/release/libqrcode.so bin/qrcode-"${pair##*:}".so
    done
}

build_windows() {
    echo "Building the Windows library via Docker..."
    docker run --rm -e QRCODE_VERSION="$VERSION" -v "$(pwd)":/io -w /io/native \
        messense/cargo-xwin@sha256:62cdd6e8b73628c7de5c166dd94e044f81ad9fe91026914ffdb9ab14293c4257 \
        sh -c "rustup target add x86_64-pc-windows-msvc && cargo xwin build --release --locked --target x86_64-pc-windows-msvc"
    cp native/target/x86_64-pc-windows-msvc/release/qrcode.dll bin/qrcode-windows-x64.dll
}

sign_macos() {
    for binary in ./bin/qrcode-darwin-*.dylib
    do
        echo "Signing: $binary"
        codesign --remove-signature "$binary"
        codesign --sign "$MAC_DEVELOPER_KEY" --timestamp --options runtime "$binary"
        zip "$binary".zip "$binary"
        xcrun notarytool submit "$binary".zip --keychain-profile "$MACOS_NOTARIZATION" --wait
        rm "$binary".zip
    done
}

checksums() {
    echo "Writing VERSION and SHA256SUMS..."
    echo "$VERSION" > ./VERSION
    (cd bin && shasum -a 256 qrcode-*) > ./SHA256SUMS
}

upload() {
    echo "Uploading to DigitalOcean Spaces..."
    spaces --acl-public sync ./bin/qrcode-* ./SHA256SUMS ./NOTICE s3://defectivecode-packages/packages/qrcode/"$VERSION"/
}

commit_pins() {
    git add VERSION SHA256SUMS
    git commit -m "Release $VERSION"
    echo "Tag this commit as v$VERSION to publish the pins."
}

cleanup() {
    echo "Cleaning up..."
    find ./bin ! -name '.gitkeep' -type f -delete
}

require_clean_tree
prompt_version
source .env
require_new_version
build_macos
build_linux
build_windows
sign_macos
checksums
upload
commit_pins
cleanup

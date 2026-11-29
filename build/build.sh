#!/bin/bash

set -e

prompt_version() {
    read -p "Enter version for this release: " VERSION
    if [ -z "$VERSION" ]; then
        echo "Error: Version cannot be empty"
        exit 1
    fi
    echo "$VERSION" > ./VERSION
    echo "Version set to: $VERSION"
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
    docker run --rm -e QRCODE_VERSION="$VERSION" -v "$(pwd)":/io -w /io/native messense/cargo-xwin \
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
    echo "Writing SHA256SUMS..."
    (cd bin && shasum -a 256 qrcode-*) > ./SHA256SUMS
}

upload() {
    echo "Uploading to DigitalOcean Spaces..."
    s3cmd --host https://nyc3.digitaloceanspaces.com \
        --host-bucket "defectivecode-packages.nyc3.digitaloceanspaces.com" \
        --acl-public \
        --access_key "$SPACES_KEY" \
        --secret_key "$SPACES_SECRET" \
        sync ./bin/qrcode-* ./SHA256SUMS s3://defectivecode-packages/packages/qrcode/"$VERSION"/
}

cleanup() {
    echo "Cleaning up..."
    find ./bin ! -name '.gitkeep' -type f -delete
}

# Main
prompt_version
source .env
build_macos
build_linux
build_windows
sign_macos
checksums
upload
cleanup

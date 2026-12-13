#!/bin/bash

set -eo pipefail

libraries=(bin/qrcode-darwin-{arm64,x64}.dylib bin/qrcode-linux-{arm64,x64}{,-musl}.so bin/qrcode-windows-x64.dll)
artifacts=("${libraries[@]}" NOTICE SHA256SUMS)

prompt_version() {
    read -rp "Enter version for this release: " VERSION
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

require_new_version() {
    local objects
    objects="$(curl -fsS --get "https://api.cloudflare.com/client/v4/accounts/$CLOUDFLARE_ACCOUNT_ID/r2/buckets/defectivecode-packages/objects" \
        --header @- --data-urlencode "prefix=packages/qrcode/$VERSION/" --data "per_page=1" \
        <<< "Authorization: Bearer $CLOUDFLARE_API_TOKEN")"
    jq -e '.success == true and (.result | type == "array")' <<< "$objects" > /dev/null
    if jq -e '.result != []' <<< "$objects" > /dev/null; then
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
        (
            cd native
            rustup target add "$target"
            export CARGO_ENCODED_RUSTFLAGS="--remap-path-prefix=${CARGO_HOME:-$HOME/.cargo}=/cargo"
            QRCODE_VERSION="$VERSION" cargo build --release --locked --target "$target"
        )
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
    local result
    for binary in ./bin/qrcode-darwin-{arm64,x64}.dylib
    do
        echo "Signing: $binary"
        codesign --remove-signature "$binary"
        install_name_tool -id "@rpath/${binary##*/}" "$binary"
        codesign --sign "$MAC_DEVELOPER_KEY" --timestamp --options runtime "$binary"
        codesign --verify --strict "$binary"
        zip "$binary".zip "$binary"
        result="$(xcrun notarytool submit "$binary".zip --keychain-profile "$MACOS_NOTARIZATION" --wait --output-format json)"
        echo "$result"
        jq -e '.status == "Accepted"' <<< "$result" > /dev/null
        rm "$binary".zip
    done
}

checksums() {
    echo "Writing VERSION and SHA256SUMS..."
    echo "$VERSION" > ./VERSION
    (cd bin && shasum -a 256 "${libraries[@]##*/}") > ./SHA256SUMS
}

upload() {
    echo "Uploading to Cloudflare R2..."
    export CLOUDFLARE_ACCOUNT_ID CLOUDFLARE_API_TOKEN
    for file in "${artifacts[@]}"
    do
        bun run --bun wrangler r2 object put "defectivecode-packages/packages/qrcode/$VERSION/${file##*/}" \
            --remote --file "$file" \
            --content-type "$(file -b --mime-type "$file")" \
            --cache-control "public, max-age=604800, no-transform"
    done
}

verify_downloads() {
    echo "Verifying downloads..."
    for file in "${artifacts[@]}"
    do
        curl -fsS "https://downloads.defectivecode.com/packages/qrcode/$VERSION/${file##*/}" | cmp - "$file"
    done
}

commit_pins() {
    git add VERSION SHA256SUMS
    git commit -m "Release $VERSION"
    echo "Open a pull request for the pins. After the Windows DLL check passes, tag the merged commit as v$VERSION."
}

cleanup() {
    echo "Cleaning up..."
    rm "${libraries[@]}"
}

require_clean_tree
prompt_version
source .env
: "${CLOUDFLARE_ACCOUNT_ID:?}" "${CLOUDFLARE_API_TOKEN:?}"
: "${MAC_DEVELOPER_KEY:?}" "${MACOS_NOTARIZATION:?}"
bun run --bun wrangler --version
require_new_version
build_macos
build_linux
build_windows
sign_macos
checksums
upload
verify_downloads
commit_pins
cleanup

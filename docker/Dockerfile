FROM rust:1.99.0-slim-trixie AS rust
RUN rustup component add clippy rustfmt

FROM php:8.5-cli-trixie
RUN apt-get update && apt-get install -y --no-install-recommends gcc g++ cmake libc6-dev libffi-dev libzip-dev git unzip \
        libpng-dev zlib1g-dev libjpeg-dev libwebp-dev libavif-dev libmagickwand-dev libvips42t64 \
        libheif-plugin-aomenc ghostscript locales \
    && localedef -i de_DE -c -f UTF-8 de_DE.UTF-8 \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-avif \
    && docker-php-ext-install ffi gd zip \
    && pecl install imagick \
    && docker-php-ext-enable imagick \
    && echo 'ffi.enable=1' > "$PHP_INI_DIR/conf.d/ffi.ini" \
    && rm -rf /var/lib/apt/lists/* /tmp/pear
COPY --from=rust /usr/local/cargo /usr/local/cargo
COPY --from=rust /usr/local/rustup /usr/local/rustup
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV RUSTUP_HOME=/usr/local/rustup CARGO_HOME=/usr/local/cargo PATH=/usr/local/cargo/bin:$PATH
WORKDIR /app

<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Native;

use DefectiveCode\QrCode\Exceptions\BinaryUnavailable;

class PullBinary
{
    public const string URL = 'https://downloads.defectivecode.com/packages/qrcode/';

    protected const int TIMEOUT = 30;

    public function __construct(protected string $root = __DIR__.'/../../..') {}

    /**
     * @param  array<mixed>  $arguments
     */
    public static function __callStatic(string $name, array $arguments): void
    {
        array_map((new self)->pull(...), Platform::named($name));
    }

    public function path(Platform $platform): string
    {
        return $this->root.'/bin/'.$platform->file();
    }

    public function version(): ?string
    {
        return is_file($this->root.'/VERSION') ? trim((string) file_get_contents($this->root.'/VERSION')) : null;
    }

    public function pull(Platform $platform): string
    {
        $checksum = $this->checksum($platform);
        $path = $this->path($platform);

        if (is_file($path) && hash_equals($checksum, (string) hash_file('sha256', $path))) {
            echo "The QR code library for {$platform->value} is up to date.\n";

            return $path;
        }

        if (! is_writable(dirname($path))) {
            throw BinaryUnavailable::unwritable(dirname($path));
        }

        echo "Downloading the QR code library for {$platform->value}.\n";

        $bytes = $this->download($platform);

        if (! hash_equals($checksum, hash('sha256', $bytes))) {
            throw BinaryUnavailable::checksum($platform);
        }

        $temporary = tempnam(dirname($path), 'qrcode');

        if ($temporary === false || @file_put_contents($temporary, $bytes) !== strlen($bytes) || ! chmod($temporary, 0644) || ! @rename($temporary, $path)) {
            throw BinaryUnavailable::unwritable(dirname($path));
        }

        return $path;
    }

    protected function download(Platform $platform): string
    {
        $url = $this->url().$this->version().'/'.$platform->file();

        return @file_get_contents($url, context: stream_context_create(['http' => ['timeout' => self::TIMEOUT]])) ?: throw BinaryUnavailable::download($url);
    }

    protected function url(): string
    {
        return self::URL;
    }

    protected function checksum(Platform $platform): string
    {
        $lines = is_file($this->root.'/SHA256SUMS') ? file($this->root.'/SHA256SUMS', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];

        return array_column(array_map(fn (string $line) => explode('  ', $line), $lines ?: []), 0, 1)[$platform->file()] ?? throw BinaryUnavailable::unpinned($platform);
    }
}

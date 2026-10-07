<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Native;

use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Exceptions\BinaryUnavailable;

class Binary
{
    public const string URL = 'https://downloads.defectivecode.com/packages/qrcode/';

    public function __construct(
        protected string $root = __DIR__.'/../../..',
        protected ?string $url = null,
        protected int $timeout = 30,
    ) {}

    /**
     * @param  array<mixed>  $arguments
     */
    public static function __callStatic(string $name, array $arguments): void
    {
        collect(Platform::named($name))->each(fn (Platform $platform) => (new self)->pull($platform));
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
            return $path;
        }

        if (! is_writable(dirname($path))) {
            throw BinaryUnavailable::unwritable(dirname($path));
        }

        $bytes = $this->download($platform);

        if (! hash_equals($checksum, hash('sha256', $bytes))) {
            throw BinaryUnavailable::checksum($platform);
        }

        $temporary = (string) tempnam(dirname($path), 'qrcode');
        file_put_contents($temporary, $bytes);
        rename($temporary, $path);

        return $path;
    }

    public function once(Platform $platform): bool
    {
        $marker = sys_get_temp_dir().'/defectivecode-qrcode-'.hash('xxh3', $this->root.$this->version().$platform->value);

        if ($this->version() === null || file_exists($marker) || ! is_writable(dirname($this->path($platform)))) {
            return false;
        }

        touch($marker);

        return Rescue::from(BinaryUnavailable::class, fn () => is_file($this->pull($platform)), false);
    }

    protected function download(Platform $platform): string
    {
        $url = ($this->url ?? Config::current()->downloadUrl).$this->version().'/'.$platform->file();

        return @file_get_contents($url, context: stream_context_create(['http' => ['timeout' => $this->timeout]])) ?: throw BinaryUnavailable::download($url);
    }

    protected function checksum(Platform $platform): string
    {
        $lines = $this->version() !== null && is_file($this->root.'/SHA256SUMS') ? file($this->root.'/SHA256SUMS', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];

        return array_column(array_map(fn (string $line) => explode('  ', $line), $lines ?: []), 0, 1)[$platform->file()] ?? throw BinaryUnavailable::unpinned($platform);
    }
}

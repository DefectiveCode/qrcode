<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Native;

use FFI;
use FFI\Exception;
use Composer\InstalledVersions;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Exceptions\NativeLibraryUnavailable;

class Library
{
    public const string SCOPE = 'DEFECTIVECODE_QRCODE';

    /** @var array<string, FFI> */
    protected static array $opened = [];

    /** @var array<string, FFI|null> */
    protected static array $loaded = [];

    public static function open(?string $library = null): FFI
    {
        $path = static::path($library);

        return self::$opened[$path] ??= static::define($path);
    }

    public static function load(?string $library = null): ?FFI
    {
        $path = static::path($library);

        if (! array_key_exists($path, self::$loaded)) {
            self::$loaded[$path] = static::scoped() ?? static::attempt($path);
        }

        return self::$loaded[$path];
    }

    public static function preload(?string $library = null): FFI
    {
        $path = static::path($library);
        $header = (string) tempnam(sys_get_temp_dir(), 'qrcode');
        file_put_contents($header, sprintf("#define FFI_SCOPE \"%s\"\n#define FFI_LIB \"%s\"\n%s", self::SCOPE, $path, static::header()));

        try {
            return FFI::load($header) ?? throw NativeLibraryUnavailable::at($path);
        } finally {
            unlink($header);
        }
    }

    public static function scoped(): ?FFI
    {
        $ffi = extension_loaded('ffi') ? Rescue::from(Exception::class, fn () => FFI::scope(self::SCOPE)) : null;

        return $ffi !== null && static::current($ffi) ? $ffi : null;
    }

    public static function path(?string $library = null): string
    {
        $platform = Platform::current();

        return $library ?? match (true) {
            $platform === null, is_file(static::built()) => static::built(),
            default => static::binary()->path($platform),
        };
    }

    protected static function define(string $path): FFI
    {
        $ffi = static::loadable($path)
            ? FFI::cdef(static::header(), $path)
            : throw NativeLibraryUnavailable::at($path);

        return static::current($ffi) ? $ffi : throw NativeLibraryUnavailable::version($path, $ffi->qr_version(), static::release() ?? static::development());
    }

    protected static function attempt(string $path): ?FFI
    {
        return Rescue::from([NativeLibraryUnavailable::class, Exception::class], fn () => static::open($path));
    }

    protected static function current(FFI $ffi): bool
    {
        return in_array($ffi->qr_version(), [static::release(), static::development()], true);
    }

    protected static function release(): ?string
    {
        $version = static::binary()->version();

        return $version === ltrim(static::installed(), 'v') ? $version : null;
    }

    protected static function installed(): string
    {
        return (string) InstalledVersions::getPrettyVersion('defectivecode/qrcode');
    }

    protected static function development(): string
    {
        return 'dev-'.hash('fnv1a64', static::header());
    }

    protected static function binary(): PullBinary
    {
        return new PullBinary;
    }

    protected static function built(): string
    {
        return dirname(__DIR__, 3).'/native/target/release/'.match (PHP_OS_FAMILY) {
            'Darwin' => 'libqrcode.dylib',
            'Windows' => 'qrcode.dll',
            default => 'libqrcode.so',
        };
    }

    protected static function header(): string
    {
        return (string) file_get_contents(dirname(__DIR__, 3).'/native/qrcode.h');
    }

    protected static function loadable(string $path): bool
    {
        return static::enabled() && is_file($path);
    }

    protected static function enabled(): bool
    {
        return extension_loaded('ffi') && static::permitted(strtolower((string) ini_get('ffi.enable')));
    }

    protected static function permitted(string $setting): bool
    {
        return match ($setting) {
            '1', 'on', 'true', 'yes' => true,
            'preload' => PHP_SAPI === 'cli',
            default => false,
        };
    }
}

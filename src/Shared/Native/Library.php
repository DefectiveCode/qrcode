<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Native;

use FFI;
use FFI\Exception;
use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Exceptions\NativeLibraryUnavailable;

class Library
{
    public const string SCOPE = 'DEFECTIVECODE_QRCODE';

    /** @var array<string, FFI> */
    protected static array $opened = [];

    public static function open(): FFI
    {
        return self::$opened[static::path()] ??= static::define();
    }

    public static function load(): ?FFI
    {
        return static::scoped() ?? static::attempt() ?? (static::fetch(Config::current()) ? static::attempt() : null);
    }

    public static function preload(): FFI
    {
        $header = (string) tempnam(sys_get_temp_dir(), 'qrcode');
        file_put_contents($header, sprintf("#define FFI_SCOPE \"%s\"\n#define FFI_LIB \"%s\"\n%s", self::SCOPE, static::path(), static::header()));

        try {
            return FFI::load($header) ?? throw NativeLibraryUnavailable::at(static::path());
        } finally {
            unlink($header);
        }
    }

    public static function scoped(): ?FFI
    {
        return extension_loaded('ffi') ? Rescue::from(Exception::class, fn () => FFI::scope(self::SCOPE)) : null;
    }

    public static function path(): string
    {
        $platform = Platform::current();

        return Config::current()->library ?? match (true) {
            $platform === null, is_file(static::built()) => static::built(),
            default => static::binary()->path($platform),
        };
    }

    protected static function define(): FFI
    {
        $ffi = static::loadable()
            ? FFI::cdef(static::header(), static::path())
            : throw NativeLibraryUnavailable::at(static::path());

        return static::current($ffi) ? $ffi : throw NativeLibraryUnavailable::version(static::path(), $ffi->qr_version(), static::binary()->version());
    }

    protected static function attempt(): ?FFI
    {
        return Rescue::from([NativeLibraryUnavailable::class, Exception::class], static::open(...));
    }

    protected static function current(FFI $ffi): bool
    {
        $platform = Platform::current();

        return $platform === null || static::path() !== static::binary()->path($platform) || $ffi->qr_version() === static::binary()->version();
    }

    protected static function fetch(Config $config): bool
    {
        $platform = Platform::current();

        if ($platform === null || ! $config->download || $config->library !== null || ! static::enabled() || is_file(static::built())) {
            return false;
        }

        return static::binary()->once($platform);
    }

    protected static function binary(): Binary
    {
        return new Binary(url: Config::current()->downloadUrl, timeout: Config::current()->downloadTimeout);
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

    protected static function loadable(): bool
    {
        return static::enabled() && is_file(static::path());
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

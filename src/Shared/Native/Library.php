<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Native;

use FFI;
use FFI\Exception;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Exceptions\NativeLibraryUnavailable;

class Library
{
    /** @var array<string, FFI> */
    protected static array $opened = [];

    public static function open(): FFI
    {
        return static::$opened[self::path()] ??= self::loadable()
            ? FFI::cdef((string) file_get_contents(dirname(__DIR__, 3).'/native/qrcode.h'), self::path())
            : throw NativeLibraryUnavailable::at(self::path());
    }

    public static function load(): ?FFI
    {
        return Rescue::from([NativeLibraryUnavailable::class, Exception::class], self::open(...));
    }

    public static function path(): string
    {
        return getenv('QRCODE_NATIVE_LIBRARY') ?: dirname(__DIR__, 3).'/native/target/release/'.match (PHP_OS_FAMILY) {
            'Darwin' => 'libqrcode.dylib',
            'Windows' => 'qrcode.dll',
            default => 'libqrcode.so',
        };
    }

    protected static function loadable(): bool
    {
        return extension_loaded('ffi') && self::permitted(strtolower((string) ini_get('ffi.enable'))) && is_file(self::path());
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

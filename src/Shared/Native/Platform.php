<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Native;

use DefectiveCode\QrCode\Exceptions\BinaryUnavailable;

enum Platform: string
{
    case DarwinArm64 = 'darwin-arm64';
    case DarwinX64 = 'darwin-x64';
    case LinuxArm64 = 'linux-arm64';
    case LinuxX64 = 'linux-x64';
    case LinuxArm64Musl = 'linux-arm64-musl';
    case LinuxX64Musl = 'linux-x64-musl';
    case WindowsX64 = 'windows-x64';

    public static function current(): ?self
    {
        /** @var self|null $current */
        static $current;

        return $current ??= self::for(PHP_OS_FAMILY, php_uname('m'), PHP_OS_FAMILY === 'Linux' && self::musl());
    }

    public static function musl(string $maps = '/proc/self/maps'): bool
    {
        return str_contains((string) @file_get_contents($maps), '/ld-musl-');
    }

    public static function for(string $family, string $machine, bool $musl = false): ?self
    {
        $architecture = match (strtolower($machine)) {
            'arm64', 'aarch64' => 'arm64',
            'x64', 'amd64', 'x86_64' => 'x64',
            default => null,
        };

        return $architecture === null ? null : self::tryFrom(strtolower($family).'-'.$architecture.($musl ? '-musl' : ''));
    }

    /**
     * @return list<self>
     */
    public static function named(string $name): array
    {
        return match ($name) {
            'all' => self::cases(),
            'current' => [self::current() ?? throw BinaryUnavailable::platform(PHP_OS_FAMILY.'-'.php_uname('m'))],
            default => [self::tryFrom($name) ?? throw BinaryUnavailable::platform($name)],
        };
    }

    public function file(): string
    {
        return 'qrcode-'.$this->value.match ($this) {
            self::DarwinArm64, self::DarwinX64 => '.dylib',
            self::WindowsX64 => '.dll',
            default => '.so',
        };
    }
}

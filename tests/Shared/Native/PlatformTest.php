<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Shared\Native;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Shared\Native\Platform;
use DefectiveCode\QrCode\Exceptions\BinaryUnavailable;

class PlatformTest extends TestCase
{
    public function testItNamesEachSupportedHost(): void
    {
        $this->assertSame(
            [Platform::DarwinArm64, Platform::LinuxArm64, Platform::LinuxX64Musl, Platform::WindowsX64],
            [Platform::for('Darwin', 'arm64'), Platform::for('Linux', 'aarch64'), Platform::for('Linux', 'x86_64', musl: true), Platform::for('Windows', 'AMD64')],
        );
    }

    public function testItHasNoBinaryForOtherHosts(): void
    {
        $this->assertSame([null, null, null], [Platform::for('Windows', 'ARM64'), Platform::for('BSD', 'amd64'), Platform::for('Linux', 'i686')]);
    }

    public function testItReadsMuslFromTheLoaderTheProcessMapped(): void
    {
        $maps = (string) tempnam(sys_get_temp_dir(), 'qrcode-maps');
        file_put_contents($maps, "7f0000000000-7f0000001000 r-xp 00000000 00:00 0 /usr/lib/x86_64-linux-gnu/libc.so.6\n");
        $glibc = Platform::musl($maps);
        file_put_contents($maps, "7f0000000000-7f0000001000 r-xp 00000000 00:00 0 /lib/ld-musl-x86_64.so.1\n");
        $musl = Platform::musl($maps);
        unlink($maps);

        $this->assertSame([false, true, false], [$glibc, $musl, Platform::musl($maps)]);
    }

    public function testItNamesTheFileForEachPlatform(): void
    {
        $this->assertSame(
            ['qrcode-darwin-arm64.dylib', 'qrcode-linux-x64-musl.so', 'qrcode-windows-x64.dll'],
            [Platform::DarwinArm64->file(), Platform::LinuxX64Musl->file(), Platform::WindowsX64->file()],
        );
    }

    public function testItResolvesAllTheCurrentHostOrOnePlatformByName(): void
    {
        Platform::current() ?? $this->markTestSkipped('No binary is built for this host.');

        $this->assertSame([Platform::cases(), [Platform::current()], [Platform::LinuxX64Musl]], [Platform::named('all'), Platform::named('current'), Platform::named('linux-x64-musl')]);

        $this->expectException(BinaryUnavailable::class);
        $this->expectExceptionMessage('No native QR code library is built for [sparc].');

        Platform::named('sparc');
    }
}

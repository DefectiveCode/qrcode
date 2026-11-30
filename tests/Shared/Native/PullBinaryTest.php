<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Shared\Native;

use Closure;
use Throwable;
use Illuminate\Filesystem\Filesystem;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Shared\Native\Platform;
use DefectiveCode\QrCode\Shared\Native\PullBinary;
use DefectiveCode\QrCode\Exceptions\BinaryUnavailable;

class PullBinaryTest extends TestCase
{
    protected const string BYTES = "\x7fELF native library";

    protected string $root;

    protected PullBinary $binary;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/qrcode-pull-'.uniqid('', true);
        $this->binary = new class($this->root) extends PullBinary
        {
            protected function url(): string
            {
                return 'file://'.$this->root.'/cdn/';
            }
        };
        $this->release('1.0.0', self::BYTES);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->root);

        parent::tearDown();
    }

    public function testItWritesADownloadThatMatchesThePin(): void
    {
        $this->expectOutputRegex('/QR code library for linux-x64-musl/');

        $this->assertSame($this->root.'/bin/qrcode-linux-x64-musl.so', $this->binary->pull(Platform::LinuxX64Musl));
        $this->assertSame([$this->root.'/bin/qrcode-linux-x64-musl.so'], glob($this->root.'/bin/*'));
        $this->assertStringEqualsFile($this->root.'/bin/qrcode-linux-x64-musl.so', self::BYTES);
    }

    public function testItWritesALibraryEveryUserCanRead(): void
    {
        $this->expectOutputRegex('/QR code library for linux-x64-musl/');

        $this->assertSame(0644, fileperms($this->binary->pull(Platform::LinuxX64Musl)) & 0777);
    }

    public function testItRejectsADownloadThatDoesNotMatchThePin(): void
    {
        $this->expectOutputRegex('/QR code library for linux-x64-musl/');

        file_put_contents($this->root.'/cdn/1.0.0/qrcode-linux-x64-musl.so', "\x7fELF native librarz");

        $this->assertSame(BinaryUnavailable::checksum(Platform::LinuxX64Musl)->getMessage(), $this->failure(fn () => $this->binary->pull(Platform::LinuxX64Musl)));
        $this->assertSame([], glob($this->root.'/bin/*'));
    }

    public function testItKeepsAVerifiedFileWithoutDownloading(): void
    {
        $this->expectOutputString("Downloading the QR code library for linux-x64-musl.\nThe QR code library for linux-x64-musl is up to date.\n");

        $this->binary->pull(Platform::LinuxX64Musl);
        unlink($this->root.'/cdn/1.0.0/qrcode-linux-x64-musl.so');

        $this->assertSame($this->root.'/bin/qrcode-linux-x64-musl.so', $this->binary->pull(Platform::LinuxX64Musl));
    }

    public function testItReplacesAFileFromAnOlderPin(): void
    {
        $this->expectOutputRegex('/QR code library for linux-x64-musl/');

        $this->binary->pull(Platform::LinuxX64Musl);
        $this->release('1.1.0', "\x7fELF newer library");

        $this->binary->pull(Platform::LinuxX64Musl);

        $this->assertStringEqualsFile($this->root.'/bin/qrcode-linux-x64-musl.so', "\x7fELF newer library");
    }

    public function testItRefusesAnUnwritableDirectoryBeforeDownloadingAndAFileTheCdnLacks(): void
    {
        $this->expectOutputString("Downloading the QR code library for linux-x64-musl.\n");

        rmdir($this->root.'/bin');
        $unwritable = $this->failure(fn () => $this->binary->pull(Platform::LinuxX64Musl));
        mkdir($this->root.'/bin');
        unlink($this->root.'/cdn/1.0.0/qrcode-linux-x64-musl.so');

        $this->assertSame(
            [BinaryUnavailable::unwritable($this->root.'/bin')->getMessage(), BinaryUnavailable::download('file://'.$this->root.'/cdn/1.0.0/qrcode-linux-x64-musl.so')->getMessage()],
            [$unwritable, $this->failure(fn () => $this->binary->pull(Platform::LinuxX64Musl))],
        );
    }

    public function testItIsUnpinnedOnABranchWithoutAReleaseAndForAPlatformTheReleaseLacks(): void
    {
        $unpinned = BinaryUnavailable::unpinned(Platform::LinuxX64Musl)->getMessage();
        $windows = $this->failure(fn () => $this->binary->pull(Platform::WindowsX64));
        unlink($this->root.'/VERSION');
        unlink($this->root.'/SHA256SUMS');

        $this->assertSame(
            [BinaryUnavailable::unpinned(Platform::WindowsX64)->getMessage(), $unpinned, []],
            [$windows, $this->failure(fn () => $this->binary->pull(Platform::LinuxX64Musl)), glob($this->root.'/bin/*')],
        );
    }

    public function testItThrowsWhenTheDownloadCannotBeMovedIntoPlace(): void
    {
        $this->expectOutputRegex('/QR code library for linux-x64-musl/');

        mkdir($this->root.'/bin/qrcode-linux-x64-musl.so');

        $this->assertSame(BinaryUnavailable::unwritable($this->root.'/bin')->getMessage(), $this->failure(fn () => $this->binary->pull(Platform::LinuxX64Musl)));
    }

    public function testItRejectsAnUnknownComposerScript(): void
    {
        $this->expectException(BinaryUnavailable::class);
        $this->expectExceptionMessage('No native QR code library is built for [sparc].');

        PullBinary::__callStatic('sparc', []);
    }

    protected function release(string $version, string $bytes): void
    {
        (new Filesystem)->ensureDirectoryExists($this->root.'/bin');
        (new Filesystem)->ensureDirectoryExists($this->root.'/cdn/'.$version);
        file_put_contents($this->root.'/cdn/'.$version.'/qrcode-linux-x64-musl.so', $bytes);
        file_put_contents($this->root.'/VERSION', $version."\n");
        file_put_contents($this->root.'/SHA256SUMS', hash('sha256', $bytes)."  qrcode-linux-x64-musl.so\n");
    }

    /**
     * @param  Closure(): string  $attempt
     */
    protected function failure(Closure $attempt): string
    {
        return Rescue::from(BinaryUnavailable::class, $attempt, fn (Throwable $exception) => $exception->getMessage());
    }
}

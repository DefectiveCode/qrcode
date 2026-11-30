<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Laravel\Console;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use DefectiveCode\QrCode\Shared\Native\Binary;
use DefectiveCode\QrCode\Shared\Native\Platform;
use DefectiveCode\QrCode\Tests\Laravel\TestCase;
use DefectiveCode\QrCode\Exceptions\BinaryUnavailable;

class DownloadBinaryTest extends TestCase
{
    protected string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/qrcode-download-'.bin2hex((string) random_bytes(8));
        (new Filesystem)->ensureDirectoryExists($this->root.'/bin');
        (new Filesystem)->ensureDirectoryExists($this->root.'/cdn/1.0.0');
        file_put_contents($this->root.'/VERSION', "1.0.0\n");
        collect(Platform::cases())->each(fn (Platform $platform) => file_put_contents($this->root.'/cdn/1.0.0/'.$platform->file(), $platform->value));
        file_put_contents($this->root.'/SHA256SUMS', collect(Platform::cases())->map(fn (Platform $platform) => hash('sha256', $platform->value).'  '.$platform->file())->implode("\n"));
        $this->instance(Binary::class, new Binary($this->root, 'file://'.$this->root.'/cdn/'));
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->root);

        parent::tearDown();
    }

    public function testItDownloadsTheNamedPlatforms(): void
    {
        $this->assertSame(0, Artisan::call('qrcode:download', ['platforms' => ['linux-x64-musl', 'linux-x64-musl']]));
        $this->assertSame(1, substr_count(Artisan::output(), 'linux-x64-musl verified at '.$this->root.'/bin/qrcode-linux-x64-musl.so.'));
        $this->assertSame([$this->root.'/bin/qrcode-linux-x64-musl.so'], glob($this->root.'/bin/*'));
    }

    public function testItThrowsForAnUnknownPlatform(): void
    {
        $this->expectException(BinaryUnavailable::class);
        $this->expectExceptionMessage('No native QR code library is built for [sparc].');

        Artisan::call('qrcode:download', ['platforms' => ['sparc']]);
    }

    public function testItDownloadsTheCurrentPlatformByDefault(): void
    {
        $platform = Platform::current() ?? $this->markTestSkipped('No binary is built for this host.');

        $this->assertSame(0, Artisan::call('qrcode:download'));
        $this->assertStringEqualsFile($this->root.'/bin/'.$platform->file(), $platform->value);
    }
}

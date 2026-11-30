<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Shared\Native;

use FFI;
use DefectiveCode\QrCode\Config;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Shared\Native\Binary;
use DefectiveCode\QrCode\Shared\Native\Library;
use DefectiveCode\QrCode\Shared\Native\Platform;
use DefectiveCode\QrCode\Exceptions\NativeLibraryUnavailable;

class LibraryTest extends TestCase
{
    protected string $root;

    protected Library $library;

    protected Platform $platform;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/qrcode-library-'.bin2hex((string) random_bytes(8));
        $this->platform = Platform::current() ?? $this->markTestSkipped('No binary is built for this host.');
        $this->library = new class extends Library
        {
            public static string $root;

            protected static function binary(): Binary
            {
                return new Binary(self::$root, Config::current()->downloadUrl, Config::current()->downloadTimeout);
            }

            protected static function built(): string
            {
                return self::$root.'/native/target/release/libqrcode.so';
            }
        };
        $this->library::$root = $this->root;
        (new Filesystem)->ensureDirectoryExists($this->root.'/bin');
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->root);

        parent::tearDown();
    }

    public function testTheConfiguredLibraryWins(): void
    {
        Config::use(Config::current()->with(library: '/custom/libqrcode.so'));

        $this->assertSame(['/custom/libqrcode.so', '/custom/libqrcode.so'], [Library::path(), $this->library::path()]);
    }

    #[Group('native')]
    public function testItOpensEachLibraryOnce(): void
    {
        $this->assertSame(Library::open(), Library::open());
    }

    #[Group('native')]
    public function testItRemovesThePreloadHeader(): void
    {
        $temporary = glob(sys_get_temp_dir().'/qrcode*');

        $this->assertInstanceOf(FFI::class, Library::preload());
        $this->assertSame($temporary, glob(sys_get_temp_dir().'/qrcode*'));
    }

    #[Group('native')]
    public function testItReplacesABinaryItCannotLoad(): void
    {
        $this->release('dev', (string) file_get_contents(Library::path()));
        file_put_contents($this->root.'/bin/'.$this->platform->file(), "\x7fELF stale library");
        Config::use(Config::current()->with(download: true, downloadUrl: 'file://'.$this->root.'/cdn/'));

        $this->assertInstanceOf(FFI::class, $this->library::load());
        $this->assertFileEquals(Library::path(), $this->root.'/bin/'.$this->platform->file());
    }

    #[Group('native')]
    public function testItDownloadsOnFirstUseOnlyWhenDownloadIsOn(): void
    {
        $this->release('dev', (string) file_get_contents(Library::path()));
        Config::use(Config::current()->with(download: false, downloadUrl: 'file://'.$this->root.'/cdn/'));
        $off = [$this->library::load(), is_file($this->root.'/bin/'.$this->platform->file())];
        Config::use(Config::current()->with(download: true));

        $this->assertSame([null, false], $off);
        $this->assertInstanceOf(FFI::class, $this->library::load());
        $this->assertFileExists($this->root.'/bin/'.$this->platform->file());
    }

    #[Group('native')]
    public function testItRejectsADownloadedBinaryFromAnotherVersion(): void
    {
        copy(Library::path(), $this->root.'/bin/'.$this->platform->file());
        file_put_contents($this->root.'/VERSION', "1.0.0\n");

        $this->assertNull($this->library::load());
        $this->expectException(NativeLibraryUnavailable::class);
        $this->expectExceptionMessage(sprintf('The native QR code library at [%s] is version [dev], not [1.0.0].', $this->root.'/bin/'.$this->platform->file()));

        $this->library::open();
    }

    protected function release(string $version, string $bytes): void
    {
        (new Filesystem)->ensureDirectoryExists($this->root.'/cdn/'.$version);
        file_put_contents($this->root.'/cdn/'.$version.'/'.$this->platform->file(), $bytes);
        file_put_contents($this->root.'/VERSION', $version."\n");
        file_put_contents($this->root.'/SHA256SUMS', hash('sha256', $bytes).'  '.$this->platform->file()."\n");
    }
}

<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Shared\Native;

use FFI;
use DefectiveCode\QrCode\Config;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Shared\Native\Library;
use DefectiveCode\QrCode\Shared\Native\PullBinary;
use DefectiveCode\QrCode\Exceptions\NativeLibraryUnavailable;

class LibraryTest extends TestCase
{
    protected string $root;

    protected Library $library;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/qrcode-library-'.uniqid('', true);
        $this->library = new class extends Library
        {
            public static string $root;

            protected static function binary(): PullBinary
            {
                return new PullBinary(self::$root);
            }

            protected static function installed(): string
            {
                return (string) file_get_contents(self::$root.'/INSTALLED');
            }

            protected static function development(): string
            {
                return 'dev-stale';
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

        $this->assertSame('/custom/libqrcode.so', Library::path());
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
    public function testItBuildsADevelopmentLibraryThatNamesItsHeader(): void
    {
        $this->assertSame('dev-'.hash_file('fnv1a64', dirname(__DIR__, 3).'/native/qrcode.h'), self::version(Library::open()));
    }

    #[Group('native')]
    #[DataProvider('installs')]
    public function testItRejectsAStaleLibraryOnAnyPath(string $installed, ?string $expected): void
    {
        $path = $this->root.'/libqrcode';
        $built = self::version(Library::open());
        copy(Library::path(), $path);
        file_put_contents($this->root.'/VERSION', "1.0.0\n");
        Config::use(Config::current()->with(library: $path));
        file_put_contents($this->root.'/INSTALLED', $installed);

        $this->assertNull($this->library::load());
        $this->expectException(NativeLibraryUnavailable::class);
        $this->expectExceptionMessage(sprintf('The native QR code library at [%s] is version [%s], not [%s].', $path, $built, $expected ?? 'dev-stale'));

        $this->library::open();
    }

    /**
     * @return array<string, array{string, ?string}>
     */
    public static function installs(): array
    {
        return [
            'the release the package pins' => ['v1.0.0', '1.0.0'],
            'a branch ignores the last release' => ['dev-main', null],
        ];
    }

    public function testItRemembersALibraryItCouldNotLoad(): void
    {
        $path = $this->root.'/libqrcode';
        Config::use(Config::current()->with(library: $path));
        $missing = Library::load();
        file_put_contents($path, 'not a library');
        unlink($path);

        $this->assertSame([null, null], [$missing, Library::load()]);
    }

    public function testPreloadingSkipsALibraryThatCannotLoad(): void
    {
        $package = $this->root.'/vendor/defectivecode/qrcode';
        (new Filesystem)->ensureDirectoryExists($package);
        copy(dirname(__DIR__, 3).'/preload.php', $package.'/preload.php');
        file_put_contents($this->root.'/vendor/autoload.php', '<?php require '.var_export(dirname(__DIR__, 3).'/vendor/autoload.php', true).';');

        $process = new Process([PHP_BINARY, '-d', 'ffi.enable=1', $package.'/preload.php'], env: ['QRCODE_NATIVE_LIBRARY' => __FILE__]);
        $process->run();

        $this->assertSame([0, ''], [$process->getExitCode(), $process->getOutput().$process->getErrorOutput()]);
    }

    protected static function version(FFI $ffi): string
    {
        /** @phpstan-ignore method.notFound, return.type */
        return $ffi->qr_version();
    }
}

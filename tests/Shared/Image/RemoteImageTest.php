<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Shared\Image;

use RuntimeException;
use Illuminate\Support\Str;
use DefectiveCode\QrCode\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Exceptions\InvalidImage;
use DefectiveCode\QrCode\Shared\Image\RemoteImage;

class RemoteImageTest extends TestCase
{
    /** @var resource */
    protected static $server;

    protected static int $port = 0;

    public static function setUpBeforeClass(): void
    {
        /** @var resource $socket */
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::$port = (int) Str::afterLast((string) stream_socket_get_name($socket, false), ':');
        fclose($socket);
        /** @var resource $server */
        $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:'.self::$port, dirname(__DIR__, 2).'/Fixtures/RemoteImage/router.php'], [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']], $pipes, null, ['PHP_CLI_SERVER_WORKERS' => '4']);
        self::$server = $server;

        retry(100, fn () => fclose(@fsockopen('127.0.0.1', self::$port) ?: throw new RuntimeException('The test server did not start.')), 20);
    }

    public static function tearDownAfterClass(): void
    {
        proc_terminate(self::$server);
        proc_close(self::$server);
    }

    #[DataProvider('refused')]
    public function testItRefusesUrlsOffThePublicInternetWithoutConnecting(string $url): void
    {
        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage("({$url})");

        RemoteImage::fetch($url);
    }

    public function testItRefusesAHostWithAnyPrivateRecord(): void
    {
        $double = new class extends RemoteImage
        {
            protected static function resolve(string $host): array
            {
                return ['93.184.216.34', '10.0.0.1'];
            }
        };

        $this->expectException(InvalidImage::class);

        $double::fetch('https://logo.test/logo.png');
    }

    public function testItFetchesFromThePinnedAddressWithTheOriginalHost(): void
    {
        $this->assertSame('logo.test:'.self::$port, $this->loopback()::fetch($this->url('/host')));
    }

    #[DataProvider('failing')]
    public function testItRefusesResponsesThatAreNotAWholeSuccess(string $path): void
    {
        $this->expectException(InvalidImage::class);

        $this->loopback()::fetch($this->url($path));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function refused(): array
    {
        return [
            'ftp' => ['ftp://example.com/logo.png'],
            'file' => ['file:///etc/passwd'],
            'php filter' => ['php://filter/resource=/etc/passwd'],
            'data' => ['data:image/png;base64,iVBORw0KGgo='],
            'no host' => ['http:///logo.png'],
            'loopback' => ['http://127.0.0.1/logo.png'],
            'IPv6 loopback' => ['http://[::1]/logo.png'],
            'private' => ['http://10.0.0.1/logo.png'],
            'metadata' => ['http://169.254.169.254/latest/meta-data/'],
            'shared address space' => ['http://100.64.0.1/logo.png'],
            'unspecified' => ['http://0.0.0.0/logo.png'],
            'unique local' => ['http://[fd00::1]/logo.png'],
            'mapped loopback' => ['http://[::ffff:127.0.0.1]/logo.png'],
            'NAT64 link-local' => ['http://[64:ff9b::a9fe:a9fe]/logo.png'],
            'local-use NAT64' => ['http://[64:ff9b:1::a00:1]/logo.png'],
            'IPv4-compatible loopback' => ['http://[::7f00:1]/logo.png'],
            'IPv4-translated loopback' => ['http://[::ffff:0:7f00:1]/logo.png'],
            'localhost' => ['http://localhost/logo.png'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function failing(): array
    {
        return [
            'redirect' => ['/redirect'],
            'not found' => ['/missing'],
            'over 16 MiB' => ['/large'],
            'past the timeout' => ['/slow'],
            'dripping past the timeout' => ['/drip'],
        ];
    }

    protected function loopback(): RemoteImage
    {
        return new class extends RemoteImage
        {
            protected const float TIMEOUT = 0.5;

            protected static function resolve(string $host): array
            {
                return $host === 'logo.test' ? ['127.0.0.1'] : [];
            }

            protected static function allowed(string $address): bool
            {
                return $address === '127.0.0.1';
            }
        };
    }

    protected function url(string $path): string
    {
        return 'http://logo.test:'.self::$port.$path;
    }
}

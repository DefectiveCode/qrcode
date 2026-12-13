<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Shared\Image;

use Closure;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Shared\Image\Engine;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpClient\MockHttpClient;
use DefectiveCode\QrCode\Exceptions\InvalidImage;
use DefectiveCode\QrCode\Shared\Image\RemoteImage;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\HttpClient\Response\MockResponse;

class RemoteImageTest extends TestCase
{
    protected const string URL = 'http://93.184.216.34/logo.png?token=secret';

    #[DataProvider('refused')]
    public function testItRefusesUrlsOffThePublicInternetWithoutConnecting(string $url): void
    {
        $client = new MockHttpClient(new MockResponse('image'));

        $this->assertThrows(fn () => $this->remote($client)::fetch($url), InvalidImage::class);
        $this->assertSame(0, $client->getRequestsCount());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function refused(): array
    {
        return [
            'ftp' => ['ftp://93.184.216.34/logo.png'],
            'loopback' => ['http://127.0.0.1/logo.png'],
            'metadata' => ['http://169.254.169.254/latest/meta-data/'],
            'mapped loopback' => ['http://[::ffff:127.0.0.1]/logo.png'],
        ];
    }

    public function testItFetchesWithADeadlineWithoutAProxyOrCompression(): void
    {
        $response = new MockResponse('image');

        $this->assertSame('image', $this->remote(new MockHttpClient($response))::fetch(self::URL));

        $sent = $response->getRequestOptions();

        $this->assertSame([5.0, 5.0, '*'], [$sent['max_duration'], $sent['timeout'], $sent['no_proxy']]);
        $this->assertContains('Accept-Encoding: identity', (array) $sent['headers']);
    }

    public function testItRefusesARedirectToAPrivateAddressNamingOnlyTheHost(): void
    {
        $client = new MockHttpClient(new MockResponse('', ['http_code' => 302, 'redirect_url' => 'http://10.0.0.1/logo.png']));

        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage('The image URL must be http or https on a public address and answer 2xx with at most 16 MiB within 5 seconds (host: 93.184.216.34).');

        $this->remote($client)::fetch(self::URL);
    }

    public function testItRefusesAResponseThatIsNotASuccess(): void
    {
        $this->expectException(InvalidImage::class);

        $this->remote(new MockHttpClient(new MockResponse('', ['http_code' => 404])))::fetch(self::URL);
    }

    public function testItStopsTheDownloadPastSixteenMebibytes(): void
    {
        $sent = 0;
        $body = (function () use (&$sent) {
            while ($sent < 4 * Engine::BYTES) {
                $sent += 1_048_576;

                yield str_repeat("\0", 1_048_576);
            }
        })();

        $this->assertThrows(fn () => $this->remote(new MockHttpClient(new MockResponse($body)))::fetch(self::URL), InvalidImage::class);
        $this->assertLessThanOrEqual(Engine::BYTES + 2 * 1_048_576, $sent);
    }

    public function testItSaysWhatToInstallWithoutSymfonyHttpClient(): void
    {
        $remote = new class extends RemoteImage
        {
            protected static function installed(): bool
            {
                return false;
            }
        };

        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage('composer require symfony/http-client symfony/http-foundation');

        $remote::fetch(self::URL);
    }

    protected function remote(HttpClientInterface $client): RemoteImage
    {
        $remote = new class extends RemoteImage
        {
            /** @var (Closure(): HttpClientInterface)|null */
            public static ?Closure $client = null;

            protected static function transport(): HttpClientInterface
            {
                return self::$client !== null ? (self::$client)() : parent::transport();
            }
        };
        $remote::$client = fn () => $client;

        return $remote;
    }
}

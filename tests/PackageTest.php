<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests;

use Carbon\Carbon;
use Composer\Autoload\ClassLoader;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Application;

class PackageTest extends TestCase
{
    public function testItConfiguresPackageAutoloading(): void
    {
        $loader = require dirname(__DIR__).'/vendor/autoload.php';
        $this->assertInstanceOf(ClassLoader::class, $loader);
        $prefixes = $loader->getPrefixesPsr4();

        $this->assertDirectoryExists(dirname(__DIR__).'/src');
        $this->assertArrayHasKey('DefectiveCode\\QrCode\\', $prefixes);
        $this->assertArrayHasKey('DefectiveCode\\QrCode\\Tests\\', $prefixes);
        $this->assertSame(realpath(dirname(__DIR__).'/src'), realpath($prefixes['DefectiveCode\\QrCode\\'][0]));
        $this->assertSame(realpath(__DIR__), realpath($prefixes['DefectiveCode\\QrCode\\Tests\\'][0]));

        $file = $loader->findFile(self::class);
        $this->assertIsString($file);
        $this->assertSame(realpath(__FILE__), realpath($file));
    }

    public function testItBootsTestbench(): void
    {
        $this->assertInstanceOf(Application::class, $this->app);
        $this->assertSame('testing', $this->app->environment());
        $this->assertSame('array', config('cache.default'));
        $this->assertSame('array', config('session.driver'));
        $this->assertSame('array', config('mail.default'));
        $this->assertSame('sync', config('queue.default'));
        $this->assertSame('UTC', date_default_timezone_get());
        $this->assertSame('1988-12-15 06:00:00', Carbon::now()->format('Y-m-d H:i:s'));
        $this->assertTrue(Http::preventingStrayRequests());
    }
}

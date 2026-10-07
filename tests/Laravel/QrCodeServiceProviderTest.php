<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Laravel;

use ValueError;
use DefectiveCode\QrCode\Config;
use Illuminate\Config\Repository;
use Illuminate\Support\HtmlString;
use DefectiveCode\QrCode\Generator;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Artisan;
use DefectiveCode\QrCode\Encoder\EncoderDriver;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use DefectiveCode\QrCode\Laravel\QrCodeServiceProvider;

class QrCodeServiceProviderTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('QRCODE_OPTIMIZE_FOR');

        parent::tearDown();
    }

    public function testTheFacadeResolvesAFreshGeneratorOnEveryCall(): void
    {
        $code = QrCode::size(200)->generate('x');

        QrCode::size(500);

        $this->assertInstanceOf(HtmlString::class, $code);
        $this->assertStringContainsString('width="200"', (string) $code);
        $this->assertStringContainsString('width="100"', (string) QrCode::generate('x'));
        $this->assertNotSame(app(Generator::class), app(Generator::class));
    }

    public function testTheDefaultConfigMatchesTheEnvironment(): void
    {
        $this->assertEquals(Config::fromEnvironment(), Config::current());
    }

    #[DefineEnvironment('configure')]
    public function testItMapsTheLaravelConfigOntoTheCoreConfig(): void
    {
        $this->assertSame([EncoderDriver::Php, false], [Config::current()->encoder, Config::current()->typeLogos]);
    }

    public function testTheConfigFileRejectsAFalsyButUnknownSetting(): void
    {
        putenv('QRCODE_OPTIMIZE_FOR=0');

        $this->expectException(ValueError::class);

        require dirname(__DIR__, 2).'/config/qrcode.php';
    }

    public function testItPublishesTheConfig(): void
    {
        Artisan::call('vendor:publish', ['--tag' => 'qrcode-config', '--force' => true]);

        $this->assertFileEquals(dirname(__DIR__, 2).'/config/qrcode.php', config_path('qrcode.php'));

        unlink(config_path('qrcode.php'));
    }

    public function testComposerDiscoversTheProviderAndTheAlias(): void
    {
        $this->assertSame(
            ['providers' => [QrCodeServiceProvider::class], 'aliases' => ['QrCode' => QrCode::class]],
            data_get(json_decode((string) file_get_contents(dirname(__DIR__, 2).'/composer.json'), true), 'extra.laravel'),
        );
    }

    /**
     * @param  Application  $app
     */
    protected function configure($app): void
    {
        $app->make(Repository::class)->set(['qrcode.encoder' => EncoderDriver::Php, 'qrcode.typeLogos' => false]);
    }
}

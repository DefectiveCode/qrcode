<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Laravel;

use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Generator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use DefectiveCode\QrCode\Laravel\Console\DownloadBinary;
use DefectiveCode\QrCode\Laravel\Components\QrCode as QrCodeComponent;

class QrCodeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__, 2).'/config/qrcode.php', 'qrcode');

        /** @var array<string, mixed> $settings */
        $settings = config('qrcode');

        /** @phpstan-ignore argument.type */
        Config::use(new Config(...$settings));
        $this->app->bind(Generator::class);
    }

    public function boot(): void
    {
        $this->publishes([dirname(__DIR__, 2).'/config/qrcode.php' => config_path('qrcode.php')], 'qrcode-config');
        $this->loadViewsFrom(dirname(__DIR__, 2).'/resources/views', 'qrcode');
        Blade::component('qrcode', QrCodeComponent::class);
        Blade::component('qr-code', QrCodeComponent::class);
        $this->commands([DownloadBinary::class]);
    }
}

<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Laravel;

use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Generator;
use Illuminate\Support\ServiceProvider;

class QrCodeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__, 2).'/config/qrcode.php', 'qrcode');
        $this->app->bind(Generator::class);
    }

    public function boot(): void
    {
        /** @var array<string, mixed> $settings */
        $settings = config('qrcode');

        /** @phpstan-ignore argument.type */
        Config::use(new Config(...$settings));
        $this->publishes([dirname(__DIR__, 2).'/config/qrcode.php' => config_path('qrcode.php')], 'qrcode-config');
    }
}

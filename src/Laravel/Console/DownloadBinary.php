<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Laravel\Console;

use Illuminate\Console\Command;
use DefectiveCode\QrCode\Shared\Native\Binary;
use DefectiveCode\QrCode\Shared\Native\Platform;

class DownloadBinary extends Command
{
    protected $signature = 'qrcode:download {platforms?* : all, current, darwin-arm64, linux-x64-musl, …}';

    protected $description = 'Download and verify the native QR code library.';

    public function handle(Binary $binary): int
    {
        /** @var list<string> $platforms */
        $platforms = $this->argument('platforms') ?: ['current'];

        collect($platforms)
            ->flatMap(Platform::named(...))
            ->unique()
            ->each(fn (Platform $platform) => $this->components->info(sprintf('%s verified at %s.', $platform->value, $binary->pull($platform))));

        return self::SUCCESS;
    }
}

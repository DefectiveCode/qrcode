<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Fixtures\Laravel;

use Illuminate\Support\ServiceProvider;
use DefectiveCode\QrCode\Encoder\Render\Modules;
use DefectiveCode\QrCode\Encoder\Render\SquareModule;

class ShapeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Modules::register('blocky', SquareModule::class);
    }
}

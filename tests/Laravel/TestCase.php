<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Laravel;

use Illuminate\Foundation\Application;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;
use DefectiveCode\QrCode\Laravel\QrCodeServiceProvider;
use DefectiveCode\QrCode\Tests\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * @param  Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [QrCodeServiceProvider::class];
    }

    /**
     * @param  Application  $app
     * @return array<string, class-string>
     */
    protected function getPackageAliases($app): array
    {
        return ['QrCode' => QrCode::class];
    }
}

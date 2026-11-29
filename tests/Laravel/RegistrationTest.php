<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Laravel;

use Illuminate\Foundation\Application;
use DefectiveCode\QrCode\Encoder\Render\Modules;
use DefectiveCode\QrCode\Encoder\Render\SquareModule;
use DefectiveCode\QrCode\Laravel\QrCodeServiceProvider;
use DefectiveCode\QrCode\Tests\Fixtures\Laravel\ShapeServiceProvider;

class RegistrationTest extends TestCase
{
    public function testAShapeRegisteredInAnotherProvidersRegisterSurvivesBoot(): void
    {
        $this->assertSame(SquareModule::class, Modules::named('blocky'));
    }

    /**
     * @param  Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [QrCodeServiceProvider::class, ShapeServiceProvider::class];
    }
}

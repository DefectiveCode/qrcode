<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\Fixtures\Docs;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use DefectiveCode\QrCode\Tests\Laravel\TestCase as LaravelTestCase;

#[Group('docs')]
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class DocsTest extends LaravelTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app()->setBasePath(Docs::workspace());
        chdir(base_path());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(Docs::directory());

        parent::tearDown();
    }

    #[DataProvider('phpSamples')]
    public function testItRunsThePhpSample(string $code): void
    {
        file_put_contents('sample.php', "<?php\n\n{$code}\n");

        require base_path('sample.php');

        $this->addToAssertionCount(1);
    }

    #[DataProvider('bladeSamples')]
    public function testItRendersTheBladeSample(string $code): void
    {
        $this->assertMatchesRegularExpression('/<svg|<img[^>]+src="data:image\//', Blade::render($code));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function phpSamples(): array
    {
        return Docs::blocks('php');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function bladeSamples(): array
    {
        return Docs::blocks('blade');
    }
}

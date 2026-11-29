<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder;

use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Optimize;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Exceptions\InvalidOptions;

class EncodeOptionsTest extends TestCase
{
    #[DataProvider('invalidOptions')]
    public function testItRejectsOptionsOutsideTheirRange(?int $version, ?int $eci): void
    {
        $this->expectException(InvalidOptions::class);

        new EncodeOptions(version: $version, eci: $eci);
    }

    #[DataProvider('boundaryOptions')]
    public function testItAcceptsOptionsAtTheirBoundaries(?int $version, ?int $eci): void
    {
        $options = new EncodeOptions(version: $version, eci: $eci);

        $this->assertSame([$version, $eci], [$options->version, $options->eci]);
    }

    public function testItEnablesKanjiAndFollowsTheConfiguredOptimizationByDefault(): void
    {
        $default = new EncodeOptions;

        Config::use(Config::current()->with(optimizeFor: Optimize::Speed));

        $this->assertTrue($default->kanji);
        $this->assertSame(Optimize::Size, $default->optimizeFor);
        $this->assertSame(Optimize::Speed, (new EncodeOptions)->optimizeFor);
        $this->assertSame(Optimize::Size, (new EncodeOptions(optimizeFor: Optimize::Size))->optimizeFor);
    }

    /**
     * @return array<string, array{?int, ?int}>
     */
    public static function invalidOptions(): array
    {
        return [
            'version 257' => [257, null],
            'version 0' => [0, null],
            'version 41' => [41, null],
            'eci 2^32 + 26' => [null, 2 ** 32 + 26],
            'eci -1' => [null, -1],
            'eci 0' => [null, 0],
            'eci 1000000' => [null, 1_000_000],
        ];
    }

    /**
     * @return array<string, array{?int, ?int}>
     */
    public static function boundaryOptions(): array
    {
        return [
            'version 1' => [1, null],
            'version 40' => [40, null],
            'eci 1' => [null, 1],
            'eci 999999' => [null, 999_999],
        ];
    }
}

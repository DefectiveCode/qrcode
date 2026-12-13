<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Shared\ModuleType;
use DefectiveCode\QrCode\Encoder\Render\Logo;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Tests\Fixtures\Raster;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Exceptions\InvalidLogo;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Encoder\Render\Knockout;
use DefectiveCode\QrCode\Encoder\Render\ModuleGrid;

class KnockoutTest extends TestCase
{
    #[DataProvider('centred')]
    public function testItKnocksOutTheModulesUnderTheLogoAndItsPaddingAboutTheCentreModule(int $version, Logo $logo, Knockout $knockout): void
    {
        $this->assertEquals($knockout, Knockout::for($this->matrix($version), $logo));
    }

    /**
     * @return array<string, array{int, Logo, Knockout}>
     */
    public static function centred(): array
    {
        return [
            'v1, scale 0.1, no padding' => [1, Logo::fromBytes(Raster::picture('logo'), 0.1, 0), new Knockout(9, 9, 11, 11)],
            'v3, scale 0.2, padding 1' => [3, Logo::fromBytes(Raster::picture('logo')), new Knockout(10, 10, 18, 18)],
            'a 2:1 logo at v10, scale 0.4' => [10, self::svg(200, 100, 0.4), new Knockout(16, 21, 40, 35)],
            'v2, a width of 7.000000000000001 modules' => [2, Logo::fromBytes(Raster::picture('logo'), 0.28, 0), new Knockout(9, 9, 15, 15)],
        ];
    }

    #[DataProvider('overlaps')]
    public function testItRejectsAKnockOutThatCoversAFunctionPattern(Logo $logo, ModuleType $type): void
    {
        $this->expectException(InvalidLogo::class);
        $this->expectExceptionMessage("The logo knock-out covers {$type->name} modules, which error correction cannot restore. Use a smaller logo scale or padding, or encode at a higher version.");

        Knockout::for($this->matrix(1), $logo);
    }

    /**
     * @return array<string, array{Logo, ModuleType}>
     */
    public static function overlaps(): array
    {
        return [
            'the default logo at v1, spanning 7-13' => [Logo::fromBytes(Raster::picture('logo')), ModuleType::Separator],
            'a 5:1 logo across the timing column' => [self::svg(500, 100, 0.6, 0), ModuleType::Timing],
            'a full-size logo past the symbol edge' => [Logo::fromBytes(Raster::picture('logo'), 1.0), ModuleType::Finder],
        ];
    }

    public function testItRejectsAScaleTooSmallToDraw(): void
    {
        $this->expectException(InvalidLogo::class);
        $this->expectExceptionMessage('The logo must be at least 0.01 modules on each side');

        Knockout::for($this->matrix(5), Logo::fromBytes(Raster::picture('logo'), 1e-20));
    }

    public function testItClearsTheAlignmentPatternInsideTheKnockOut(): void
    {
        $matrix = $this->matrix(7);
        $knockout = Knockout::for($matrix, Logo::fromBytes(Raster::picture('logo')));

        $this->assertEquals(new Knockout(17, 17, 27, 27), $knockout);
        $this->assertSame([ModuleType::Alignment, true], [$matrix->type(22, 22), $matrix->isDark(22, 22)]);
        $this->assertFalse(ModuleGrid::withoutFinders($matrix, $knockout)->isDark(22, 22));
    }

    /**
     * @param  array<int, int>  $damage
     */
    #[DataProvider('damages')]
    public function testItCountsTheCodewordsTheKnockOutDamagesInEachBlock(int $version, ErrorCorrection $errorCorrection, Knockout $knockout, array $damage): void
    {
        $this->assertSame($damage, $knockout->damage($this->matrix($version, $errorCorrection))->all());
    }

    /**
     * @return array<string, array{int, ErrorCorrection, Knockout, array<int, int>}>
     */
    public static function damages(): array
    {
        return [
            'v1-M centre: codewords 14 and 19' => [1, ErrorCorrection::Medium, new Knockout(9, 9, 11, 11), [0 => 2]],
            'v5-H bottom right: codewords 0, 1, 12 and 13' => [5, ErrorCorrection::High, new Knockout(33, 29, 36, 36), [0 => 2, 1 => 2]],
            'v2-M remainder bits only' => [2, ErrorCorrection::Medium, new Knockout(0, 14, 1, 16), []],
            'v2-M remainder bits and the last codeword' => [2, ErrorCorrection::Medium, new Knockout(0, 13, 1, 16), [0 => 1]],
        ];
    }

    protected static function svg(int $width, int $height, float $scale, int $padding = 1): Logo
    {
        return Logo::fromSvg("<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$width} {$height}\"/>", $scale, $padding);
    }

    protected function matrix(int $version, ErrorCorrection $errorCorrection = ErrorCorrection::Medium): Matrix
    {
        return (new PhpEncoder)->encode('DEFECTIVE', new EncodeOptions($errorCorrection, version: $version, boostErrorCorrection: false));
    }
}

<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Shared;

use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Shared\ModuleType;
use DefectiveCode\QrCode\Shared\ErrorCorrection;

class MatrixTest extends TestCase
{
    public function testItDerivesTheSizeFromTheVersion(): void
    {
        $this->assertSame(21, $this->matrix()->size);
    }

    public function testItReadsModulesRowMajor(): void
    {
        $matrix = $this->matrix();

        $this->assertTrue($matrix->isDark(3, 0));
        $this->assertTrue($matrix->isDark(0, 3));
        $this->assertFalse($matrix->isDark(1, 0));
        $this->assertFalse($matrix->isDark(0, 1));
    }

    public function testItSplitsModulesIntoRows(): void
    {
        $rows = $this->matrix()->rows();

        $this->assertCount(21, $rows);
        $this->assertSame([true, false, false, true], $rows->first()?->take(4)->all());
        $this->assertSame([true, false, false, true], $rows->get(3)?->take(4)->all());
    }

    public function testItTagsModulesFromTheFunctionMap(): void
    {
        $matrix = $this->matrix();

        $this->assertSame(ModuleType::Finder, $matrix->type(0, 0));
        $this->assertSame(ModuleType::Data, $matrix->type(20, 20));
    }

    protected function matrix(): Matrix
    {
        $modules = implode('', array_map(
            fn (int $index) => ($index % 21) % 3 === 0 && intdiv($index, 21) % 3 === 0 ? "\x01" : "\x00",
            range(0, 21 * 21 - 1),
        ));

        return new Matrix(1, ErrorCorrection::Medium, Mask::Zero, $modules);
    }
}

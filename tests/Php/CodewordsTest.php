<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Php;

use DefectiveCode\QrCode\Php\Segment;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Php\Codewords;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\ErrorCorrection;

class CodewordsTest extends TestCase
{
    public function testItTerminatesAndPadsTheDataCodewords(): void
    {
        $codewords = Codewords::for(Segment::for('HELLO WORLD', new EncodeOptions), 1, ErrorCorrection::Quartile);

        $this->assertSame([32, 91, 11, 120, 209, 114, 220, 77, 67, 64, 236, 17, 236], array_slice($codewords, 0, 13));
    }

    public function testItAppendsReedSolomonErrorCorrection(): void
    {
        $codewords = Codewords::for(Segment::for('HELLO WORLD', new EncodeOptions), 1, ErrorCorrection::Medium);

        $this->assertSame([32, 91, 11, 120, 209, 114, 220, 77, 67, 64, 236, 17, 236, 17, 236, 17, 196, 35, 39, 119, 235, 215, 231, 226, 93, 23], $codewords);
    }
}

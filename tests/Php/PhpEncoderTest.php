<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Php;

use DefectiveCode\QrCode\Mask;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\ErrorCorrection;
use DefectiveCode\QrCode\Exceptions\DataTooLong;
use DefectiveCode\QrCode\Exceptions\InvalidOptions;

class PhpEncoderTest extends TestCase
{
    public function testItPicksTheSmallestVersionAndBestMask(): void
    {
        $matrix = (new PhpEncoder)->encode('https://defectivecode.com', new EncodeOptions);

        $this->assertSame(2, $matrix->version);
        $this->assertSame(ErrorCorrection::Medium, $matrix->errorCorrection);
        $this->assertSame(Mask::Two, $matrix->mask);
    }

    public function testItRejectsAVersionOutOfRange(): void
    {
        $this->expectException(InvalidOptions::class);

        (new PhpEncoder)->encode('HELLO', new EncodeOptions(version: 41));
    }

    public function testItRejectsDataTooLongForTheVersion(): void
    {
        $this->expectException(DataTooLong::class);

        (new PhpEncoder)->encode(str_repeat('a', 18), new EncodeOptions(errorCorrection: ErrorCorrection::Low, version: 1));
    }
}

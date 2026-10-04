<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Php;

use DefectiveCode\QrCode\Mask;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\ErrorCorrection;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Tests\Fixtures\EncoderFixture;

class PhpEncoderTest extends TestCase
{
    public function testItPicksTheSmallestVersionAndBestMask(): void
    {
        $matrix = (new PhpEncoder)->encode('https://defectivecode.com', new EncodeOptions);

        $this->assertSame(2, $matrix->version);
        $this->assertSame(ErrorCorrection::Medium, $matrix->errorCorrection);
        $this->assertSame(Mask::Two, $matrix->mask);
    }

    #[DataProvider('encodedFixtures')]
    public function testItMatchesTheEncodedFixtures(EncoderFixture $fixture): void
    {
        $this->assertEquals($fixture->matrix, (new PhpEncoder)->encode($fixture->data, $fixture->options()));
    }

    #[DataProvider('rejectedFixtures')]
    public function testItRejectsTheRejectedFixtures(EncoderFixture $fixture): void
    {
        $this->expectException($fixture->exception());

        (new PhpEncoder)->encode($fixture->data, $fixture->options());
    }

    /**
     * @return array<string, array{EncoderFixture}>
     */
    public static function encodedFixtures(): array
    {
        return EncoderFixture::encoded();
    }

    /**
     * @return array<string, array{EncoderFixture}>
     */
    public static function rejectedFixtures(): array
    {
        return EncoderFixture::rejected();
    }
}

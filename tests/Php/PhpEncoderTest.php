<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Php;

use DefectiveCode\QrCode\Mask;
use DefectiveCode\QrCode\EncodeStatus;
use DefectiveCode\QrCode\EncodeOptions;
use DefectiveCode\QrCode\Php\PhpEncoder;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\ErrorCorrection;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Exceptions\DataTooLong;
use DefectiveCode\QrCode\Exceptions\InvalidData;
use DefectiveCode\QrCode\Exceptions\InvalidOptions;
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

    #[DataProvider('encodedFixtures')]
    public function testItMatchesTheEncodedFixtures(EncoderFixture $fixture): void
    {
        $this->assertEquals($fixture->matrix, (new PhpEncoder)->encode($fixture->data, $fixture->options()));
    }

    #[DataProvider('rejectedFixtures')]
    public function testItRejectsTheRejectedFixtures(EncoderFixture $fixture): void
    {
        $this->expectException(match ($fixture->status) {
            EncodeStatus::DataTooLong => DataTooLong::class,
            EncodeStatus::InvalidOptions => InvalidOptions::class,
            default => InvalidData::class,
        });

        (new PhpEncoder)->encode($fixture->data, $fixture->options());
    }

    /**
     * @return array<string, array{EncoderFixture}>
     */
    public static function encodedFixtures(): array
    {
        return array_filter(EncoderFixture::cases(), fn (array $case) => $case[0]->status === EncodeStatus::Ok);
    }

    /**
     * @return array<string, array{EncoderFixture}>
     */
    public static function rejectedFixtures(): array
    {
        return array_filter(EncoderFixture::cases(), fn (array $case) => $case[0]->status !== EncodeStatus::Ok);
    }
}

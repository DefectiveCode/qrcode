<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Native;

use DefectiveCode\QrCode\EncodeStatus;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Native\Library;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Native\NativeEncoder;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Exceptions\DataTooLong;
use DefectiveCode\QrCode\Exceptions\InvalidData;
use DefectiveCode\QrCode\Exceptions\InvalidOptions;
use DefectiveCode\QrCode\Tests\Fixtures\EncoderFixture;

#[Group('native')]
class NativeEncoderTest extends TestCase
{
    #[DataProvider('encodedFixtures')]
    public function testItMatchesTheEncodedFixtures(EncoderFixture $fixture): void
    {
        $this->assertEquals($fixture->matrix, (new NativeEncoder(Library::open()))->encode($fixture->data, $fixture->options()));
    }

    #[DataProvider('rejectedFixtures')]
    public function testItRejectsTheRejectedFixtures(EncoderFixture $fixture): void
    {
        $this->expectException(match ($fixture->status) {
            EncodeStatus::DataTooLong => DataTooLong::class,
            EncodeStatus::InvalidOptions => InvalidOptions::class,
            default => InvalidData::class,
        });

        (new NativeEncoder(Library::open()))->encode($fixture->data, $fixture->options());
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

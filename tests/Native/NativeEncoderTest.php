<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Native;

use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Native\Library;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Native\NativeEncoder;
use PHPUnit\Framework\Attributes\DataProvider;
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
        $this->expectException($fixture->exception());

        (new NativeEncoder(Library::open()))->encode($fixture->data, $fixture->options());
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

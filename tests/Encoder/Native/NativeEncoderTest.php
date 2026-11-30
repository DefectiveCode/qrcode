<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Native;

use DefectiveCode\QrCode\Shared\Mask;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Shared\Native\Library;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Encoder\Native\NativeEncoder;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use DefectiveCode\QrCode\Tests\Fixtures\EncoderFixture;
use DefectiveCode\QrCode\Tests\Fixtures\ReferenceFixture;
use DefectiveCode\QrCode\Tests\Encoder\Php\PhpEncoderTest;

#[Group('native')]
class NativeEncoderTest extends TestCase
{
    #[DataProviderExternal(PhpEncoderTest::class, 'beforeSegmentation')]
    public function testSpeedKeepsTheMatricesFromBeforeSegmentation(string $data, int $version, ErrorCorrection $errorCorrection, Mask $mask, string $digest): void
    {
        $this->assertSame([$version, $errorCorrection, $mask, $digest], ReferenceFixture::observed((new NativeEncoder(Library::open()))->encode($data, new EncodeOptions(optimizeFor: Optimize::Speed))));
    }

    #[DataProviderExternal(EncoderFixture::class, 'encoded')]
    public function testItMatchesTheEncodedFixtures(EncoderFixture $fixture): void
    {
        $this->assertEquals($fixture->matrix, (new NativeEncoder(Library::open()))->encode($fixture->data, $fixture->options()));
    }

    #[DataProviderExternal(EncoderFixture::class, 'rejected')]
    public function testItRejectsTheRejectedFixtures(EncoderFixture $fixture): void
    {
        $this->expectException($fixture->exception());

        (new NativeEncoder(Library::open()))->encode($fixture->data, $fixture->options());
    }

    #[DataProviderExternal(ReferenceFixture::class, 'cases')]
    public function testItMatchesTheReferenceEncoders(ReferenceFixture $fixture): void
    {
        $this->assertSame($fixture->expected, ReferenceFixture::observed((new NativeEncoder(Library::open()))->encode($fixture->data, $fixture->options)));
    }
}

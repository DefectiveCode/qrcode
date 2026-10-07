<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Php;

use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use DefectiveCode\QrCode\Tests\Fixtures\EncoderFixture;
use DefectiveCode\QrCode\Tests\Fixtures\ReferenceFixture;

class PhpEncoderTest extends TestCase
{
    public function testItPicksTheSmallestVersionAndBestMask(): void
    {
        $matrix = (new PhpEncoder)->encode('https://defectivecode.com', new EncodeOptions);

        $this->assertSame(2, $matrix->version);
        $this->assertSame(ErrorCorrection::Medium, $matrix->errorCorrection);
        $this->assertSame(Mask::Two, $matrix->mask);
    }

    #[DataProviderExternal(EncoderFixture::class, 'encoded')]
    public function testItMatchesTheEncodedFixtures(EncoderFixture $fixture): void
    {
        $this->assertEquals($fixture->matrix, (new PhpEncoder)->encode($fixture->data, $fixture->options()));
    }

    #[DataProviderExternal(EncoderFixture::class, 'rejected')]
    public function testItRejectsTheRejectedFixtures(EncoderFixture $fixture): void
    {
        $this->expectException($fixture->exception());

        (new PhpEncoder)->encode($fixture->data, $fixture->options());
    }

    #[DataProviderExternal(ReferenceFixture::class, 'cases')]
    public function testItMatchesTheReferenceEncoders(ReferenceFixture $fixture): void
    {
        $this->assertSame($fixture->expected, ReferenceFixture::observed((new PhpEncoder)->encode($fixture->data, $fixture->options)));
    }
}

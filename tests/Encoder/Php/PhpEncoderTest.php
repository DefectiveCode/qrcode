<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Php;

use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Optimize;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Encoder\Php\PhpEncoder;
use DefectiveCode\QrCode\Exceptions\DataTooLong;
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

    #[DataProvider('beforeSegmentation')]
    public function testSpeedKeepsTheMatricesFromBeforeSegmentation(string $data, int $version, ErrorCorrection $errorCorrection, Mask $mask, string $digest): void
    {
        $this->assertSame([$version, $errorCorrection, $mask, $digest], ReferenceFixture::observed((new PhpEncoder)->encode($data, new EncodeOptions(optimizeFor: Optimize::Speed))));
    }

    /**
     * @return array<string, array{string, int, ErrorCorrection, Mask, string}>
     */
    public static function beforeSegmentation(): array
    {
        return [
            'mixed digits' => ['a1234567b', 1, ErrorCorrection::Quartile, Mask::Six, '37b6fcefaf80f3c036fcd636970bff8f21a253ba7935eb6c65b1c9f6cebc43d9'],
            'url' => ['https://defectivecode.com/orders/20261006123456', 4, ErrorCorrection::Medium, Mask::Four, '83f160e728c4e40adf5dcfa22cb0b3c737bc3dbab5945842cb870fe0c44b15e0'],
            'utf-8' => ['Grüße 2026-10-06 ✓', 2, ErrorCorrection::Medium, Mask::Two, '82ec2544ca8c2eccb8e559bd4228a98626652c184fb48098cb3db3356deffeec'],
        ];
    }

    public function testATooLongMessageNamesTheForcedVersionAndKanjiMode(): void
    {
        $this->expectException(DataTooLong::class);
        $this->expectExceptionMessage('is too long to encode at version 1 at High error correction. '.DataTooLong::KANJI);

        (new PhpEncoder)->encode(str_repeat('漢', 8), new EncodeOptions(ErrorCorrection::High, version: 1));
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

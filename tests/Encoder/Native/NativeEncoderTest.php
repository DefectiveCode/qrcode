<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Native;

use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Shared\Native\Library;
use DefectiveCode\QrCode\Encoder\Native\NativeEncoder;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use DefectiveCode\QrCode\Tests\Fixtures\EncoderFixture;
use DefectiveCode\QrCode\Tests\Fixtures\ReferenceFixture;

#[Group('native')]
class NativeEncoderTest extends TestCase
{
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

<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Decoder;

use DefectiveCode\QrCode\Generator;
use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\DataTypes\Url;
use DefectiveCode\QrCode\Decoder\Point;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Decoder\Corners;
use DefectiveCode\QrCode\Decoder\Decoders;
use DefectiveCode\QrCode\Decoder\ContentType;
use DefectiveCode\QrCode\Decoder\DecodedCode;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Decoder\StructuredAppend;

class DecodedCodeTest extends TestCase
{
    public function testItRoundTripsThroughSerialize(): void
    {
        $code = new DecodedCode(
            text: 'https://defectivecode.com',
            bytes: 'https://defectivecode.com',
            type: Url::to('https://defectivecode.com'),
            contentType: ContentType::Text,
            hasEci: false,
            corners: new Corners(new Point(1, 2), new Point(30, 2), new Point(30, 31), new Point(1, 31)),
            version: 2,
            errorCorrection: ErrorCorrection::Medium,
            mask: Mask::Three,
            inverted: false,
            mirrored: false,
            rotation: 0,
            sequence: new StructuredAppend(0, 4, 95),
        );

        $this->assertEquals($code, unserialize(serialize($code)));
    }

    #[Group('native')]
    public function testItKeepsTheCornersClockwiseFromTheTopLeft(): void
    {
        $corners = Decoders::make()->read((string) (new Generator)->format('png')->size(300)->margin(4)->generate('corners'))->corners;

        $this->assertLessThan($corners->topRight->x, $corners->topLeft->x);
        $this->assertLessThan($corners->bottomRight->y, $corners->topRight->y);
        $this->assertGreaterThan($corners->bottomLeft->x, $corners->bottomRight->x);
        $this->assertGreaterThan($corners->topLeft->y, $corners->bottomLeft->y);
    }
}

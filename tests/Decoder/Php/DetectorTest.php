<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Decoder\Php;

use Closure;
use Imagick;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Eye;
use DefectiveCode\QrCode\Decoder\DecodedCode;
use DefectiveCode\QrCode\Shared\Image\Images;
use DefectiveCode\QrCode\Decoder\Php\Detector;
use DefectiveCode\QrCode\Encoder\Render\Style;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Decoder\Php\Binarizer;
use DefectiveCode\QrCode\Decoder\Php\Detection;
use DefectiveCode\QrCode\Tests\Fixtures\Corpus;
use DefectiveCode\QrCode\Decoder\Php\MatrixReader;
use DefectiveCode\QrCode\Encoder\Render\CircleEye;
use DefectiveCode\QrCode\Encoder\Render\CircleBall;
use DefectiveCode\QrCode\Encoder\Render\RoundedFrame;

class DetectorTest extends TestCase
{
    protected const string TEXT = 'https://defectivecode.com/qr';

    #[DataProvider('versions')]
    public function testItReadsEveryVersionSize(int $version, string $text): void
    {
        $matrix = Corpus::matrix($text, version: $version);

        $this->assertSame([$text, $version], self::fields(self::read(Corpus::render($matrix, new Style(($matrix->size + 8) * 4, ignoreScanLimits: true))), 'text', 'version'));
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function versions(): array
    {
        return collect([1, 2, 7, 10, 25, 40])->mapWithKeys(fn (int $version) => ["v{$version}" => [$version, $version < 3 ? 'HELLO' : self::TEXT]])->all();
    }

    /**
     * @param  Closure(string): string  $change
     */
    #[DataProvider('orientations')]
    public function testItReadsRotatedMirroredAndKeystonedRenders(Closure $change, int $rotation, bool $mirrored): void
    {
        $code = self::read($change(Corpus::render(Corpus::matrix(self::TEXT), new Style(400))));

        $this->assertSame([self::TEXT, $rotation, $mirrored], self::fields($code, 'text', 'rotation', 'mirrored'));
    }

    /**
     * @return array<string, array{Closure(string): string, int, bool}>
     */
    public static function orientations(): array
    {
        return [
            'upright' => [fn (string $png) => $png, 0, false],
            'rotated 37°' => [fn (string $png) => Corpus::rotated($png, 37), 37, false],
            'rotated 90°' => [fn (string $png) => Corpus::rotated($png, 90), 90, false],
            'rotated 180°' => [fn (string $png) => Corpus::rotated($png, 180), 180, false],
            'rotated 270°' => [fn (string $png) => Corpus::rotated($png, 270), -90, false],
            'mirrored' => [fn (string $png) => self::transposed($png), 0, true],
            '20% keystone' => [fn (string $png) => Corpus::pulled($png, 0.2), -7, false],
        ];
    }

    #[DataProvider('eyes')]
    public function testItFindsRoundedEyes(Eye $eye): void
    {
        $this->assertSame(self::TEXT, self::read(Corpus::render(Corpus::matrix(self::TEXT), new Style(400, eye: $eye)))->text);
    }

    /**
     * @return array<string, array{Eye}>
     */
    public static function eyes(): array
    {
        return [
            'circle' => [new CircleEye],
            'rounded frame, circle ball' => [new Eye(new RoundedFrame, new CircleBall)],
        ];
    }

    protected static function read(string $image): DecodedCode
    {
        return Detector::triples(Binarizer::bits(Images::luma($image, 8192, 1280)), 8)
            ->map(fn (array $triple) => $triple[1]->map(fn (Detection $detection) => MatrixReader::read($detection, false))->filter()->first())
            ->filter()
            ->first() ?? self::fail('No code was read.');
    }

    /**
     * @return list<mixed>
     */
    protected static function fields(DecodedCode $code, string ...$names): array
    {
        return array_map(fn (string $name) => $code->{$name}, array_values($names));
    }

    protected static function transposed(string $png): string
    {
        $image = new Imagick;
        $image->readImageBlob($png);
        $image->transposeImage();

        return $image->getImageBlob();
    }
}

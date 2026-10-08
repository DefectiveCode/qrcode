<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Fixtures;

use Imagick;
use ImagickPixel;
use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Decoder\Decoder;
use DefectiveCode\QrCode\Decoder\Decoders;
use DefectiveCode\QrCode\Encoder\Encoders;
use DefectiveCode\QrCode\Encoder\Render\Style;
use DefectiveCode\QrCode\Decoder\DecoderDriver;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\ImageRenderer;
use DefectiveCode\QrCode\Encoder\Render\Backend\GdBackend;

class Corpus
{
    public static function decoder(DecoderDriver $driver): Decoder
    {
        Config::use(Config::current()->with(decoder: $driver));

        return Decoders::make();
    }

    public static function matrix(string $text, ErrorCorrection $errorCorrection = ErrorCorrection::Medium, int $version = 5): Matrix
    {
        return Encoders::make()->encode($text, new EncodeOptions($errorCorrection, version: $version, boostErrorCorrection: false));
    }

    public static function render(Matrix $matrix, Style $style): string
    {
        return (new ImageRenderer(new GdBackend, new Png))->render($matrix, $style);
    }

    public static function blurred(string $png, float $sigma): string
    {
        return self::through($png, fn (Imagick $image) => $image->gaussianBlurImage(0, $sigma));
    }

    public static function pulled(string $png, float $pull): string
    {
        return self::through($png, function (Imagick $image) use ($pull): void {
            $side = $image->getImageWidth();
            $image->setImageVirtualPixelMethod(Imagick::VIRTUALPIXELMETHOD_WHITE);
            $image->distortImage(Imagick::DISTORTION_PERSPECTIVE, [0, 0, $side * $pull, $side * $pull, $side, 0, $side, 0, $side, $side, $side, $side, 0, $side, 0, $side], false);
        });
    }

    public static function compressed(string $png, int $quality): string
    {
        return self::through($png, function (Imagick $image) use ($quality): void {
            $image->setImageFormat('JPEG');
            $image->setImageCompressionQuality($quality);
        });
    }

    public static function rotated(string $png, float $degrees): string
    {
        return self::through($png, fn (Imagick $image) => $image->rotateImage(new ImagickPixel('white'), $degrees));
    }

    /**
     * @param  callable(Imagick): mixed  $change
     */
    protected static function through(string $png, callable $change): string
    {
        $image = new Imagick;
        $image->readImageBlob($png);
        $change($image);

        return $image->getImageBlob();
    }
}

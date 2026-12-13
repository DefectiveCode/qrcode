<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use ReflectionClass;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Encoder\Render\ModuleShape;

class ScanLimitExceeded extends UnsupportedShape
{
    public static function kanji(self $exceeded): self
    {
        return new self($exceeded->getMessage().' '.DataTooLong::KANJI, previous: $exceeded);
    }

    public static function shape(ModuleShape $shape, int $version, int $limit): self
    {
        $name = (new ReflectionClass($shape))->getShortName();

        return new self(sprintf('%s scans reliably on iPhone cameras up to version %d (version %d given). ', $name, $limit, $version).self::bypass("module: new {$name}, "));
    }

    public static function halftone(int $version, int $limit): self
    {
        return new self(sprintf('The Halftone image style scans reliably up to version %d (version %d given). ', $limit, $version).self::bypass('fill: new Fill(ImagePaint::fromPath($path, ImageStyle::Halftone)), '));
    }

    public static function logo(int $version, int $block, int $damaged, int $capacity): self
    {
        return new self(sprintf('A logo may damage at most %d codewords in each error correction block, the codeword budget (%d in block %d of version %d). Use a smaller logo scale or padding. ', $capacity, $damaged, $block + 1, $version).self::bypass('logo: Logo::fromPath($path), '));
    }

    public static function logoShape(ModuleShape $shape, int $version, int $limit): self
    {
        $name = (new ReflectionClass($shape))->getShortName();

        return new self(sprintf('%s with a logo scans reliably on iPhone cameras up to version %d (version %d given). ', $name, $limit, $version).self::bypass("module: new {$name}, logo: Logo::fromPath(\$path), "));
    }

    public static function logoErrorCorrection(ErrorCorrection $errorCorrection): self
    {
        return new self(sprintf('Logos scan reliably only at ErrorCorrection::High (ErrorCorrection::%s given). Encode with new EncodeOptions(errorCorrection: ErrorCorrection::High). ', $errorCorrection->name).self::bypass('logo: Logo::fromPath($path), '));
    }

    protected static function bypass(string $arguments): string
    {
        return "To render it anyway, call ignoreScanLimits() on the builder, or add ignoreScanLimits: true to the Style: new Style({$arguments}ignoreScanLimits: true).";
    }
}

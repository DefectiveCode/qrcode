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

        return new self(sprintf('%1$s scans reliably on iPhone cameras up to version %2$d (version %3$d given). To render it anyway, add ignoreScanLimits: true to the Style: new Style(module: new %1$s, ignoreScanLimits: true).', $name, $limit, $version));
    }

    public static function halftone(int $version, int $limit): self
    {
        return new self(sprintf('The Halftone image style scans reliably up to version %1$d (version %2$d given). To render it anyway, add ignoreScanLimits: true to the Style: new Style(fill: new Fill(ImagePaint::fromPath($path, ImageStyle::Halftone)), ignoreScanLimits: true).', $limit, $version));
    }

    public static function logo(int $version, int $block, int $damaged, int $capacity): self
    {
        return new self(sprintf('A logo scans reliably when it damages at most %1$d codewords in each error correction block (%2$d in block %3$d of version %4$d). Use a smaller logo scale or padding. To render it anyway, add ignoreScanLimits: true to the Style: new Style(logo: Logo::fromPath($path), ignoreScanLimits: true).', $capacity, $damaged, $block + 1, $version));
    }

    public static function logoShape(ModuleShape $shape, int $version, int $limit): self
    {
        $name = (new ReflectionClass($shape))->getShortName();

        return new self(sprintf('%1$s with a logo scans reliably on iPhone cameras up to version %2$d (version %3$d given). To render it anyway, add ignoreScanLimits: true to the Style: new Style(module: new %1$s, logo: Logo::fromPath($path), ignoreScanLimits: true).', $name, $limit, $version));
    }

    public static function logoErrorCorrection(ErrorCorrection $errorCorrection): self
    {
        return new self(sprintf('Logos scan reliably only at ErrorCorrection::High (ErrorCorrection::%s given). Encode with new EncodeOptions(errorCorrection: ErrorCorrection::High). To render it anyway, add ignoreScanLimits: true to the Style: new Style(logo: Logo::fromPath($path), ignoreScanLimits: true).', $errorCorrection->name));
    }
}

<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use ReflectionClass;
use DefectiveCode\QrCode\Render\ModuleShape;

class ScanLimitExceeded extends UnsupportedShape
{
    public static function shape(ModuleShape $shape, int $version, int $limit): self
    {
        $name = (new ReflectionClass($shape))->getShortName();

        return new self(sprintf('%1$s scans reliably on iPhone cameras up to version %2$d (version %3$d given). To render it anyway, add ignoreScanLimits: true to the Style: new Style(module: new %1$s, ignoreScanLimits: true).', $name, $limit, $version));
    }

    public static function halftone(int $version, int $limit): self
    {
        return new self(sprintf('The Halftone image style scans reliably up to version %1$d (version %2$d given). To render it anyway, add ignoreScanLimits: true to the Style: new Style(fill: new Fill(ImagePaint::fromPath($path, ImageStyle::Halftone)), ignoreScanLimits: true).', $limit, $version));
    }
}

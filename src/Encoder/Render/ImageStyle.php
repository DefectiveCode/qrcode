<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

enum ImageStyle
{
    case Texture;
    case Mosaic;
    case Halftone;
}

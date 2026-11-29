<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

enum Fit
{
    case Cover;
    case Contain;
    case Stretch;
}

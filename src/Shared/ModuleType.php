<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared;

enum ModuleType: int
{
    case Finder = 1;
    case Separator = 2;
    case Timing = 3;
    case Alignment = 4;
    case Format = 5;
    case Version = 6;
    case DarkModule = 7;
    case Data = 8;

    public function isFunctional(): bool
    {
        return $this !== self::Data;
    }
}

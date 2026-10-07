<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared;

enum Mask: int
{
    case Zero = 0;
    case One = 1;
    case Two = 2;
    case Three = 3;
    case Four = 4;
    case Five = 5;
    case Six = 6;
    case Seven = 7;

    public function flips(int $x, int $y): bool
    {
        return match ($this) {
            self::Zero => ($x + $y) % 2 === 0,
            self::One => $y % 2 === 0,
            self::Two => $x % 3 === 0,
            self::Three => ($x + $y) % 3 === 0,
            self::Four => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
            self::Five => ($x * $y) % 2 + ($x * $y) % 3 === 0,
            self::Six => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
            self::Seven => (($x + $y) % 2 + ($x * $y) % 3) % 2 === 0,
        };
    }
}

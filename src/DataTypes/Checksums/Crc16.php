<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes\Checksums;

class Crc16
{
    public static function ccittFalse(string $bytes): string
    {
        return sprintf('%04X', array_reduce(str_split($bytes), fn (int $crc, string $byte) => array_reduce(
            range(0, 7),
            fn (int $crc) => ($crc & 0x8000) === 0 ? ($crc << 1) & 0xFFFF : (($crc << 1) ^ 0x1021) & 0xFFFF,
            $crc ^ (ord($byte) << 8),
        ), 0xFFFF));
    }
}

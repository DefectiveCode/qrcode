<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Encoder\Render\Formats\Eps;
use DefectiveCode\QrCode\Encoder\Render\Formats\Gif;
use DefectiveCode\QrCode\Encoder\Render\Formats\Png;
use DefectiveCode\QrCode\Encoder\Render\Formats\Svg;
use DefectiveCode\QrCode\Encoder\Render\Formats\Jpeg;

readonly class Signature
{
    public const string TAG = 'defectivecode/qrcode https://defectivecode.com/packages/qrcode';

    public static function stamp(string $bytes, Format $format): string
    {
        return match (true) {
            $format instanceof Svg => (string) preg_replace('/^<svg[^>]*>/', '$0<metadata>'.self::TAG.'</metadata>', $bytes, 1),
            $format instanceof Png => substr($bytes, 0, -12).self::chunk('tEXt', "Software\0".self::TAG).substr($bytes, -12),
            $format instanceof Jpeg => substr_replace($bytes, "\xFF\xFE".pack('n', strlen(self::TAG) + 2).self::TAG, self::afterApplicationSegments($bytes), 0),
            $format instanceof Gif => 'GIF89a'.substr($bytes, 6, -1)."\x21\xFE".pack('C', strlen(self::TAG)).self::TAG."\x00\x3B",
            $format instanceof Eps => (string) preg_replace('/^%!PS-Adobe-3\.0 EPSF-3\.0\n/', '$0%%Creator: '.self::TAG."\n", $bytes, 1),
            default => $bytes,
        };
    }

    protected static function chunk(string $type, string $data): string
    {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    }

    protected static function afterApplicationSegments(string $bytes, int $offset = 2): int
    {
        return substr($bytes, $offset, 1) === "\xFF" && (ord(substr($bytes, $offset + 1, 1)) & 0xF0) === 0xE0
            ? self::afterApplicationSegments($bytes, $offset + 2 + (ord(substr($bytes, $offset + 2, 1)) << 8 | ord(substr($bytes, $offset + 3, 1))))
            : $offset;
    }
}

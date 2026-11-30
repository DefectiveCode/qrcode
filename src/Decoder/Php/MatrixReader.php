<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Php;

use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\Decoder\Corners;
use DefectiveCode\QrCode\Decoder\ContentType;
use DefectiveCode\QrCode\Decoder\DecodedCode;
use DefectiveCode\QrCode\Shared\ErrorCorrection;

class MatrixReader
{
    protected const array WIDE = [25, 33, 34, 35];

    public static function read(Detection $detection, bool $inverted): ?DecodedCode
    {
        return self::decode($detection->grid, $detection->corners, $inverted, false) ?? self::decode($detection->grid->transposed(), $detection->corners, $inverted, true);
    }

    protected static function decode(Grid $grid, Corners $corners, bool $inverted, bool $mirrored): ?DecodedCode
    {
        $format = $grid->format();
        $version = $grid->version();

        if ($format === null || $version === null || $version * 4 + 17 !== $grid->size) {
            return null;
        }

        $codewords = $grid->data($version, ...$format);
        $pieces = $codewords === null ? null : Bitstream::pieces($codewords, $version);

        return $pieces === null ? null : self::code($pieces, $corners, $version, $format, $inverted, $mirrored);
    }

    /**
     * @param  list<Piece>  $pieces
     * @param  int<1, 40>  $version
     * @param  array{ErrorCorrection, Mask}  $format
     */
    protected static function code(array $pieces, Corners $corners, int $version, array $format, bool $inverted, bool $mirrored): DecodedCode
    {
        $contentType = self::contentType($pieces);
        $text = $contentType === ContentType::UnknownEci ? '' : Bitstream::text($pieces);

        return new DecodedCode(
            text: $text,
            bytes: implode(array_map(fn (Piece $piece) => $piece->bytes, $pieces)),
            type: DataTypes::detect($text),
            contentType: $contentType,
            hasEci: array_any($pieces, fn (Piece $piece) => $piece->eci !== null),
            corners: $corners,
            version: $version,
            errorCorrection: $format[0],
            mask: $format[1],
            inverted: $inverted,
            mirrored: $mirrored,
            rotation: self::rotation($corners),
            sequence: array_find($pieces, fn (Piece $piece) => $piece->sequence !== null)?->sequence,
        );
    }

    /**
     * @param  list<Piece>  $pieces
     */
    protected static function contentType(array $pieces): ContentType
    {
        $bytes = implode(array_map(fn (Piece $piece) => $piece->bytes, $pieces));
        $binary = array_map(fn (array $block) => $block['eci'] === 899 || (! in_array($block['eci'], self::WIDE, true) && preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $block['bytes']) === 1), Bitstream::blocks($pieces));

        return match (true) {
            array_any($pieces, fn (Piece $piece) => $piece->eci !== null && ! Bitstream::supports($piece->eci)) => ContentType::UnknownEci,
            array_any($pieces, fn (Piece $piece) => $piece->gs1) => ContentType::Gs1,
            preg_match('/\A\[\)>\x1E\d\d./s', $bytes) === 1 => ContentType::Iso15434,
            ! in_array(true, $binary, true) => ContentType::Text,
            ! in_array(false, $binary, true) => ContentType::Binary,
            default => ContentType::Mixed,
        };
    }

    protected static function rotation(Corners $corners): int
    {
        $x = $corners->topRight->x + $corners->bottomRight->x - $corners->topLeft->x - $corners->bottomLeft->x;
        $y = $corners->topRight->y + $corners->bottomRight->y - $corners->topLeft->y - $corners->bottomLeft->y;

        return (int) round(rad2deg(atan2($y, $x)));
    }
}

<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;
use DefectiveCode\QrCode\Shared\Mode;
use DefectiveCode\QrCode\Shared\Kanji;
use DefectiveCode\QrCode\Encoder\EncodeOptions;

class DataTooLong extends InvalidArgumentException
{
    public const string KANJI = 'Every non-ASCII character fits Kanji mode, which takes fewer bits: call kanji() on the Generator, or pass kanji: true to EncodeOptions without an ECI.';

    public static function for(string $data, EncodeOptions $options): self
    {
        return new self(sprintf(
            'The data (%d bytes) is too long to encode%s at %s error correction.%s',
            strlen($data),
            $options->version === null ? '' : " at version {$options->version}",
            $options->errorCorrection->name,
            ! $options->kanji && $options->mode === Mode::Auto && Kanji::eligible($data) ? ' '.self::KANJI : '',
        ));
    }
}

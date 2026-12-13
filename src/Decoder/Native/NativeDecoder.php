<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Native;

use FFI;
use FFI\CData;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\Decoder\Point;
use DefectiveCode\QrCode\Decoder\Corners;
use DefectiveCode\QrCode\Decoder\Decoder;
use DefectiveCode\QrCode\Decoder\ContentType;
use DefectiveCode\QrCode\Decoder\DecodedCode;
use DefectiveCode\QrCode\Shared\Image\Engine;
use DefectiveCode\QrCode\Shared\Image\Images;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Exceptions\CodeNotFound;
use DefectiveCode\QrCode\Exceptions\InvalidImage;
use DefectiveCode\QrCode\Decoder\StructuredAppend;

class NativeDecoder implements Decoder
{
    protected const int LIMIT = 8192;

    protected const int SYMBOLS = 255;

    protected const int PAYLOAD = 16 * 1024;

    public function __construct(protected FFI $ffi) {}

    public function read(string $image): DecodedCode
    {
        return $this->decode($this->checked($image), 1)->first() ?? throw CodeNotFound::in();
    }

    public function readAll(string $image): Collection
    {
        return $this->decode($this->checked($image), self::SYMBOLS);
    }

    protected function checked(string $image): string
    {
        return strlen($image) <= Engine::BYTES ? $image : throw InvalidImage::unreadable();
    }

    /**
     * @return Collection<int, DecodedCode>
     */
    protected function decode(string $image, int $max): Collection
    {
        $capacity = $max * self::PAYLOAD;
        $symbols = $this->ffi->new("qr_decode_symbol[{$max}]");
        $payload = $this->ffi->new("uint8_t[{$capacity}]");
        $result = $this->ffi->qr_decode($image, strlen($image), self::LIMIT, $max, $symbols, $payload, $capacity);

        return match (DecodeStatus::from($result->status)) {
            DecodeStatus::Ok => $this->codes($symbols, FFI::string($payload, $result->payload_length), $result->count),
            DecodeStatus::Unsupported => $this->decode(Images::png($image, self::LIMIT), $max),
            DecodeStatus::TooLarge => throw InvalidImage::size($result->width, $result->height, self::LIMIT),
            DecodeStatus::InvalidImage, DecodeStatus::BufferTooSmall => throw InvalidImage::unreadable(),
        };
    }

    /**
     * @return Collection<int, DecodedCode>
     */
    protected function codes(CData $symbols, string $arena, int $count): Collection
    {
        return Collection::times($count, fn (int $index) => $this->code($symbols[$index - 1], $arena));
    }

    protected function code(CData $symbol, string $arena): DecodedCode
    {
        $text = substr($arena, $symbol->text_offset, $symbol->text_length);
        $bytes = substr($arena, $symbol->bytes_offset, $symbol->bytes_length);
        $contentType = ContentType::from($symbol->content_type);
        $canDetectType = match (true) {
            str_contains($text, "\0") => false,
            ! str_contains($bytes, "\0") => true,
            $symbol->has_eci && $contentType === ContentType::Text => array_any(
                ['UTF-16BE', 'UTF-16LE', 'UTF-32BE', 'UTF-32LE'],
                fn (string $encoding) => mb_convert_encoding($text, $encoding, 'UTF-8') === $bytes,
            ),
            default => false,
        };

        return new DecodedCode(
            text: $text,
            bytes: $bytes,
            type: $canDetectType ? DataTypes::detect($text) : null,
            contentType: $contentType,
            hasEci: $symbol->has_eci,
            corners: new Corners(...collect(range(0, 3))->map(fn (int $corner) => new Point($symbol->corners[$corner]->x, $symbol->corners[$corner]->y))),
            version: $symbol->version,
            errorCorrection: ErrorCorrection::from($symbol->error_correction),
            mask: Mask::from($symbol->mask),
            inverted: $symbol->inverted,
            mirrored: $symbol->mirrored,
            rotation: $symbol->rotation,
            sequence: $symbol->sequence_size < 0 ? null : new StructuredAppend($symbol->sequence_index, $symbol->sequence_size, $symbol->sequence_id),
        );
    }
}

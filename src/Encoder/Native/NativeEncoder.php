<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Native;

use FFI;
use FFI\CData;
use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Encoder\Encoder;
use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Exceptions\DataTooLong;
use DefectiveCode\QrCode\Exceptions\InvalidData;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Exceptions\InvalidOptions;

class NativeEncoder implements Encoder
{
    protected const int CAPACITY = 177 * 177;

    protected CData $modules;

    public function __construct(protected FFI $ffi)
    {
        $this->modules = $ffi->new('uint8_t['.self::CAPACITY.']');
    }

    public function encode(string $data, EncodeOptions $options): Matrix
    {
        $native = $this->native($options);
        $result = $this->ffi->qr_encode($data, strlen($data), FFI::addr($native), $this->modules, self::CAPACITY);

        return match (EncodeStatus::from($result->status)) {
            EncodeStatus::Ok => new Matrix(
                version: $result->version,
                errorCorrection: ErrorCorrection::from($result->error_correction),
                mask: Mask::from($result->mask),
                modules: FFI::string($this->modules, $result->size ** 2),
            ),
            EncodeStatus::DataTooLong => throw DataTooLong::for($data, $options),
            EncodeStatus::InvalidOptions => throw InvalidOptions::for($options),
            EncodeStatus::InvalidData => throw InvalidData::for($options->mode),
        };
    }

    protected function native(EncodeOptions $options): CData
    {
        $native = $this->ffi->new('qr_encode_options');

        collect($this->fields($options))->each(function (int|bool $value, string $field) use ($native): void {
            $native->{$field} = $value;
        });

        return $native;
    }

    /**
     * @return array{error_correction: int, mode: int, min_version: int, max_version: int, mask: int, boost_error_correction: bool, kanji: bool, optimize_for: int, eci: int}
     */
    protected function fields(EncodeOptions $options): array
    {
        return [
            'error_correction' => $options->errorCorrection->value,
            'mode' => $options->mode->value,
            'min_version' => $options->version ?? 1,
            'max_version' => $options->version ?? 40,
            'mask' => $options->mask->value ?? -1,
            'boost_error_correction' => $options->boostErrorCorrection,
            'kanji' => $options->kanji,
            'optimize_for' => match ($options->optimizeFor ?? Config::current()->optimizeFor) {
                Optimize::Size => 0,
                Optimize::Speed => 1,
            },
            'eci' => $options->eci ?? 0,
        ];
    }
}

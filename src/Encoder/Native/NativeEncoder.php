<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Native;

use FFI;
use FFI\CData;
use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\Shared\Matrix;
use DefectiveCode\QrCode\Encoder\Encoder;
use DefectiveCode\QrCode\Encoder\EncodeStatus;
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

        collect($options->toNative())->each(function (int|bool $value, string $field) use ($native): void {
            $native->{$field} = $value;
        });

        return $native;
    }
}

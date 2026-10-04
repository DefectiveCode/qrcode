<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode;

final readonly class EncodeOptions
{
    public function __construct(
        public ErrorCorrection $errorCorrection = ErrorCorrection::Medium,
        public Mode $mode = Mode::Auto,
        public ?int $version = null,
        public ?Mask $mask = null,
        public ?int $eci = null,
        public bool $boostErrorCorrection = true,
    ) {}

    /**
     * @return array{error_correction: int, mode: int, min_version: int, max_version: int, mask: int, boost_error_correction: bool, eci: int}
     */
    public function toNative(): array
    {
        return [
            'error_correction' => $this->errorCorrection->value,
            'mode' => $this->mode->value,
            'min_version' => $this->version ?? 1,
            'max_version' => $this->version ?? 40,
            'mask' => $this->mask->value ?? -1,
            'boost_error_correction' => $this->boostErrorCorrection,
            'eci' => $this->eci ?? 0,
        ];
    }
}

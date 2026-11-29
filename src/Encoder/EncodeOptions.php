<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder;

use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Shared\Mask;
use DefectiveCode\QrCode\Shared\Mode;
use DefectiveCode\QrCode\Shared\ErrorCorrection;
use DefectiveCode\QrCode\Exceptions\InvalidOptions;

readonly class EncodeOptions
{
    public Optimize $optimizeFor;

    public function __construct(
        public ErrorCorrection $errorCorrection = ErrorCorrection::Medium,
        public Mode $mode = Mode::Auto,
        public ?int $version = null,
        public ?Mask $mask = null,
        public ?int $eci = null,
        public bool $boostErrorCorrection = true,
        public bool $kanji = true,
        ?Optimize $optimizeFor = null,
    ) {
        if ($version !== null && ($version < 1 || $version > 40)) {
            throw InvalidOptions::for($this);
        }

        if ($eci !== null && ($eci < 1 || $eci > 999_999)) {
            throw InvalidOptions::for($this);
        }

        $this->optimizeFor = $optimizeFor ?? Config::current()->optimizeFor;
    }

    /**
     * @return array{error_correction: int, mode: int, min_version: int, max_version: int, mask: int, boost_error_correction: bool, kanji: bool, optimize_for: int, eci: int}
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
            'kanji' => $this->kanji,
            'optimize_for' => match ($this->optimizeFor) {
                Optimize::Size => 0,
                Optimize::Speed => 1,
            },
            'eci' => $this->eci ?? 0,
        ];
    }
}

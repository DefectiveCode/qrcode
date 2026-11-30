<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder;

use Illuminate\Support\Collection;

interface Decoder
{
    public function read(string $image): DecodedCode;

    /**
     * @return Collection<int, DecodedCode>
     */
    public function readAll(string $image): Collection;
}

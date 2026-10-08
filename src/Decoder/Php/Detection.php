<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Php;

use DefectiveCode\QrCode\Decoder\Corners;

readonly class Detection
{
    /**
     * @param  list<Finder>  $finders
     */
    public function __construct(public Grid $grid, public Corners $corners, public array $finders = []) {}
}

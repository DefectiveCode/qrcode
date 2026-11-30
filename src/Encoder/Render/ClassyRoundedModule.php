<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class ClassyRoundedModule extends ClassyModule
{
    public function __construct(float $radius = 0.5, protected float $soft = 0.15)
    {
        parent::__construct($radius);

        if (! ($soft >= 0 && $soft <= 0.5)) {
            throw InvalidShape::between('soft', $soft, 0, 0.5);
        }
    }

    protected function corners(): array
    {
        return [$this->radius, $this->soft, $this->radius, $this->soft];
    }
}

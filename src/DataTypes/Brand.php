<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\DataTypes;

use DefectiveCode\QrCode\Encoder\Render\Logo;

enum Brand: string
{
    case Bitcoin = 'bitcoin';
    case Lightning = 'lightning';
    case Ethereum = 'ethereum';
    case Monero = 'monero';
    case BitcoinCash = 'bitcoin-cash';
    case Dogecoin = 'dogecoin';
    case SwissCross = 'swiss-cross';

    public function svg(): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2)."/resources/logos/{$this->value}.svg");
    }

    public function png(): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2)."/resources/logos/{$this->value}.png");
    }

    public function logo(float $scale = 0.2, int $padding = 1): Logo
    {
        return Logo::fromSvg($this->svg(), $scale, $padding, $this->png());
    }
}

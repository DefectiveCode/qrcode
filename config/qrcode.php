<?php

declare(strict_types=1);

use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Encoder\Render\Eyes;
use DefectiveCode\QrCode\Encoder\Render\Modules;

$environment = Config::fromEnvironment();

return [
    'encoder' => $environment->encoder,

    'decoder' => $environment->decoder,

    'optimizeFor' => $environment->optimizeFor,

    'kanji' => $environment->kanji,

    'typeLogos' => true,

    'typeLogoOverrides' => [],

    'dataTypes' => DataTypes::TYPES,

    'modules' => Modules::BUILT_IN,

    'eyes' => Eyes::BUILT_IN,

    'library' => $environment->library,
];

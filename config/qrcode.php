<?php

declare(strict_types=1);

use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Encoder\Render\Eyes;
use DefectiveCode\QrCode\Shared\Native\Binary;
use DefectiveCode\QrCode\Encoder\Render\Modules;

$environment = Config::fromEnvironment();

return [
    'encoder' => $environment->encoder,

    'decoder' => $environment->decoder,

    'optimizeFor' => $environment->optimizeFor,

    'typeLogos' => true,

    'typeLogoOverrides' => [],

    'dataTypes' => DataTypes::TYPES,

    'modules' => Modules::BUILT_IN,

    'eyes' => Eyes::BUILT_IN,

    'metadata' => $environment->metadata,

    'library' => $environment->library,

    'download' => $environment->download,

    'downloadUrl' => Binary::URL,

    'downloadTimeout' => 2,
];

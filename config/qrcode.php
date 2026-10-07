<?php

declare(strict_types=1);

use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Encoder\Optimize;
use DefectiveCode\QrCode\Encoder\Render\Eyes;
use DefectiveCode\QrCode\Encoder\EncoderDriver;
use DefectiveCode\QrCode\Encoder\Render\Modules;

return [
    'encoder' => EncoderDriver::from(env('QRCODE_ENCODER') ?: 'auto'),

    'optimizeFor' => Optimize::from(strtolower(env('QRCODE_OPTIMIZE_FOR') ?: 'size')),

    'typeLogos' => true,

    'typeLogoOverrides' => [],

    'dataTypes' => DataTypes::TYPES,

    'modules' => Modules::BUILT_IN,

    'eyes' => Eyes::BUILT_IN,
];

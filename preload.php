<?php

declare(strict_types=1);

use DefectiveCode\QrCode\Shared\Native\Library;
use DefectiveCode\QrCode\Encoder\Native\NativeEncoder;

require_once dirname(__DIR__, 2).'/autoload.php';

Library::preload();
class_exists(NativeEncoder::class);

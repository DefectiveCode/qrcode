<?php

declare(strict_types=1);

use FFI\Exception;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Shared\Native\Library;
use DefectiveCode\QrCode\Encoder\Native\NativeEncoder;
use DefectiveCode\QrCode\Exceptions\NativeLibraryUnavailable;

require_once dirname(__DIR__, 2).'/autoload.php';

if (is_file(Library::path())) {
    Rescue::from([NativeLibraryUnavailable::class, Exception::class], Library::preload(...));
}

class_exists(NativeEncoder::class);

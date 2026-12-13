<?php

declare(strict_types=1);

use FFI\Exception;
use DefectiveCode\QrCode\Shared\Rescue;
use DefectiveCode\QrCode\Shared\Native\Library;
use DefectiveCode\QrCode\Encoder\Native\NativeEncoder;
use DefectiveCode\QrCode\Exceptions\NativeLibraryUnavailable;

require_once dirname(__DIR__, 2).'/autoload.php';

$library = getenv('QRCODE_NATIVE_LIBRARY') ?: null;

if (is_file(Library::path($library))) {
    Rescue::from([NativeLibraryUnavailable::class, Exception::class], fn () => Library::preload($library));
}

class_exists(NativeEncoder::class);

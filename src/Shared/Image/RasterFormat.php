<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

enum RasterFormat: string
{
    case Png = 'PNG';
    case Jpeg = 'JPEG';
    case Gif = 'GIF';
    case WebP = 'WEBP';
    case Bmp = 'BMP';
    case Avif = 'AVIF';
    case Heif = 'HEIC';
    case Tiff = 'TIFF';
    case Jxl = 'JXL';
    case Jp2 = 'JP2';
    case Ico = 'ICO';
    case Psd = 'PSD';
    case Qoi = 'QOI';
    case Dds = 'DDS';
    case Pnm = 'PNM';
    case Hdr = 'HDR';
    case Exr = 'EXR';
    case Pcx = 'PCX';
    case Sgi = 'SGI';
    case Tga = 'TGA';

    public static function detect(string $bytes): ?self
    {
        $brand = substr($bytes, 4, 4) === 'ftyp' ? substr($bytes, 8, 4) : null;

        return match (true) {
            str_starts_with($bytes, "\x89PNG\r\n\x1a\n") => self::Png,
            str_starts_with($bytes, "\xFF\xD8\xFF") => self::Jpeg,
            str_starts_with($bytes, 'GIF87a'), str_starts_with($bytes, 'GIF89a') => self::Gif,
            str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP' => self::WebP,
            str_starts_with($bytes, 'BM') => self::Bmp,
            in_array($brand, ['avif', 'avis'], true) => self::Avif,
            in_array($brand, ['heic', 'heix', 'heim', 'heis', 'hevc', 'hevx', 'mif1', 'msf1'], true) => self::Heif,
            in_array(substr($bytes, 0, 4), ["II*\0", "MM\0*", "II+\0", "MM\0+"], true) => self::Tiff,
            str_starts_with($bytes, "\xFF\x0A"), str_starts_with($bytes, "\0\0\0\x0CJXL \x0D\x0A\x87\x0A") => self::Jxl,
            str_starts_with($bytes, "\0\0\0\x0CjP  \x0D\x0A\x87\x0A"), str_starts_with($bytes, "\xFF\x4F\xFF\x51") => self::Jp2,
            in_array(substr($bytes, 0, 4), ["\0\0\1\0", "\0\0\2\0"], true) && substr($bytes, 4, 2) !== "\0\0" => self::Ico,
            str_starts_with($bytes, '8BPS') && in_array(substr($bytes, 4, 2), ["\0\1", "\0\2"], true) => self::Psd,
            str_starts_with($bytes, 'qoif') => self::Qoi,
            str_starts_with($bytes, 'DDS ') => self::Dds,
            preg_match('/^P(?:[1-7]|F|f)\s/', $bytes) === 1 => self::Pnm,
            str_starts_with($bytes, '#?RADIANCE'), str_starts_with($bytes, '#?RGBE') => self::Hdr,
            str_starts_with($bytes, "\x76\x2F\x31\x01") => self::Exr,
            preg_match('/^\x0A[\x00-\x05]\x01/', $bytes) === 1 => self::Pcx,
            str_starts_with($bytes, "\x01\xDA") => self::Sgi,
            default => null,
        };
    }

    public function gd(): ?int
    {
        return match ($this) {
            self::Png => IMG_PNG,
            self::Jpeg => IMG_JPG,
            self::Gif => IMG_GIF,
            self::WebP => IMG_WEBP,
            self::Bmp => IMG_BMP,
            self::Avif => IMG_AVIF,
            self::Tga => IMG_TGA,
            default => null,
        };
    }
}

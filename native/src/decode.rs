use std::io::Cursor;

use image::{DynamicImage, GrayImage, ImageDecoder, ImageError, ImageReader, Limits, Luma};
use zxingcpp::{Barcode, BarcodeFormat, Binarizer, ImageFormat, ImageView, TextMode};

const SCANS: usize = 100;

#[repr(C)]
#[derive(Clone, Copy, Debug, Default, PartialEq, Eq)]
pub struct QrPoint {
    pub x: i32,
    pub y: i32,
}

#[repr(C)]
#[derive(Clone, Copy, Debug, Default, PartialEq, Eq)]
pub struct QrDecodeSymbol {
    pub corners: [QrPoint; 4],
    pub text_offset: u32,
    pub text_length: u32,
    pub bytes_offset: u32,
    pub bytes_length: u32,
    pub rotation: i32,
    pub sequence_index: i16,
    pub sequence_size: i16,
    pub sequence_id: i16,
    pub version: u8,
    pub error_correction: u8,
    pub mask: u8,
    pub content_type: u8,
    pub has_eci: bool,
    pub inverted: bool,
    pub mirrored: bool,
}

#[repr(C)]
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub struct QrDecodeResult {
    pub status: i32,
    pub count: u32,
    pub payload_length: u32,
    pub width: u32,
    pub height: u32,
}

#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum Failure {
    InvalidImage,
    BufferTooSmall,
    Unsupported,
    TooLarge(u32, u32),
}

impl From<Failure> for QrDecodeResult {
    fn from(failure: Failure) -> Self {
        let (status, width, height) = match failure {
            Failure::InvalidImage => (1, 0, 0),
            Failure::BufferTooSmall => (2, 0, 0),
            Failure::Unsupported => (3, 0, 0),
            Failure::TooLarge(width, height) => (4, width, height),
        };

        Self {
            status,
            count: 0,
            payload_length: 0,
            width,
            height,
        }
    }
}

impl From<ImageError> for Failure {
    fn from(error: ImageError) -> Self {
        match error {
            ImageError::Unsupported(_) => Failure::Unsupported,
            _ => Failure::InvalidImage,
        }
    }
}

struct Decoded {
    symbol: QrDecodeSymbol,
    text: Vec<u8>,
    bytes: Vec<u8>,
}

pub fn decode(
    image: &[u8],
    limit: u32,
    symbols: &mut [QrDecodeSymbol],
    payload: &mut [u8],
) -> QrDecodeResult {
    luma(image, limit)
        .and_then(|luma| read(&luma, symbols.len()))
        .and_then(|barcodes| write_into(&barcodes, symbols, payload))
        .unwrap_or_else(QrDecodeResult::from)
}

fn reader(image: &[u8]) -> Result<ImageReader<Cursor<&[u8]>>, Failure> {
    ImageReader::new(Cursor::new(image))
        .with_guessed_format()
        .map_err(|_| Failure::InvalidImage)
}

fn scans(image: &[u8]) -> usize {
    match image.starts_with(b"\xFF\xD8") {
        true => image.windows(2).filter(|pair| pair == b"\xFF\xDA").count(),
        false => 0,
    }
}

fn luma(image: &[u8], limit: u32) -> Result<GrayImage, Failure> {
    if scans(image) > SCANS {
        return Err(Failure::InvalidImage);
    }

    let square = u64::from(limit).pow(2);
    let mut limits = Limits::default();
    limits.max_alloc = Some(square * 9 / 2);

    let mut reader = reader(image)?;
    reader.limits(limits);

    let decoder = reader.into_decoder()?;
    let (width, height) = decoder.dimensions();

    if width > limit || height > limit {
        return Err(Failure::TooLarge(width, height));
    }

    if u64::from(width) * u64::from(height) > square * 3 / 4
        || decoder.total_bytes() > square * 9 / 2
    {
        return Err(Failure::InvalidImage);
    }

    let decoded = DynamicImage::from_decoder(decoder)?;

    if !decoded.has_alpha() {
        return Ok(decoded.into_luma8());
    }

    let pixels = decoded.into_luma_alpha8();

    Ok(GrayImage::from_fn(
        pixels.width(),
        pixels.height(),
        |x, y| {
            let [luma, alpha] = pixels.get_pixel(x, y).0.map(u32::from);

            Luma([((luma * alpha + 255 * (255 - alpha)) / 255) as u8])
        },
    ))
}

fn read(luma: &GrayImage, max: usize) -> Result<Vec<Barcode>, Failure> {
    let view = ImageView::from_slice(luma.as_raw(), luma.width(), luma.height(), ImageFormat::Lum)
        .map_err(|_| Failure::InvalidImage)?;

    let reader = zxingcpp::read()
        .formats(BarcodeFormat::QRCodeModel2)
        .try_harder(true)
        .try_invert(true)
        .try_rotate(true)
        .text_mode(TextMode::Plain)
        .max_number_of_symbols(max as i32);

    match reader.from(&view) {
        Ok(codes) if codes.is_empty() => reader.binarizer(Binarizer::FixedThreshold).from(view),
        result => result,
    }
    .map_err(|_| Failure::InvalidImage)
}

fn described(barcode: &Barcode) -> Option<Decoded> {
    let position = barcode.position();
    let error_correction = match barcode.extra_with_key("ECLevel").as_str() {
        "L" => 0,
        "M" => 1,
        "Q" => 2,
        "H" => 3,
        _ => return None,
    };

    Some(Decoded {
        symbol: QrDecodeSymbol {
            corners: [
                position.top_left,
                position.top_right,
                position.bottom_right,
                position.bottom_left,
            ]
            .map(|point| QrPoint {
                x: point.x,
                y: point.y,
            }),
            rotation: barcode.rotation(),
            sequence_index: i16::try_from(barcode.sequence_index()).ok()?,
            sequence_size: i16::try_from(barcode.sequence_size()).ok()?,
            sequence_id: barcode.sequence_id().parse().unwrap_or(-1),
            version: barcode.extra_with_key("Version").parse().ok()?,
            error_correction,
            mask: barcode.extra_with_key("DataMask").parse().ok()?,
            content_type: u8::try_from(barcode.content_type() as u32).ok()?,
            has_eci: barcode.has_eci(),
            inverted: barcode.is_inverted(),
            mirrored: barcode.is_mirrored(),
            ..QrDecodeSymbol::default()
        },
        text: barcode.text().into_bytes(),
        bytes: barcode.bytes(),
    })
}

fn write_into(
    barcodes: &[Barcode],
    symbols: &mut [QrDecodeSymbol],
    payload: &mut [u8],
) -> Result<QrDecodeResult, Failure> {
    let decoded: Vec<Decoded> = barcodes
        .iter()
        .filter_map(described)
        .take(symbols.len())
        .collect();
    let arena: Vec<u8> = decoded
        .iter()
        .flat_map(|code| code.text.iter().chain(code.bytes.iter()))
        .copied()
        .collect();

    payload
        .get_mut(..arena.len())
        .ok_or(Failure::BufferTooSmall)?
        .copy_from_slice(&arena);

    decoded
        .iter()
        .scan(0, |offset: &mut u32, code| {
            let text_offset = *offset;
            let bytes_offset = text_offset + code.text.len() as u32;
            *offset = bytes_offset + code.bytes.len() as u32;

            Some(QrDecodeSymbol {
                text_offset,
                text_length: code.text.len() as u32,
                bytes_offset,
                bytes_length: code.bytes.len() as u32,
                ..code.symbol
            })
        })
        .zip(symbols.iter_mut())
        .for_each(|(symbol, slot)| *slot = symbol);

    Ok(QrDecodeResult {
        status: 0,
        count: decoded.len() as u32,
        payload_length: arena.len() as u32,
        width: 0,
        height: 0,
    })
}

#[cfg(test)]
mod tests {
    use std::fs;
    use std::mem::{offset_of, size_of};

    use image::{DynamicImage, ImageFormat as FileFormat, Rgba, RgbaImage, load_from_memory};
    use qrcodegen::{Mask, QrCode, QrCodeEcc, QrSegment, Version};

    use super::*;

    const SAMPLES: &str = concat!(
        env!("CARGO_MANIFEST_DIR"),
        "/../tests/Fixtures/Decoder/zxing-cpp/"
    );

    fn symbol(text: &str, ecc: QrCodeEcc, version: u8, mask: u8) -> QrCode {
        QrCode::encode_segments_advanced(
            &QrSegment::make_segments(text),
            ecc,
            Version::new(version),
            Version::new(version),
            Some(Mask::new(mask)),
            false,
        )
        .unwrap()
    }

    fn png(codes: &[QrCode], background: Rgba<u8>) -> Vec<u8> {
        let scale = 3;
        let side = codes
            .iter()
            .map(|code| (code.size() as u32 + 8) * scale)
            .max()
            .unwrap();
        let image = RgbaImage::from_fn(side * codes.len() as u32, side, |x, y| {
            let code = &codes[(x / side) as usize];
            let module = |value: u32| (value / scale) as i32 - 4;

            match code.get_module(module(x % side), module(y)) {
                true => Rgba([0, 0, 0, 255]),
                false => background,
            }
        });
        let mut bytes = Vec::new();

        DynamicImage::ImageRgba8(image)
            .write_to(&mut Cursor::new(&mut bytes), FileFormat::Png)
            .unwrap();

        bytes
    }

    fn decoded(
        image: &[u8],
        symbols: usize,
        capacity: usize,
    ) -> (QrDecodeResult, Vec<QrDecodeSymbol>, Vec<u8>) {
        let mut slots = vec![QrDecodeSymbol::default(); symbols];
        let mut payload = vec![0; capacity];
        let result = decode(image, 8192, &mut slots, &mut payload);

        (result, slots, payload)
    }

    fn status(image: &[u8]) -> QrDecodeResult {
        decoded(image, 1, 16 * 1024).0
    }

    #[test]
    fn it_reads_a_vendored_sample_with_its_expected_text() {
        let image = fs::read(format!("{SAMPLES}qrcode-1/1.webp")).unwrap();
        let expected = fs::read(format!("{SAMPLES}qrcode-1/1.txt")).unwrap();
        let (result, symbols, payload) = decoded(&image, 1, 16 * 1024);
        let text = &symbols[0];

        assert_eq!((result.status, result.count), (0, 1));
        assert_eq!(
            &payload[text.text_offset as usize..(text.text_offset + text.text_length) as usize],
            expected.as_slice()
        );
    }

    #[test]
    fn it_reports_version_error_correction_and_mask_in_the_encoder_order() {
        let (result, symbols, payload) = decoded(
            &png(
                &[symbol("HELLO WORLD", QrCodeEcc::Quartile, 7, 5)],
                Rgba([255; 4]),
            ),
            1,
            16 * 1024,
        );
        let code = symbols[0];

        assert_eq!(result.status, 0);
        assert_eq!((code.version, code.error_correction, code.mask), (7, 2, 5));
        assert_eq!(
            &payload[..result.payload_length as usize],
            b"HELLO WORLDHELLO WORLD"
        );
        assert_eq!(
            (
                code.text_offset,
                code.text_length,
                code.bytes_offset,
                code.bytes_length
            ),
            (0, 11, 11, 11)
        );
        assert_eq!(
            (code.sequence_index, code.sequence_size, code.sequence_id),
            (-1, -1, -1)
        );
        assert_eq!(code.corners[0], QrPoint { x: 12, y: 12 });
    }

    #[test]
    fn it_rejects_a_truncated_image_without_panicking() {
        let image = png(&[symbol("HELLO", QrCodeEcc::Low, 1, 0)], Rgba([255; 4]));

        assert_eq!(status(&image[..image.len() / 2]).status, 1);
    }

    #[test]
    fn it_reports_bytes_in_no_known_format_as_unsupported() {
        let heif = b"\0\0\0\x18ftypheic\0\0\0\0mif1heic";
        let avif = b"\0\0\0\x1cftypavif\0\0\0\0avifmif1miaf";

        assert_eq!(status(b"\x13\x37 not an image at all").status, 3);
        assert_eq!(status(heif).status, 3);
        assert_eq!(status(avif).status, 3);
    }

    #[test]
    fn it_reports_an_oversized_header_before_decoding_the_body() {
        let mut header = Vec::new();

        DynamicImage::ImageLuma8(GrayImage::new(8193, 2))
            .write_to(&mut Cursor::new(&mut header), FileFormat::Png)
            .unwrap();
        header.truncate(header.len() - 20);

        assert_eq!(
            QrDecodeResult::from(Failure::TooLarge(8193, 2)),
            status(&header)
        );
        assert_eq!(
            decode(
                &header,
                8193,
                &mut [QrDecodeSymbol::default()],
                &mut [0; 16]
            )
            .status,
            1
        );
    }

    #[test]
    fn it_refuses_an_image_that_decodes_past_four_and_a_half_bytes_per_pixel_of_the_limit() {
        let eight = png(&[symbol("HELLO", QrCodeEcc::Low, 1, 0)], Rgba([255; 4]));
        let mut sixteen = Vec::new();

        load_from_memory(&eight)
            .unwrap()
            .to_rgba16()
            .write_to(&mut Cursor::new(&mut sixteen), FileFormat::Png)
            .unwrap();

        let limited = |image: &[u8], limit| {
            decode(
                image,
                limit,
                &mut [QrDecodeSymbol::default()],
                &mut [0; 16 * 1024],
            )
        };

        assert_eq!(limited(&eight, 101).count, 1);
        assert_eq!(limited(&sixteen, 101).status, 1);
        assert_eq!(limited(&sixteen, 8192).count, 1);
    }

    #[test]
    fn it_refuses_more_pixels_than_three_quarters_of_the_limit_squared() {
        let image = png(&[symbol("HELLO", QrCodeEcc::Low, 1, 0)], Rgba([255; 4]));
        let limited = |limit| {
            decode(
                &image,
                limit,
                &mut [QrDecodeSymbol::default()],
                &mut [0; 16 * 1024],
            )
        };

        assert_eq!((limited(100).status, limited(101).count), (1, 1));
    }

    #[test]
    fn it_refuses_a_jpeg_with_more_than_a_hundred_scans() {
        let jpeg = |scans: usize| [b"\xFF\xD8".to_vec(), b"\xFF\xDA".repeat(scans)].concat();
        let mut encoded = Vec::new();

        load_from_memory(&png(
            &[symbol("HELLO", QrCodeEcc::Low, 1, 0)],
            Rgba([255; 4]),
        ))
        .unwrap()
        .to_rgb8()
        .write_to(&mut Cursor::new(&mut encoded), FileFormat::Jpeg)
        .unwrap();

        let padded = |markers: usize| [encoded.clone(), b"\xFF\xDA".repeat(markers)].concat();

        assert_eq!((scans(&jpeg(101)), scans(b"GIF89a\xFF\xDA")), (101, 0));
        assert_eq!(status(&padded(99)).count, 1);
        assert_eq!(status(&padded(100)).status, 1);
    }

    #[test]
    fn it_hands_an_unsupported_feature_of_a_known_format_to_the_php_loaders() {
        let mut encoded = Vec::new();

        DynamicImage::ImageLuma8(GrayImage::new(16, 16))
            .write_to(&mut Cursor::new(&mut encoded), FileFormat::Jpeg)
            .unwrap();

        let frame = encoded
            .windows(2)
            .position(|pair| pair == b"\xFF\xC0")
            .unwrap();
        let framed = |marker: u8| {
            let mut image = encoded.clone();
            image[frame + 1] = marker;

            status(&image).status
        };
        let unsupported = [0xC3, 0xC5, 0xC6, 0xC7, 0xC9, 0xCA, 0xCB, 0xCD, 0xCE, 0xCF];

        assert_eq!(unsupported.map(framed), [1; 10]);

        let mut bitmap = Vec::new();

        DynamicImage::ImageRgba8(RgbaImage::new(2, 2))
            .write_to(&mut Cursor::new(&mut bitmap), FileFormat::Bmp)
            .unwrap();
        bitmap[30] = 4;

        assert_eq!(status(&bitmap).status, 3);
    }

    #[test]
    fn it_flattens_a_transparent_background_onto_white() {
        assert_eq!(
            status(&png(
                &[symbol("HELLO", QrCodeEcc::Medium, 2, 3)],
                Rgba([0; 4])
            ))
            .count,
            1
        );
    }

    #[test]
    fn it_refuses_an_arena_one_byte_short_without_writing_past_it() {
        let digits = "7".repeat(7089);
        let image = png(
            &[QrCode::encode_segments_advanced(
                &[QrSegment::make_numeric(&digits)],
                QrCodeEcc::Low,
                Version::new(40),
                Version::new(40),
                None,
                false,
            )
            .unwrap()],
            Rgba([255; 4]),
        );
        let mut slots = [QrDecodeSymbol::default()];
        let mut payload = vec![0xAB; 14_177 + 16];

        assert_eq!(
            decode(&image, 8192, &mut slots, &mut payload[..14_177]).status,
            2
        );
        assert!(payload.iter().all(|byte| *byte == 0xAB));
        assert_eq!(decoded(&image, 1, 16 * 1024).0.payload_length, 14_178);
    }

    #[test]
    fn it_stops_at_the_symbol_limit() {
        let image = png(
            &[
                symbol("FIRST", QrCodeEcc::Medium, 2, 0),
                symbol("SECOND", QrCodeEcc::Medium, 2, 0),
            ],
            Rgba([255; 4]),
        );

        assert_eq!(decoded(&image, 1, 16 * 1024).0.count, 1);
        assert_eq!(decoded(&image, 2, 16 * 1024).0.count, 2);
    }

    #[test]
    fn it_keeps_the_symbol_layout_of_the_header() {
        assert_eq!(size_of::<QrDecodeSymbol>(), 68);
        assert_eq!(offset_of!(QrDecodeSymbol, text_offset), 32);
        assert_eq!(offset_of!(QrDecodeSymbol, rotation), 48);
        assert_eq!(offset_of!(QrDecodeSymbol, sequence_index), 52);
        assert_eq!(offset_of!(QrDecodeSymbol, version), 58);
        assert_eq!(offset_of!(QrDecodeSymbol, has_eci), 62);
        assert_eq!(size_of::<QrDecodeResult>(), 20);
    }
}

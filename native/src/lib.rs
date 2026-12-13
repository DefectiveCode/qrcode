pub mod decode;
mod kanji;
mod options;
mod segmentation;

use std::ffi::c_char;
use std::panic::{self, AssertUnwindSafe};
use std::slice;

use decode::{Failure, QrDecodeResult, QrDecodeSymbol};
use options::Options;
use qrcodegen::{QrCode, QrSegment, QrSegmentMode, Version};

pub use kanji::value as kanji_value;

#[repr(C)]
#[derive(Clone, Copy, Debug)]
pub struct QrEncodeOptions {
    pub error_correction: u8,
    pub mode: u8,
    pub min_version: u8,
    pub max_version: u8,
    pub mask: i8,
    pub boost_error_correction: bool,
    pub kanji: bool,
    pub optimize_for: u8,
    pub eci: u32,
}

#[repr(C)]
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub struct QrEncodeResult {
    pub status: i32,
    pub version: u8,
    pub error_correction: u8,
    pub mask: u8,
    pub size: u8,
}

#[repr(i32)]
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum Status {
    Ok = 0,
    DataTooLong = 1,
    InvalidOptions = 2,
    InvalidData = 3,
}

impl From<Status> for QrEncodeResult {
    fn from(status: Status) -> Self {
        Self {
            status: status as i32,
            version: 0,
            error_correction: 0,
            mask: 0,
            size: 0,
        }
    }
}

/// # Safety
///
/// `data` must point to `data_len` initialized bytes and `options` to a valid
/// `QrEncodeOptions`. `modules` must point to `modules_capacity` initialized
/// bytes that nothing else reads or writes during the call. Each pointer must be
/// non-null and aligned, each buffer must lie within one allocation no larger
/// than `isize::MAX` bytes, and the buffers must not overlap.
#[unsafe(no_mangle)]
pub unsafe extern "C" fn qr_encode(
    data: *const c_char,
    data_len: usize,
    options: *const QrEncodeOptions,
    modules: *mut u8,
    modules_capacity: usize,
) -> QrEncodeResult {
    let data = unsafe { slice::from_raw_parts(data.cast::<u8>(), data_len) };
    let options = unsafe { &*options };
    let modules = unsafe { slice::from_raw_parts_mut(modules, modules_capacity) };

    shielded(|| encode(data, options, modules), Status::InvalidData)
}

/// # Safety
///
/// `image` must point to `image_len` initialized bytes. `symbols` must point to
/// `max_symbols` initialized `QrDecodeSymbol`s and `payload` to `payload_capacity`
/// initialized bytes, neither read or written by anything else during the call.
/// Each pointer must be non-null and aligned, each buffer must lie within one
/// allocation no larger than `isize::MAX` bytes, and the buffers must not overlap.
#[unsafe(no_mangle)]
pub unsafe extern "C" fn qr_decode(
    image: *const c_char,
    image_len: usize,
    limit: u32,
    max_symbols: u8,
    symbols: *mut QrDecodeSymbol,
    payload: *mut u8,
    payload_capacity: usize,
) -> QrDecodeResult {
    let image = unsafe { slice::from_raw_parts(image.cast::<u8>(), image_len) };
    let symbols = unsafe { slice::from_raw_parts_mut(symbols, usize::from(max_symbols)) };
    let payload = unsafe { slice::from_raw_parts_mut(payload, payload_capacity) };

    shielded(
        || decode::decode(image, limit, symbols, payload),
        Failure::InvalidImage,
    )
}

#[unsafe(no_mangle)]
pub extern "C" fn qr_version() -> *const c_char {
    concat!(env!("QRCODE_VERSION"), "\0").as_ptr().cast()
}

fn shielded<T>(work: impl FnOnce() -> T, fallback: impl Into<T>) -> T {
    panic::catch_unwind(AssertUnwindSafe(work)).unwrap_or_else(|_| fallback.into())
}

pub fn encode(data: &[u8], options: &QrEncodeOptions, modules: &mut [u8]) -> QrEncodeResult {
    Options::try_from(options)
        .and_then(|options| options.encode(data))
        .and_then(|qr| write_into(&qr, modules))
        .unwrap_or_else(QrEncodeResult::from)
}

pub fn segments(
    data: &[u8],
    options: &QrEncodeOptions,
    version: u8,
) -> Result<Vec<QrSegment>, Status> {
    Options::try_from(options)?.segments(data, Version::new(version))
}

pub fn describe(segments: &[QrSegment], options: &QrEncodeOptions) -> String {
    segments
        .iter()
        .map(|segment| match segment.mode() {
            QrSegmentMode::Eci => format!("E{}", options.eci),
            QrSegmentMode::Numeric => format!("N{}", segment.num_chars()),
            QrSegmentMode::Alphanumeric => format!("A{}", segment.num_chars()),
            QrSegmentMode::Byte => format!("B{}", segment.num_chars()),
            QrSegmentMode::Kanji => format!("K{}", segment.num_chars()),
        })
        .collect::<Vec<_>>()
        .join(",")
}

fn write_into(qr: &QrCode, modules: &mut [u8]) -> Result<QrEncodeResult, Status> {
    let size = qr.size();
    let target = modules
        .get_mut(..(size * size) as usize)
        .ok_or(Status::InvalidOptions)?;

    target
        .iter_mut()
        .zip((0..size).flat_map(|y| (0..size).map(move |x| (x, y))))
        .for_each(|(module, (x, y))| *module = u8::from(qr.get_module(x, y)));

    Ok(QrEncodeResult {
        status: Status::Ok as i32,
        version: qr.version().value(),
        error_correction: qr.error_correction_level() as u8,
        mask: qr.mask().value(),
        size: size as u8,
    })
}

#[cfg(test)]
mod tests {
    use std::ffi::CStr;
    use std::mem::offset_of;

    use super::*;

    const VALID: QrEncodeOptions = QrEncodeOptions {
        error_correction: 1,
        mode: 0,
        min_version: 1,
        max_version: 40,
        mask: -1,
        boost_error_correction: true,
        kanji: true,
        optimize_for: 0,
        eci: 0,
    };

    fn status(options: QrEncodeOptions, capacity: usize) -> i32 {
        let mut modules = vec![0; capacity];

        unsafe {
            qr_encode(
                c"HELLO".as_ptr(),
                5,
                &options,
                modules.as_mut_ptr(),
                capacity,
            )
        }
        .status
    }

    #[test]
    fn it_rejects_out_of_range_options_without_panicking() {
        let invalid = [
            QrEncodeOptions {
                error_correction: 4,
                ..VALID
            },
            QrEncodeOptions { mode: 5, ..VALID },
            QrEncodeOptions {
                min_version: 0,
                ..VALID
            },
            QrEncodeOptions {
                max_version: 41,
                ..VALID
            },
            QrEncodeOptions {
                min_version: 10,
                max_version: 9,
                ..VALID
            },
            QrEncodeOptions { mask: -2, ..VALID },
            QrEncodeOptions { mask: 8, ..VALID },
            QrEncodeOptions {
                optimize_for: 2,
                ..VALID
            },
            QrEncodeOptions {
                eci: 1_000_000,
                ..VALID
            },
        ];

        assert!(
            invalid
                .into_iter()
                .all(|options| status(options, 177 * 177) == Status::InvalidOptions as i32)
        );
    }

    #[test]
    fn it_keeps_the_options_struct_at_twelve_bytes_with_the_eci_last() {
        assert_eq!(size_of::<QrEncodeOptions>(), 12);
        assert_eq!(offset_of!(QrEncodeOptions, kanji), 6);
        assert_eq!(offset_of!(QrEncodeOptions, optimize_for), 7);
        assert_eq!(offset_of!(QrEncodeOptions, eci), 8);
    }

    #[test]
    fn it_rejects_a_buffer_smaller_than_the_symbol() {
        assert_eq!(status(VALID, 21 * 21 - 1), Status::InvalidOptions as i32);
        assert_eq!(status(VALID, 21 * 21), Status::Ok as i32);
    }

    #[test]
    fn it_turns_a_panic_into_an_error_status() {
        assert_eq!(
            shielded::<QrDecodeResult>(|| panic!("decoder"), Failure::InvalidImage),
            QrDecodeResult::from(Failure::InvalidImage)
        );
        assert_eq!(
            shielded::<QrEncodeResult>(|| panic!("encoder"), Status::InvalidData),
            QrEncodeResult::from(Status::InvalidData)
        );
    }

    #[test]
    fn it_reports_the_version_it_was_built_with() {
        assert_eq!(
            unsafe { CStr::from_ptr(qr_version()) }.to_str(),
            Ok(env!("QRCODE_VERSION"))
        );
    }
}

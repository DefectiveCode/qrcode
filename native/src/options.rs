use std::str;

use qrcodegen::{Mask, QrCode, QrCodeEcc, QrSegment, Version};

use crate::{QrEncodeOptions, Status, kanji};

const MAX_LENGTH: usize = 7089;

const LEVELS: [QrCodeEcc; 4] = [
    QrCodeEcc::Low,
    QrCodeEcc::Medium,
    QrCodeEcc::Quartile,
    QrCodeEcc::High,
];

const MODES: [Mode; 5] = [
    Mode::Auto,
    Mode::Numeric,
    Mode::Alphanumeric,
    Mode::Byte,
    Mode::Kanji,
];

#[derive(Clone, Copy, Debug, PartialEq, Eq)]
enum Mode {
    Auto,
    Numeric,
    Alphanumeric,
    Byte,
    Kanji,
}

#[derive(Clone, Copy, Debug)]
pub struct Options {
    error_correction: QrCodeEcc,
    mode: Mode,
    min_version: Version,
    max_version: Version,
    mask: Option<Mask>,
    boost_error_correction: bool,
    eci: u32,
}

impl TryFrom<&QrEncodeOptions> for Options {
    type Error = Status;

    fn try_from(options: &QrEncodeOptions) -> Result<Self, Status> {
        let in_range = (1..=40).contains(&options.min_version)
            && (options.min_version..=40).contains(&options.max_version)
            && (-1..=7).contains(&options.mask)
            && options.optimize_for < 2
            && options.eci < 1_000_000;

        if !in_range {
            return Err(Status::InvalidOptions);
        }

        Ok(Self {
            error_correction: *LEVELS
                .get(usize::from(options.error_correction))
                .ok_or(Status::InvalidOptions)?,
            mode: *MODES
                .get(usize::from(options.mode))
                .ok_or(Status::InvalidOptions)?,
            min_version: Version::new(options.min_version),
            max_version: Version::new(options.max_version),
            mask: u8::try_from(options.mask).ok().map(Mask::new),
            boost_error_correction: options.boost_error_correction,
            eci: options.eci,
        })
    }
}

impl Options {
    pub fn encode(&self, data: &[u8]) -> Result<QrCode, Status> {
        if data.len() > MAX_LENGTH {
            return Err(Status::DataTooLong);
        }

        QrCode::encode_segments_advanced(
            &self.segments(data)?,
            self.error_correction,
            self.min_version,
            self.max_version,
            self.mask,
            self.boost_error_correction,
        )
        .map_err(|_| Status::DataTooLong)
    }

    fn segments(&self, data: &[u8]) -> Result<Vec<QrSegment>, Status> {
        let eci = (self.eci != 0).then(|| QrSegment::make_eci(self.eci));

        Ok(eci.into_iter().chain(self.data_segments(data)?).collect())
    }

    fn data_segments(&self, data: &[u8]) -> Result<Vec<QrSegment>, Status> {
        match self.mode {
            Mode::Auto => Ok(str::from_utf8(data).map_or_else(
                |_| vec![QrSegment::make_bytes(data)],
                QrSegment::make_segments,
            )),
            Mode::Numeric => {
                text(data, QrSegment::is_numeric).map(|text| vec![QrSegment::make_numeric(text)])
            }
            Mode::Alphanumeric => text(data, QrSegment::is_alphanumeric)
                .map(|text| vec![QrSegment::make_alphanumeric(text)]),
            Mode::Byte => Ok(vec![QrSegment::make_bytes(data)]),
            Mode::Kanji => kanji::segment(data).map(|segment| vec![segment]),
        }
    }
}

fn text(data: &[u8], encodable: fn(&str) -> bool) -> Result<&str, Status> {
    str::from_utf8(data)
        .ok()
        .filter(|text| encodable(text))
        .ok_or(Status::InvalidData)
}

#[cfg(test)]
mod tests {
    use qrcodegen::QrSegmentMode;

    use super::*;

    fn options(mode: u8, eci: u32) -> Options {
        Options::try_from(&QrEncodeOptions {
            error_correction: 1,
            mode,
            min_version: 1,
            max_version: 40,
            mask: -1,
            boost_error_correction: true,
            kanji: true,
            optimize_for: 0,
            eci,
        })
        .unwrap()
    }

    #[test]
    fn it_prepends_the_eci_designator() {
        let segments = options(3, 26).segments("é".as_bytes()).unwrap();
        let bits: String = segments[0]
            .data()
            .iter()
            .map(|&bit| if bit { '1' } else { '0' })
            .collect();

        assert_eq!(segments[0].mode(), QrSegmentMode::Eci);
        assert_eq!(bits, "00011010");
        assert_eq!(segments[1].mode(), QrSegmentMode::Byte);
    }

    #[test]
    fn it_encodes_auto_mode_like_make_segments() {
        let modes = ["8675309", "HELLO WORLD", "hello", ""].map(|text| {
            options(0, 0)
                .segments(text.as_bytes())
                .unwrap()
                .iter()
                .map(QrSegment::mode)
                .collect::<Vec<_>>()
        });

        assert_eq!(
            modes,
            [
                vec![QrSegmentMode::Numeric],
                vec![QrSegmentMode::Alphanumeric],
                vec![QrSegmentMode::Byte],
                vec![]
            ]
        );
        assert_eq!(
            options(0, 0).segments(&[0xff, 0x30]).unwrap()[0].num_chars(),
            2
        );
    }

    #[test]
    fn it_rejects_characters_outside_a_forced_mode() {
        assert_eq!(
            options(1, 0).segments(b"12a").err(),
            Some(Status::InvalidData)
        );
        assert_eq!(
            options(2, 0).segments(b"hello").err(),
            Some(Status::InvalidData)
        );
        assert_eq!(
            options(4, 0).segments(b"A").err(),
            Some(Status::InvalidData)
        );
    }

    #[test]
    fn it_rejects_data_longer_than_any_symbol_before_validating_it() {
        assert_eq!(
            options(1, 0).encode(&[b'a'; 7090]).err(),
            Some(Status::DataTooLong)
        );
    }
}

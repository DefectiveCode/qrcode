use std::str;

use qrcodegen::{Mask, QrCode, QrCodeEcc, QrSegment, Version};

use crate::{QrEncodeOptions, Status, kanji, segmentation};

const MAX_LENGTH: usize = 7089;

const CLASSES: [(u8, u8); 3] = [(1, 9), (10, 26), (27, 40)];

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

const OPTIMIZATIONS: [Optimize; 2] = [Optimize::Size, Optimize::Speed];

#[derive(Clone, Copy, Debug, PartialEq, Eq)]
enum Optimize {
    Size,
    Speed,
}

#[derive(Clone, Copy, Debug)]
pub struct Options {
    error_correction: QrCodeEcc,
    mode: Mode,
    min_version: Version,
    max_version: Version,
    mask: Option<Mask>,
    boost_error_correction: bool,
    kanji: bool,
    optimize_for: Optimize,
    eci: u32,
}

impl TryFrom<&QrEncodeOptions> for Options {
    type Error = Status;

    fn try_from(options: &QrEncodeOptions) -> Result<Self, Status> {
        let in_range = (1..=40).contains(&options.min_version)
            && (options.min_version..=40).contains(&options.max_version)
            && (-1..=7).contains(&options.mask)
            && options.eci < 1_000_000
            && (options.mode != Mode::Kanji as u8 || options.eci == 0);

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
            kanji: options.kanji,
            optimize_for: *OPTIMIZATIONS
                .get(usize::from(options.optimize_for))
                .ok_or(Status::InvalidOptions)?,
            eci: options.eci,
        })
    }
}

impl Options {
    pub fn encode(&self, data: &[u8]) -> Result<QrCode, Status> {
        if data.len() > MAX_LENGTH {
            return Err(Status::DataTooLong);
        }

        CLASSES
            .iter()
            .map(|&(low, high)| {
                (
                    low.max(self.min_version.value()),
                    high.min(self.max_version.value()),
                )
            })
            .filter(|(min, max)| min <= max)
            .find_map(|(min, max)| {
                self.encode_within(data, Version::new(min), Version::new(max))
                    .transpose()
            })
            .unwrap_or(Err(Status::DataTooLong))
    }

    fn encode_within(
        &self,
        data: &[u8],
        min: Version,
        max: Version,
    ) -> Result<Option<QrCode>, Status> {
        Ok(QrCode::encode_segments_advanced(
            &self.segments(data, min)?,
            self.error_correction,
            min,
            max,
            self.mask,
            self.boost_error_correction,
        )
        .ok())
    }

    pub fn segments(&self, data: &[u8], version: Version) -> Result<Vec<QrSegment>, Status> {
        let eci = (self.eci != 0).then(|| QrSegment::make_eci(self.eci));

        Ok(eci
            .into_iter()
            .chain(self.data_segments(data, version)?)
            .collect())
    }

    fn data_segments(&self, data: &[u8], version: Version) -> Result<Vec<QrSegment>, Status> {
        match self.mode {
            Mode::Auto => match str::from_utf8(data) {
                Ok(text) if self.optimize_for == Optimize::Size && matches!(self.eci, 0 | 26) => {
                    segmentation::segments(text, version, self.kanji && self.eci == 0)
                }
                Ok(text) => Ok(QrSegment::make_segments(text)),
                Err(_) => Ok(vec![QrSegment::make_bytes(data)]),
            },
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

    const AUTO: QrEncodeOptions = QrEncodeOptions {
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

    fn options(mode: u8, eci: u32) -> Options {
        Options::try_from(&QrEncodeOptions { mode, eci, ..AUTO }).unwrap()
    }

    fn described(data: &[u8], options: QrEncodeOptions, version: u8) -> String {
        crate::describe(
            &Options::try_from(&options)
                .unwrap()
                .segments(data, Version::new(version))
                .unwrap(),
            &options,
        )
    }

    #[test]
    fn it_prepends_the_eci_designator() {
        let segments = options(3, 26)
            .segments("é".as_bytes(), Version::new(1))
            .unwrap();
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
    fn it_splits_auto_mode_into_the_cheapest_segments_behind_its_gates() {
        let speed = QrEncodeOptions {
            optimize_for: 1,
            ..AUTO
        };
        let without_kanji = QrEncodeOptions {
            kanji: false,
            ..AUTO
        };
        let eci = QrEncodeOptions { eci: 26, ..AUTO };
        let rows: [(&[u8], QrEncodeOptions, u8, &str); 24] = [
            (b"AAAAAAa", AUTO, 1, "A6,B1"),
            (b"a1234567b", AUTO, 1, "B1,N7,B1"),
            (b"a1234567b", AUTO, 10, "B9"),
            (b"a12345678b", AUTO, 10, "B1,N8,B1"),
            (b"a12345678b", AUTO, 27, "B10"),
            (b"8675309", AUTO, 1, "N7"),
            (b"HELLO WORLD", AUTO, 1, "A11"),
            (b"https://defectivecode.com", AUTO, 1, "B25"),
            (b"", AUTO, 1, ""),
            ("点茗abc".as_bytes(), AUTO, 1, "K2,B3"),
            ("点茗abc".as_bytes(), without_kanji, 1, "B9"),
            (
                "Tokyo Tower 東京タワー 333m".as_bytes(),
                AUTO,
                1,
                "B12,K5,B5",
            ),
            ("東京 café".as_bytes(), AUTO, 1, "B12"),
            ("a点b".as_bytes(), AUTO, 1, "B5"),
            ("点".as_bytes(), AUTO, 1, "K1"),
            (b"1", AUTO, 1, "N1"),
            ("abc点茗".as_bytes(), AUTO, 1, "B3,K2"),
            (b"a1234567b", speed, 1, "B9"),
            ("漢字テスト".as_bytes(), speed, 1, "B15"),
            ("漢字テスト".as_bytes(), AUTO, 1, "K5"),
            ("漢字テスト".as_bytes(), eci, 1, "E26,B15"),
            ("漢字テスト".as_bytes(), without_kanji, 1, "B15"),
            (b"\xff1234567890", AUTO, 1, "B11"),
            (b"\xff1234567890", AUTO, 27, "B11"),
        ];

        assert_eq!(
            rows.map(|(data, options, version, _)| described(data, options, version)),
            rows.map(|(_, _, _, expected)| expected.to_string())
        );
    }

    #[test]
    fn it_keeps_single_mode_segments_for_other_ecis_and_forced_modes() {
        assert_eq!(
            described(b"a1234567b", QrEncodeOptions { eci: 3, ..AUTO }, 1),
            "E3,B9"
        );
        assert_eq!(
            described(b"12345", QrEncodeOptions { mode: 3, ..AUTO }, 1),
            "B5"
        );
    }

    #[test]
    fn it_rejects_characters_outside_a_forced_mode() {
        assert_eq!(
            options(1, 0).segments(b"12a", Version::new(1)).err(),
            Some(Status::InvalidData)
        );
        assert_eq!(
            options(2, 0).segments(b"hello", Version::new(1)).err(),
            Some(Status::InvalidData)
        );
        assert_eq!(
            options(4, 0).segments(b"A", Version::new(1)).err(),
            Some(Status::InvalidData)
        );
    }

    #[test]
    fn it_rejects_kanji_mode_with_an_eci() {
        assert_eq!(
            Options::try_from(&QrEncodeOptions {
                mode: 4,
                eci: 26,
                ..AUTO
            })
            .err(),
            Some(Status::InvalidOptions)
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

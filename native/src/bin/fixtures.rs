use std::fs;
use std::io;
use std::path::Path;

use qrcode::{QrEncodeOptions, QrEncodeResult, encode, kanji_value, segments};
use qrcodegen::QrSegmentMode;

type Case = (Vec<u8>, QrEncodeOptions);

const HEADER: &str = "data_hex\tmode\tecl\tmin_version\tmax_version\tmask\tboost\tkanji\toptimize_for\teci\tstatus\tversion\tout_ecl\tout_mask\tsegments\tmodules_hex";
const CAPACITY: usize = 177 * 177;
const LEVELS: [u8; 4] = [0, 1, 2, 3];
const MODES: [u8; 4] = [1, 2, 3, 4];
const VERSIONS: [u8; 9] = [1, 2, 6, 7, 9, 10, 26, 27, 40];
const NUMERIC: &str = "0123456789";
const ALPHANUMERIC: &str = "0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ $%*+-./:";
const BYTES: &[u8] = b"Defective Code \xe2\x9c\x93 \x00\x7f\x80\xfe\xff";
const KANJI: &str = "点茗漢字亜腕弌熙①㈱Ⅰ㍉";
const TEXTS: [&[u8]; 6] = [
    b"8675309",
    b"HELLO WORLD",
    b"https://defectivecode.com",
    "h\u{e9}llo w\u{f6}rld \u{2713} 点茗".as_bytes(),
    b"\xff\xfeA\x00",
    b"",
];
const UTF8: &str = "h\u{e9}llo w\u{f6}rld \u{2713}";
const SEGMENTED: [&[u8]; 15] = [
    b"AAAAAAa",
    b"a1234567b",
    b"a12345678b",
    b"8675309",
    b"HELLO WORLD",
    b"https://defectivecode.com",
    b"",
    "点茗abc".as_bytes(),
    "Tokyo Tower 東京タワー 333m".as_bytes(),
    "東京 café".as_bytes(),
    "a点b".as_bytes(),
    "漢字テスト".as_bytes(),
    b"\xff1234567890",
    b"https://defectivecode.com/orders/20261006123456",
    "Grüße 2026-10-06 ✓".as_bytes(),
];
const CLASSED: [&[u8]; 2] = [b"a1234567b", b"a12345678b"];
const MIXED: [&str; 4] = [
    "0123456789",
    "ABCDEFGHIJKLMNOPQRSTUVWXYZ ",
    "abcdefghijklmnopqrstuvwxyz",
    "é✓点茗ｱ",
];
const ELIGIBLE: [&str; 4] = [
    "0123456789",
    "ABCDEFGHIJKLMNOPQRSTUVWXYZ ",
    "abcdefghijklmnopqrstuvwxyz",
    "点茗",
];

const DEFAULT: QrEncodeOptions = QrEncodeOptions {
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

fn main() -> io::Result<()> {
    let rows: String = cases().iter().map(row).collect();

    fs::write(
        Path::new(env!("CARGO_MANIFEST_DIR")).join("../tests/Fixtures/encoder.tsv"),
        format!("{HEADER}\n{rows}"),
    )?;
    fs::write(
        Path::new(env!("CARGO_MANIFEST_DIR")).join("../tests/Fixtures/kanji.tsv"),
        format!("code_point\tvalue\n{}", kanji_rows()),
    )
}

fn kanji_rows() -> String {
    ('\0'..=char::MAX)
        .filter_map(|character| {
            kanji_value(character).map(|value| format!("{:04x}\t{value}\n", u32::from(character)))
        })
        .collect()
}

fn cases() -> Vec<Case> {
    [
        grid(),
        auto(),
        unboosted(),
        empty(),
        masks(),
        eci(),
        versions(),
        too_long(),
        invalid(),
        unboosted_eci(),
        kanji(),
        oversized(),
        segmented(),
        fuzz(),
        segmented_eci(),
        speed(),
    ]
    .into_iter()
    .flatten()
    .collect()
}

fn grid() -> Vec<Case> {
    MODES
        .iter()
        .flat_map(|&mode| {
            LEVELS.iter().flat_map(move |&error_correction| {
                VERSIONS.iter().map(move |&version| {
                    (
                        data(mode, capacity(mode, error_correction, version)),
                        QrEncodeOptions {
                            error_correction,
                            mode,
                            ..DEFAULT
                        },
                    )
                })
            })
        })
        .collect()
}

fn auto() -> Vec<Case> {
    LEVELS
        .iter()
        .flat_map(|&error_correction| {
            TEXTS.iter().map(move |&text| {
                (
                    text.to_vec(),
                    QrEncodeOptions {
                        error_correction,
                        ..DEFAULT
                    },
                )
            })
        })
        .collect()
}

fn unboosted() -> Vec<Case> {
    LEVELS
        .iter()
        .flat_map(|&error_correction| {
            TEXTS
                .iter()
                .filter(|text| !text.is_empty())
                .map(move |&text| {
                    (
                        text.to_vec(),
                        QrEncodeOptions {
                            error_correction,
                            boost_error_correction: false,
                            ..DEFAULT
                        },
                    )
                })
        })
        .collect()
}

fn empty() -> Vec<Case> {
    MODES
        .iter()
        .map(|&mode| (Vec::new(), QrEncodeOptions { mode, ..DEFAULT }))
        .collect()
}

fn masks() -> Vec<Case> {
    (0..8)
        .flat_map(|mask| {
            [
                (
                    b"https://defectivecode.com".to_vec(),
                    QrEncodeOptions { mask, ..DEFAULT },
                ),
                (
                    b"HELLO WORLD".to_vec(),
                    QrEncodeOptions {
                        mask,
                        min_version: 7,
                        max_version: 7,
                        ..DEFAULT
                    },
                ),
            ]
        })
        .collect()
}

fn eci() -> Vec<Case> {
    LEVELS
        .iter()
        .flat_map(|&error_correction| {
            [0, 3].map(|mode| {
                (
                    UTF8.into(),
                    QrEncodeOptions {
                        error_correction,
                        mode,
                        eci: 26,
                        ..DEFAULT
                    },
                )
            })
        })
        .chain([899, 999_999].map(|eci| (UTF8.into(), QrEncodeOptions { eci, ..DEFAULT })))
        .collect()
}

fn versions() -> Vec<Case> {
    vec![
        (
            b"HELLO WORLD".to_vec(),
            QrEncodeOptions {
                min_version: 5,
                max_version: 5,
                ..DEFAULT
            },
        ),
        (
            b"HELLO WORLD".to_vec(),
            QrEncodeOptions {
                min_version: 40,
                max_version: 40,
                ..DEFAULT
            },
        ),
        (
            data(3, 18),
            QrEncodeOptions {
                error_correction: 0,
                min_version: 1,
                max_version: 1,
                ..DEFAULT
            },
        ),
    ]
}

fn too_long() -> Vec<Case> {
    LEVELS
        .iter()
        .map(|&error_correction| {
            (
                data(3, capacity(3, error_correction, 40) + 1),
                QrEncodeOptions {
                    error_correction,
                    mode: 3,
                    ..DEFAULT
                },
            )
        })
        .collect()
}

fn invalid() -> Vec<Case> {
    vec![
        (b"12a".to_vec(), QrEncodeOptions { mode: 1, ..DEFAULT }),
        (b"hello".to_vec(), QrEncodeOptions { mode: 2, ..DEFAULT }),
        (b"a".to_vec(), QrEncodeOptions { mode: 4, ..DEFAULT }),
        (b"\xff".to_vec(), QrEncodeOptions { mode: 4, ..DEFAULT }),
        (
            b"HELLO".to_vec(),
            QrEncodeOptions {
                min_version: 0,
                max_version: 0,
                ..DEFAULT
            },
        ),
        (
            b"HELLO".to_vec(),
            QrEncodeOptions {
                min_version: 41,
                max_version: 41,
                ..DEFAULT
            },
        ),
        (
            b"HELLO".to_vec(),
            QrEncodeOptions {
                eci: 1_000_000,
                ..DEFAULT
            },
        ),
    ]
}

fn unboosted_eci() -> Vec<Case> {
    [
        (0, UTF8.as_bytes()),
        (1, b"8675309".as_slice()),
        (3, UTF8.as_bytes()),
    ]
    .into_iter()
    .flat_map(|(mode, text)| {
        [3, 26, 16_384].into_iter().flat_map(move |eci| {
            LEVELS.iter().map(move |&error_correction| {
                (
                    text.to_vec(),
                    QrEncodeOptions {
                        error_correction,
                        mode,
                        boost_error_correction: false,
                        eci,
                        ..DEFAULT
                    },
                )
            })
        })
    })
    .collect()
}

fn kanji() -> Vec<Case> {
    [
        "\u{a2}", "\u{a3}", "\u{ac}", "\u{af}", "\u{2016}", "\u{301c}", "\u{2212}",
    ]
    .map(|text| (text.into(), QrEncodeOptions { mode: 4, ..DEFAULT }))
    .into()
}

fn oversized() -> Vec<Case> {
    vec![
        (vec![b'a'; 7090], QrEncodeOptions { mode: 1, ..DEFAULT }),
        (vec![b'1'; 7090], DEFAULT),
    ]
}

fn segmented_texts() -> Vec<Vec<u8>> {
    SEGMENTED
        .iter()
        .map(|text| text.to_vec())
        .chain([long_text()])
        .collect()
}

fn long_text() -> Vec<u8> {
    [
        "the quick brown fox jumps over the lazy dog "
            .repeat(4)
            .as_bytes(),
        b"1234567",
        "the quick brown fox jumps over the lazy dog "
            .repeat(3)
            .as_bytes(),
        b"end",
    ]
    .concat()
}

fn segmented() -> Vec<Case> {
    let classed = CLASSED.iter().flat_map(|&text| {
        [10, 27].map(|version| {
            (
                text.to_vec(),
                QrEncodeOptions {
                    min_version: version,
                    max_version: version,
                    ..DEFAULT
                },
            )
        })
    });

    segmented_texts()
        .into_iter()
        .map(|text| (text, DEFAULT))
        .chain(classed)
        .flat_map(|(text, options)| {
            LEVELS.iter().flat_map(move |&error_correction| {
                [false, true].map(|kanji| {
                    (
                        text.clone(),
                        QrEncodeOptions {
                            error_correction,
                            kanji,
                            ..options
                        },
                    )
                })
            })
        })
        .collect()
}

fn fuzz() -> Vec<Case> {
    (1..=64)
        .flat_map(|seed| {
            [false, true].map(|kanji| {
                (
                    fuzzed(seed),
                    QrEncodeOptions {
                        error_correction: LEVELS[random(seed, 1 << 40) % 4],
                        kanji,
                        ..DEFAULT
                    },
                )
            })
        })
        .collect()
}

fn fuzzed(seed: u64) -> Vec<u8> {
    let groups = if seed.is_multiple_of(2) {
        MIXED
    } else {
        ELIGIBLE
    };
    let length = random(seed, 1 << 41) % 2000 + 1;
    let block = random(seed, 1 << 42) % 12 + 1;

    (0..length)
        .map(|index| {
            let group: Vec<char> = groups[random(seed, (1 << 32) + (index / block) as u64) % 4]
                .chars()
                .collect();

            group[random(seed, index as u64) % group.len()]
        })
        .collect::<String>()
        .into_bytes()
}

fn random(seed: u64, index: u64) -> usize {
    xorshift(xorshift(
        (seed << 48 ^ index).wrapping_mul(0x9e37_79b9_7f4a_7c15) | 1,
    )) as usize
}

fn xorshift(state: u64) -> u64 {
    let state = state ^ (state << 13);
    let state = state ^ (state >> 7);

    state ^ (state << 17)
}

fn segmented_eci() -> Vec<Case> {
    segmented_texts()
        .into_iter()
        .flat_map(|text| [3, 26].map(|eci| (text.clone(), QrEncodeOptions { eci, ..DEFAULT })))
        .collect()
}

fn speed() -> Vec<Case> {
    [auto(), unboosted(), masks(), eci(), unboosted_eci()]
        .into_iter()
        .flatten()
        .filter(|(_, options)| options.mode == 0)
        .chain(segmented_texts().into_iter().map(|text| (text, DEFAULT)))
        .map(|(text, options)| {
            (
                text,
                QrEncodeOptions {
                    optimize_for: 1,
                    ..options
                },
            )
        })
        .collect()
}

fn capacity(mode: u8, error_correction: u8, version: u8) -> usize {
    let options = QrEncodeOptions {
        error_correction,
        mode,
        max_version: version,
        mask: 0,
        ..DEFAULT
    };

    (0..=7089)
        .collect::<Vec<usize>>()
        .partition_point(|&length| {
            encode(&data(mode, length), &options, &mut [0; CAPACITY]).status == 0
        })
        - 1
}

fn data(mode: u8, length: usize) -> Vec<u8> {
    match mode {
        1 => text(NUMERIC, length),
        2 => text(ALPHANUMERIC, length),
        4 => text(KANJI, length),
        _ => BYTES.iter().copied().cycle().take(length).collect(),
    }
}

fn text(alphabet: &str, length: usize) -> Vec<u8> {
    alphabet
        .chars()
        .cycle()
        .take(length)
        .collect::<String>()
        .into_bytes()
}

fn row((data, options): &Case) -> String {
    let mut modules = vec![0; CAPACITY];
    let result = encode(data, options, &mut modules);
    let size = usize::from(result.size);
    let packed: Vec<u8> = modules[..size * size]
        .chunks(8)
        .map(|chunk| chunk.iter().fold(0, |byte, &module| byte << 1 | module) << (8 - chunk.len()))
        .collect();

    format!(
        "{}\t{}\t{}\t{}\t{}\t{}\t{}\t{}\t{}\t{}\t{}\t{}\t{}\t{}\t{}\t{}\n",
        hex(data),
        options.mode,
        options.error_correction,
        options.min_version,
        options.max_version,
        options.mask,
        u8::from(options.boost_error_correction),
        u8::from(options.kanji),
        options.optimize_for,
        options.eci,
        result.status,
        result.version,
        result.error_correction,
        result.mask,
        described(data, options, &result),
        hex(&packed),
    )
}

fn described(data: &[u8], options: &QrEncodeOptions, result: &QrEncodeResult) -> String {
    match result.status {
        0 => segments(data, options, result.version).unwrap_or_default(),
        _ => Vec::new(),
    }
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

fn hex(bytes: &[u8]) -> String {
    bytes.iter().map(|byte| format!("{byte:02x}")).collect()
}

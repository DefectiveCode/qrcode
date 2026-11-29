use std::str;

use encoding_rs::SHIFT_JIS;
use qrcodegen::{QrSegment, QrSegmentMode};

use crate::Status;

pub fn segment(data: &[u8]) -> Result<QrSegment, Status> {
    let values = str::from_utf8(data)
        .ok()
        .and_then(|text| text.chars().map(value).collect::<Option<Vec<u16>>>())
        .ok_or(Status::InvalidData)?;
    let bits = values
        .iter()
        .flat_map(|&value| (0..13).rev().map(move |bit| (value >> bit) & 1 == 1))
        .collect();

    Ok(QrSegment::new(QrSegmentMode::Kanji, values.len(), bits))
}

const NEC_SPECIAL_ROW: u16 = 0x87;

const WINDOWS_ONLY: [char; 7] = [
    '\u{FF3C}', '\u{FF5E}', '\u{2225}', '\u{FF0D}', '\u{FFE0}', '\u{FFE1}', '\u{FFE2}',
];

pub fn value(character: char) -> Option<u16> {
    let code = match SHIFT_JIS.encode(character.encode_utf8(&mut [0; 4])) {
        (bytes, _, false) if !WINDOWS_ONLY.contains(&character) => {
            <[u8; 2]>::try_from(&*bytes).ok().map(u16::from_be_bytes)
        }
        _ => None,
    }?;
    let base = match code {
        _ if code >> 8 == NEC_SPECIAL_ROW => None,
        0x8140..=0x9FFC => Some(0x8140),
        0xE040..=0xEBBF => Some(0xC140),
        _ => None,
    }?;
    let [high, low] = (code - base).to_be_bytes();

    Some(u16::from(high) * 0xC0 + u16::from(low))
}

#[cfg(test)]
mod tests {
    use super::*;

    fn bits(text: &str) -> String {
        segment(text.as_bytes())
            .unwrap()
            .data()
            .iter()
            .map(|&bit| if bit { '1' } else { '0' })
            .collect()
    }

    #[test]
    fn it_packs_shift_jis_into_thirteen_bit_values() {
        assert_eq!(bits("点茗"), "01101100111111101010101010");
        assert_eq!(segment("点茗".as_bytes()).unwrap().num_chars(), 2);
    }

    #[test]
    fn it_rejects_characters_outside_jis_x_0208() {
        ["①", "㈱", "Ⅰ", "№", "＼", "～", "∥", "－", "￠", "￡", "￢"]
            .iter()
            .for_each(|text| assert_eq!(segment(text.as_bytes()).err(), Some(Status::InvalidData)));
    }

    #[test]
    fn it_accepts_jis_x_0208_symbols_next_to_the_nec_row() {
        assert_eq!(
            segment("■※−￥".as_bytes()).map(|segment| segment.num_chars()),
            Ok(4)
        );
    }

    #[test]
    fn it_rejects_characters_outside_the_kanji_ranges() {
        assert_eq!(segment("a".as_bytes()).err(), Some(Status::InvalidData));
        assert_eq!(segment("ｱ".as_bytes()).err(), Some(Status::InvalidData));
        assert_eq!(segment("😀".as_bytes()).err(), Some(Status::InvalidData));
        assert_eq!(segment("ⅰ".as_bytes()).err(), Some(Status::InvalidData));
        assert_eq!(segment(&[0xff]).err(), Some(Status::InvalidData));
    }
}

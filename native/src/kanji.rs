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

pub fn value(character: char) -> Option<u16> {
    let code = match SHIFT_JIS.encode(character.encode_utf8(&mut [0; 4])) {
        (bytes, _, false) => <[u8; 2]>::try_from(&*bytes).ok().map(u16::from_be_bytes),
        _ => None,
    }?;
    let base = match code {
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
    fn it_accepts_nec_row_characters() {
        assert_eq!(segment("①㈱Ⅰ".as_bytes()).unwrap().num_chars(), 3);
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

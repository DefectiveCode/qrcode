use std::rc::Rc;
use std::{array, iter};

use qrcodegen::{QrSegment, QrSegmentMode, Version};

use crate::{Status, kanji};

const MODES: [QrSegmentMode; 4] = [
    QrSegmentMode::Byte,
    QrSegmentMode::Alphanumeric,
    QrSegmentMode::Numeric,
    QrSegmentMode::Kanji,
];

const WIDTHS: [[u32; 3]; 4] = [[8, 16, 16], [9, 11, 13], [10, 12, 14], [8, 10, 12]];

struct Run {
    mode: QrSegmentMode,
    start: usize,
    end: usize,
    previous: Option<Rc<Run>>,
}

type State = (u32, Option<Rc<Run>>);

pub fn segments(text: &str, version: Version, kanji: bool) -> Result<Vec<QrSegment>, Status> {
    let characters: Vec<char> = text.chars().collect();
    let utf8 = search(&characters, version, false);
    let cheapest = (kanji && eligible(&characters))
        .then(|| search(&characters, version, true))
        .filter(|sjis| sjis.0.div_ceil(6) < utf8.0.div_ceil(6))
        .unwrap_or(utf8);

    iter::successors(cheapest.1, |run| run.previous.clone())
        .collect::<Vec<_>>()
        .iter()
        .rev()
        .map(|run| segment(run, &characters))
        .collect()
}

fn eligible(characters: &[char]) -> bool {
    characters.iter().any(|character| !character.is_ascii())
        && characters
            .iter()
            .all(|&character| character.is_ascii() || kanji::value(character).is_some())
}

fn search(characters: &[char], version: Version, kanji: bool) -> State {
    let heads = WIDTHS.map(|widths| (4 + widths[usize::from((version.value() + 7) / 17)]) * 6);

    characters
        .iter()
        .enumerate()
        .fold(
            heads.map(|head| (head, None)),
            |states, (index, &character)| step(&states, character, index, &heads, kanji),
        )
        .into_iter()
        .reduce(|best, state| if state.0 < best.0 { state } else { best })
        .expect("four states")
}

fn step(
    states: &[State; 4],
    character: char,
    index: usize,
    heads: &[u32; 4],
    kanji: bool,
) -> [State; 4] {
    let extended: [Option<State>; 4] = array::from_fn(|mode| {
        cost(MODES[mode], character, kanji).map(|cost| {
            (
                states[mode].0 + cost,
                Some(extend(&states[mode].1, MODES[mode], index)),
            )
        })
    });

    array::from_fn(|to| {
        iter::once(extended[to].clone())
            .chain(extended.iter().map(|from| {
                from.as_ref()
                    .map(|(cost, run)| (cost.div_ceil(6) * 6 + heads[to], run.clone()))
            }))
            .flatten()
            .reduce(|best, candidate| {
                if candidate.0 < best.0 {
                    candidate
                } else {
                    best
                }
            })
            .expect("one mode always extends")
    })
}

fn cost(mode: QrSegmentMode, character: char, kanji: bool) -> Option<u32> {
    match mode {
        QrSegmentMode::Byte if !kanji || character.is_ascii() => {
            Some(character.len_utf8() as u32 * 48)
        }
        QrSegmentMode::Alphanumeric
            if QrSegment::is_alphanumeric(character.encode_utf8(&mut [0; 4])) =>
        {
            Some(33)
        }
        QrSegmentMode::Numeric if character.is_ascii_digit() => Some(20),
        QrSegmentMode::Kanji if kanji && kanji::value(character).is_some() => Some(78),
        _ => None,
    }
}

fn extend(run: &Option<Rc<Run>>, mode: QrSegmentMode, index: usize) -> Rc<Run> {
    Rc::new(match run {
        Some(head) if head.mode == mode => Run {
            mode,
            start: head.start,
            end: index + 1,
            previous: head.previous.clone(),
        },
        _ => Run {
            mode,
            start: index,
            end: index + 1,
            previous: run.clone(),
        },
    })
}

fn segment(run: &Run, characters: &[char]) -> Result<QrSegment, Status> {
    let text: String = characters[run.start..run.end].iter().collect();

    match run.mode {
        QrSegmentMode::Numeric => Ok(QrSegment::make_numeric(&text)),
        QrSegmentMode::Alphanumeric => Ok(QrSegment::make_alphanumeric(&text)),
        QrSegmentMode::Kanji => kanji::segment(text.as_bytes()),
        _ => Ok(QrSegment::make_bytes(text.as_bytes())),
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    const ALPHABET: [char; 5] = ['0', 'A', 'a', 'é', '点'];

    fn width(mode: QrSegmentMode, version: Version) -> usize {
        let index = MODES
            .iter()
            .position(|&candidate| candidate == mode)
            .unwrap();

        WIDTHS[index][usize::from((version.value() + 7) / 17)] as usize
    }

    fn total(segments: &[QrSegment], version: Version) -> usize {
        segments
            .iter()
            .map(|segment| 4 + width(segment.mode(), version) + segment.data().len())
            .sum()
    }

    fn payload(mode: QrSegmentMode, characters: &[char]) -> usize {
        let count = characters.len();

        match mode {
            QrSegmentMode::Numeric => count / 3 * 10 + [0, 4, 7][count % 3],
            QrSegmentMode::Alphanumeric => count / 2 * 11 + count % 2 * 6,
            QrSegmentMode::Kanji => count * 13,
            _ => characters.iter().map(|c| c.len_utf8() * 8).sum(),
        }
    }

    fn allowed(character: char, kanji: bool) -> Vec<QrSegmentMode> {
        MODES
            .into_iter()
            .filter(|&mode| cost(mode, character, kanji).is_some())
            .collect()
    }

    fn cheapest(characters: &[char], version: Version, kanji: bool) -> Option<usize> {
        characters
            .iter()
            .fold(vec![Vec::new()], |assignments, &character| {
                assignments
                    .iter()
                    .flat_map(|assignment: &Vec<QrSegmentMode>| {
                        allowed(character, kanji)
                            .into_iter()
                            .map(move |mode| [assignment.clone(), vec![mode]].concat())
                    })
                    .collect()
            })
            .iter()
            .map(|assignment| {
                assignment
                    .chunk_by(|left, right| left == right)
                    .scan(0, |start, run| {
                        let characters = &characters[*start..*start + run.len()];
                        *start += run.len();

                        Some(4 + width(run[0], version) + payload(run[0], characters))
                    })
                    .sum()
            })
            .min()
    }

    #[test]
    fn it_finds_the_fewest_bits_over_every_mode_assignment() {
        let strings = (0..=6u32).flat_map(|length| {
            (0..5usize.pow(length)).map(move |index| {
                (0..length)
                    .map(|position| ALPHABET[index / 5usize.pow(position) % 5])
                    .collect::<Vec<char>>()
            })
        });

        strings.for_each(|characters| {
            [1, 10, 27].map(Version::new).iter().for_each(|&version| {
                let text: String = characters.iter().collect();
                let sjis = eligible(&characters)
                    .then(|| cheapest(&characters, version, true))
                    .flatten();
                let expected = [cheapest(&characters, version, false), sjis]
                    .into_iter()
                    .flatten()
                    .min()
                    .unwrap();

                assert_eq!(
                    total(&segments(&text, version, true).unwrap(), version),
                    expected,
                    "{text} at v{}",
                    version.value()
                );
            });
        });
    }
}

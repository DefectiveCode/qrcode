import hashlib
import sys
from collections import Counter
from functools import reduce
from importlib.metadata import version
from itertools import cycle, islice
from pathlib import Path

import qrcode
import segno
from qrcode.util import MODE_8BIT_BYTE, MODE_ALPHA_NUM, MODE_NUMBER, QRData
from segno import consts, encoder

assert segno.__version__ == '1.6.6', segno.__version__
assert version('qrcode') == '8.2', version('qrcode')


def write_padding_bits(buff, version, length):
    if version not in (consts.VERSION_M1, consts.VERSION_M3):
        buff.extend([0] * (-length % 8))


encoder.write_padding_bits = write_padding_bits

FIXTURES = Path(__file__).resolve().parent.parent / 'tests' / 'Fixtures'
HEADER = 'data_hex\tmode\tkanji\toptimize_for\tsegments\tecl\tversion\tmask\teci\treferences\tmodules_sha256'
LEVELS = 'LMQH'
SEGNO_MODES = {'N': consts.MODE_NUMERIC, 'A': consts.MODE_ALPHANUMERIC, 'B': consts.MODE_BYTE, 'K': consts.MODE_KANJI}
QRCODE_MODES = {'N': MODE_NUMBER, 'A': MODE_ALPHA_NUM, 'B': MODE_8BIT_BYTE}
QRCODE_LEVELS = [qrcode.constants.ERROR_CORRECT_L, qrcode.constants.ERROR_CORRECT_M, qrcode.constants.ERROR_CORRECT_Q, qrcode.constants.ERROR_CORRECT_H]
GRID_MODES = {1: 'N', 2: 'A', 3: 'B', 4: 'K'}
NUMERIC = '0123456789'
ALPHANUMERIC = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ $%*+-./:'
BYTES = b'Defective Code \xe2\x9c\x93 \x00\x7f\x80\xfe\xff'
KANJI = '点茗漢字亜腕弌熙■※−￥'
WIDTHS = {'N': (10, 12, 14), 'A': (9, 11, 13), 'B': (8, 16, 16), 'K': (8, 10, 12)}


def main():
    rows, skipped = replayed()
    grid = [row for row in map(gridded, grid_cases()) if row is not None]
    unique = list(dict.fromkeys(rows + grid))
    (FIXTURES / 'reference.tsv').write_text(HEADER + '\n' + ''.join(line + '\n' for line in unique))
    print(f'{len(unique)} rows ({len(rows)} replayed, {len(grid)} grid, {len(rows) + len(grid) - len(unique)} duplicates dropped)')
    for reason, count in sorted(Counter(skipped).items()):
        print(f'skipped {count}: {reason}')


def replayed():
    lines = (FIXTURES / 'encoder.tsv').read_text().rstrip('\n').split('\n')[1:]
    results = [replay(line.split('\t')) for line in lines]

    return [row for row, _ in results if row is not None], [reason for _, reason in results if reason is not None]


def replay(fields):
    data_hex, mode, _, _, _, _, _, kanji, optimize_for, eci, status, version, ecl, mask, segments, modules_hex = fields
    if status != '0':
        return None, None
    reason = skip_reason(segments, int(eci))
    if reason is not None:
        return None, reason
    data = bytes.fromhex(data_hex)
    size = int(version) * 4 + 17
    expected = ''.join(f'{byte:08b}' for byte in bytes.fromhex(modules_hex))[: size * size]

    return checked(data, mode, kanji, optimize_for, segments, int(ecl), int(version), int(mask), int(eci), expected), None


def skip_reason(segments, eci):
    parts = segments.split(',') if segments else []
    if not parts:
        return 'no data segments'
    if any(part[1:] == '0' for part in parts):
        return 'an empty forced-mode segment (segno rejects it)'
    if eci not in (0, 26):
        return f'ECI {eci} (parity only)'
    if eci == 26 and (len(parts) != 2 or not parts[1].startswith('B')):
        return 'ECI 26 before a non-Byte or multiple segments (parity only)'

    return None


def grid_cases():
    return [(mode, ecl, version) for mode in GRID_MODES for ecl in range(4) for version in range(1, 41)]


def gridded(case):
    mode, ecl, version = case
    letter = GRID_MODES[mode]
    count = capacity(letter, ecl, version)
    data = grid_data(letter, count)
    segments = f'{letter}{count}'

    return checked(data, str(mode), '1', '0', segments, ecl, version, (version + ecl) % 8, 0, None)


def capacity(letter, ecl, version):
    bits = consts.SYMBOL_CAPACITY[version][consts.ERROR_MAPPING[LEVELS[ecl]]] - 4 - WIDTHS[letter][(version + 7) // 17]
    fits = {
        'N': lambda count: count // 3 * 10 + (0, 4, 7)[count % 3] <= bits,
        'A': lambda count: count // 2 * 11 + count % 2 * 6 <= bits,
        'B': lambda count: count * 8 <= bits,
        'K': lambda count: count * 13 <= bits,
    }[letter]

    return max(count for count in range(0, 7090) if fits(count))


def grid_data(letter, count):
    if letter == 'B':
        return bytes(islice(cycle(BYTES), count))
    alphabet = {'N': NUMERIC, 'A': ALPHANUMERIC, 'K': KANJI}[letter]

    return ''.join(islice(cycle(alphabet), count)).encode()


def checked(data, mode, kanji, optimize_for, segments, ecl, version, mask, eci, expected):
    parts = split(data, segments)
    references = [('segno', with_segno(parts, ecl, version, mask, eci))]
    if eci == 0 and all(letter != 'K' for letter, _ in parts):
        references.append(('qrcode', with_qrcode(parts, ecl, version, mask)))
    matrices = [matrix for _, matrix in references] + ([expected] if expected is not None else [])
    if len(set(matrices)) != 1:
        sys.exit(f'disagreement on {data.hex()[:40]} {segments} {LEVELS[ecl]} v{version} mask {mask}: ' + ', '.join(name for name, matrix in references if matrix != matrices[-1]))
    names = ','.join(name for name, _ in references)
    digest = hashlib.sha256(matrices[0].encode()).hexdigest()

    return f'{data.hex()}\t{mode}\t{kanji}\t{optimize_for}\t{segments}\t{ecl}\t{version}\t{mask}\t{eci}\t{names}\t{digest}'


def split(data, segments):
    parts = [(part[0], int(part[1:])) for part in segments.split(',') if not part.startswith('E')]
    offsets = reduce(lambda offsets, part: [*offsets, offsets[-1] + width(data[offsets[-1]:], *part)], parts, [0])

    return [(letter, data[start:end]) for (letter, _), start, end in zip(parts, offsets, offsets[1:])]


def width(rest, letter, count):
    if letter != 'K':
        return count

    return len(rest.decode('utf-8', errors='ignore')[:count].encode())


def with_segno(parts, ecl, version, mask, eci):
    content = [segno_segment(letter, data, eci) for letter, data in parts]
    code = segno.make_qr(content, error=LEVELS[ecl], version=version, mask=mask, eci=eci == 26, boost_error=False)
    assert (code.version, code.mask) == (version, mask), (code.version, code.mask)

    return ''.join(str(module) for row in code.matrix for module in row)


def segno_segment(letter, data, eci):
    if letter == 'K':
        return data.decode().replace('−', '－').encode('cp932'), consts.MODE_KANJI
    if letter == 'B' and eci == 26:
        return data, consts.MODE_BYTE, 'utf-8'

    return data, SEGNO_MODES[letter]


def with_qrcode(parts, ecl, version, mask):
    code = qrcode.QRCode(version=version, error_correction=QRCODE_LEVELS[ecl], border=0, mask_pattern=mask)
    for letter, data in parts:
        code.add_data(QRData(data, mode=QRCODE_MODES[letter]))
    code.make(fit=False)

    return ''.join('1' if module else '0' for row in code.get_matrix() for module in row)


main()

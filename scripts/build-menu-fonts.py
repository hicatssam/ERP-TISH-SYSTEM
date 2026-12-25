#!/usr/bin/env python3
"""Make the small font files that the customer menu downloads first.

    pip install fonttools brotli
    python3 scripts/build-menu-fonts.py

Each file keeps the letters and the weights (400-900) that the menu shows. The
complete files stay in the same folder: the browser fetches one only when a
text holds a character that is missing here. Keep the unicode-range values in
public/assets/css/customer-menu/tish-fonts-v1.css equal to the ranges below.
"""
import io
import os

from fontTools import subset
from fontTools.ttLib import TTFont
from fontTools.varLib import instancer

FOLDER = os.path.join(os.path.dirname(__file__), '..', 'public', 'assets', 'fonts', 'tish')

ARABIC = ('U+060C,U+061B,U+061F,U+0621-063A,U+0640-0652,U+0660-066C,U+0670-0671,U+067E,U+0686,'
          'U+0698,U+06A4,U+06A9,U+06AF,U+06CC')
DIGITS = 'U+0020-0040'
LETTERS = ('U+0041-007E,U+00A0,U+00A9,U+00AB,U+00B7,U+00BB,U+00D7,U+200C-200F,U+2013-2014,'
           'U+2018-201A,U+201C-201D,U+2022,U+2026,U+2122,U+2190-2193,U+2212')

FILES = {
    'NotoSansArabic-menu': ('NotoSansArabic-core', ','.join((DIGITS, LETTERS, ARABIC)), (400, 900)),
    'Cairo-menu-arabic': ('Cairo-arabic', ARABIC, (400, 900)),
    'Cairo-menu-digits': ('Cairo-latin', DIGITS, (400, 900)),
    'Cairo-menu-latin': ('Cairo-latin', LETTERS, (400, 900)),
    'Oswald-menu-digits': ('Oswald-core', DIGITS, (400, 700)),
    'Oswald-menu-latin': ('Oswald-core', LETTERS, (400, 700)),
}


def codepoints(ranges):
    for part in ranges.split(','):
        first, _, last = part[2:].partition('-')
        yield from range(int(first, 16), int(last or first, 16) + 1)


for name, (source, ranges, weights) in FILES.items():
    font = instancer.instantiateVariableFont(TTFont(os.path.join(FOLDER, source + '.woff2')), {'wght': weights})
    memory = io.BytesIO()
    font.flavor = None
    font.save(memory)
    memory.seek(0)
    font = TTFont(memory)

    options = subset.Options()
    options.hinting = False
    subsetter = subset.Subsetter(options)
    subsetter.populate(unicodes=codepoints(ranges))
    subsetter.subset(font)

    target = os.path.join(FOLDER, name + '.woff2')
    font.flavor = 'woff2'
    font.save(target)
    print(f'{name}: {os.path.getsize(target)} bytes')

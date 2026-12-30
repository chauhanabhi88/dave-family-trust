"""
One-time OCR of the Trust's printed family book into the sheet that
`php artisan member:import-family-book` reads.

The layout is the one in docs/member_data_example.jpeg: per family, the number and gotra in
red, a maroon table header, one shaded row per person and a blue address cell. Pages are
rendered to images because the book's text is not selectable.

Needs: pip install pymupdf pillow, and Tesseract with the `guj` and `eng` languages.
Delete once the book is imported.
"""

import argparse
import csv
import difflib
import os
import re
import shutil
import subprocess
import sys
import tempfile

from PIL import Image, ImageChops, ImageOps

WIDTH = 3000  # pages are scaled to this width, so the sizes below hold for any source

COLUMNS = ['family_number', 'gotra', 'name', 'relation', 'date_of_birth', 'education',
           'marital_status', 'occupation', 'home_address', 'mobiles', 'page']
CELLS = ['name', 'relation', 'date_of_birth', 'education', 'marital_status', 'occupation']
RELATIONS = ['પોતે', 'પત્ની', 'પતિ', 'પિતા', 'માતા', 'પુત્ર', 'પુત્રી', 'ભાઈ', 'બહેન', 'દાદા',
             'દાદી', 'પૌત્ર', 'પૌત્રી', 'પુત્રવધૂ', 'જમાઈ']
MARITAL = ['પરણિત', 'અપરણિત']
DIGITS = str.maketrans('૦૧૨૩૪૫૬૭૮૯', '0123456789')
# In number fields only: Tesseract reads the digits 2, 5 and 7 as these look-alike letters.
NUMBERS = str.maketrans('૦૧૨૩૪૫૬૭૮૯રપછ', '0123456789257')


def mask(image, red, green, blue):
    """White where every channel is inside its (low, high) range."""
    channels = [band.point(lambda v, lo=lo, hi=hi: 255 if lo <= v <= hi else 0)
                for band, (lo, hi) in zip(image.split(), (red, green, blue))]
    return ImageChops.darker(ImageChops.darker(channels[0], channels[1]), channels[2])


def red_mask(image):
    """The red values: much more red than green or blue, which also survives soft edges."""
    r, g, b = image.split()
    strong = [ImageChops.subtract(r, other).point(lambda v: 255 if v > 80 else 0) for other in (g, b)]
    return ImageChops.darker(*strong)


def rows_of(m, box):
    """Share of set pixels in every pixel row of the box."""
    part = m.crop(box)
    return [v / 255 for v in part.resize((1, part.height), Image.BOX).tobytes()]


def cols_of(m, box):
    part = m.crop(box)
    return [v / 255 for v in part.resize((part.width, 1), Image.BOX).tobytes()]


def runs(flags, minimum=1):
    """(start, end) of every stretch of true values at least `minimum` long."""
    found, start = [], None
    for i, flag in enumerate(list(flags) + [False]):
        if flag and start is None:
            start = i
        elif not flag and start is not None:
            if i - start >= minimum:
                found.append((start, i))
            start = None
    return found


def written(cell):
    """The cell, or None when nothing is printed in it: OCR invents text for an empty one."""
    inner = cell.crop((2, 4, cell.width - 2, cell.height - 4))  # clear of the lines around it
    ink = sum(inner.convert('L').histogram()[:150])
    return cell if ink > 60 else None


def families(page):
    """Cut a page into families: the crops of the red values, the person cells and the address."""
    maroon = mask(page, (90, 175), (15, 75), (10, 70))
    red = red_mask(page)
    shade = mask(page, (225, 255), (200, 252), (150, 225))  # the yellow and pink row colours

    bands = runs([v > 0.55 for v in rows_of(maroon, (0, 0, WIDTH, page.height))], 4)
    result, previous_end = [], 0

    for index, (top, bottom) in enumerate(bands):
        if bottom - top < 70:  # a thin separator, not a table header
            previous_end = bottom
            continue
        # Lines lighter than the maroon running down the header band are the column borders.
        light = mask(page, (0, 255), (110, 255), (0, 255))
        inner = (top + 8, bottom - 8)
        lines = runs([v > 0.85 for v in cols_of(light, (0, inner[0], WIDTH, inner[1]))])
        solid = runs([v > 0.3 for v in cols_of(maroon, (0, inner[0], WIDTH, inner[1]))])
        if not solid:
            continue
        left, right = solid[0][0], solid[-1][1]
        borders = [(a + b) // 2 for a, b in lines if left + 30 < a and b < right - 30 and b - a < 15]
        if len(borders) != 7:  # the title bar and other maroon blocks have no columns
            previous_end = bottom
            continue

        edges = [left] + borders + [right]
        end = next((a for a, _ in bands[index + 1:]), page.height)

        # Row boundaries show as colour changes just inside the name column, where no text is.
        # A column line below the header can sit a little off its header border, so take the
        # position that crosses the most shaded rows.
        x = max((edges[1] + offset for offset in (12, 24, 6, 32)),
                key=lambda at: sum(shade.crop((at, bottom, at + 1, end)).histogram()[255:]))
        colours = [page.getpixel((x, y)) if shade.getpixel((x, y)) else None for y in range(bottom, end)]
        people, start = [], None
        for offset, colour in enumerate(colours + [None]):
            y = bottom + offset
            changed = start is not None and (colour is None or abs(colour[1] - colours[start - bottom][1]) > 14)
            if changed:
                if y - start >= 40:
                    people.append((start, y))
                start = None
            if start is None and colour is not None:
                start = y

        if not people:
            previous_end = bottom
            continue

        # The body's column lines can sit a few pixels off the header's, and a line inside a cell
        # is read as text. A line is unshaded down nearly the whole table; text never is.
        last = people[-1][1]
        filled = cols_of(shade, (0, bottom, WIDTH, last))
        drawn = [(a + b) // 2 for a, b in runs([v < 0.15 for v in filled]) if b - a < 20]
        near = [min((line for line in drawn if abs(line - edge) <= 25), key=lambda line: abs(line - edge), default=edge)
                for edge in edges]
        # Small differences stay on the header's border: moving a crop by a pixel changes the reading.
        cuts = [line if abs(line - edge) > 5 else edge for line, edge in zip(near, edges)]

        info = []  # the red values above the header: name and number, then gotra
        for a, b in runs([v > 0 for v in rows_of(red, (0, previous_end, WIDTH, top))], 15):
            info.append((previous_end + a, previous_end + b))

        def red_text(line, x0, x1):
            """The mask only finds the value; the crop comes from the page, edges intact."""
            if len(info) <= line:
                return None
            found = red.crop((x0, info[line][0], x1, info[line][1])).getbbox()
            if not found:
                return None
            y = info[line][0]
            return page.crop((x0 + found[0] - 12, y + found[1] - 12, x0 + found[2] + 12, y + found[3] + 12))

        result.append({
            'number': red_text(0, int(WIDTH * 0.6), WIDTH) if info else None,
            'gotra': red_text(1, 0, int(WIDTH * 0.6)) if len(info) > 1 else None,
            'people': [{cell: written(page.crop((cuts[i + 1] + 6, a + 4, cuts[i + 2] - 6, b - 4)))
                        for i, cell in enumerate(CELLS)} for a, b in people],
            'address': page.crop((cuts[7] + 6, bottom + 4, cuts[8] - 6, last - 4)),
        })
        previous_end = people[-1][1]

    return result


def pages(path, only):
    if path.lower().endswith('.pdf'):
        import pymupdf

        with pymupdf.open(path) as book:
            for number in only or range(1, len(book) + 1):
                page = book[number - 1]
                pixels = page.get_pixmap(matrix=pymupdf.Matrix(*[WIDTH / page.rect.width] * 2), alpha=False)
                yield number, Image.frombytes('RGB', (pixels.width, pixels.height), pixels.samples)
    else:
        image = Image.open(path).convert('RGB')
        yield 1, image.resize((WIDTH, round(image.height * WIDTH / image.width)), Image.LANCZOS)


def read_text(images, psm, args, folder, lang='guj+eng', scale=1.0):
    """OCR many crops in one Tesseract run, so the language models load only once."""
    listed, texts = [], [''] * len(images)
    for i, image in enumerate(images):
        if image is None:
            continue
        name = os.path.join(folder, f'{psm}-{lang}-{scale}-{i}.png')
        grey = image.convert('L')
        if scale != 1:
            grey = grey.resize((round(grey.width * scale), round(grey.height * scale)), Image.LANCZOS)
        ImageOps.expand(grey, border=20, fill=255 if grey.getpixel((0, 0)) > 128 else 0).save(name)
        listed.append((i, name))
    if not listed:
        return texts

    index = os.path.join(folder, f'list-{psm}-{lang}-{scale}.txt')
    with open(index, 'w', encoding='utf-8') as handle:
        handle.write('\n'.join(name for _, name in listed))
    command = [args.tesseract, index, 'stdout', '-l', lang, '--psm', str(psm)]
    if args.tessdata:
        command += ['--tessdata-dir', args.tessdata]
    done = subprocess.run(command, capture_output=True, encoding='utf-8')
    if done.returncode != 0:
        sys.exit('Tesseract failed: ' + done.stderr.strip()[-500:])
    for (i, _), text in zip(listed, done.stdout.split('\f')):
        texts[i] = text.strip()
    return texts


def closest(value, choices):
    """Snap a slightly misread word to a known one; anything further off stays as read."""
    word = re.sub(r'[\s|.,_\-]+', '', value)
    if word in choices:
        return word
    near = difflib.get_close_matches(word, choices, 1, 0.75)
    return near[0] if near else value


def split_address(text, numbers):
    """
    The address cell ends with the mobile numbers, after "મો.". `text` is the reading used for the
    address, `numbers` a second, digits-friendly reading of the same cell.
    """
    text = ' '.join(text.split())
    marker = r'મો\s*[.,:]'
    after = re.split(marker, ' '.join(numbers.split()))[-1].translate(NUMBERS)
    mobiles = [m.replace(' ', '') for m in re.findall(r'(?<!\d)\d{5} ?\d{5}(?!\d)', after)]
    start = re.search(marker, text) or re.search(r'[0-9૦-૯]{5}\s?[0-9૦-૯]{5}', text)
    address = text[:start.start()] if start else text
    return address.strip(' ,'), ', '.join(mobiles)


def main():
    parser = argparse.ArgumentParser(description=__doc__.split('\n')[1])
    parser.add_argument('source', help='the book (.pdf), or one page as an image')
    parser.add_argument('output', help='the .csv to write')
    parser.add_argument('--pages', help='e.g. 1-5,8 (default: all)')
    parser.add_argument('--tesseract', default=shutil.which('tesseract') or r'C:\Program Files\Tesseract-OCR\tesseract.exe')
    parser.add_argument('--tessdata', help='folder holding guj.traineddata and eng.traineddata')
    parser.add_argument('--dump-cells', help='only cut the pages up into this folder, without OCR')
    args = parser.parse_args()

    only = []
    for part in (args.pages or '').split(','):
        if part:
            first, _, last = part.partition('-')
            only += range(int(first), int(last or first) + 1)

    if not args.dump_cells and not os.path.isfile(args.tesseract):
        sys.exit('Tesseract is not installed: winget install UB-Mannheim.TesseractOCR (tick Gujarati), or pass --tesseract.')

    rows, empty = [], []
    for number, page in pages(args.source, only):
        found = families(page)
        if not found:
            empty.append(number)
        if args.dump_cells:
            os.makedirs(args.dump_cells, exist_ok=True)
            for f, family in enumerate(found, 1):
                stem = os.path.join(args.dump_cells, f'p{number}f{f}')
                for key in ('number', 'gotra', 'address'):
                    if family[key]:
                        family[key].save(f'{stem}-{key}.png')
                for p, person in enumerate(family['people'], 1):
                    for cell, image in person.items():
                        if image:
                            image.save(f'{stem}-r{p}-{cell}.png')
            print(f'page {number}: {len(found)} families, {[len(f["people"]) for f in found]} people', flush=True)
            continue

        with tempfile.TemporaryDirectory() as folder:  # the crops are personal data
            people = [person for family in found for person in family['people']]
            cells = read_text([person[cell] for person in people for cell in CELLS], 7, args, folder)
            # Numbers read far better as Gujarati only and near the print size.
            births = read_text([person['date_of_birth'] for person in people], 7, args, folder, 'guj', 0.35)
            serials = read_text([family['number'] for family in found], 7, args, folder, 'guj', 0.5)
            gotras = read_text([family['gotra'] for family in found], 7, args, folder, 'guj', 0.5)
            addresses = read_text([family['address'] for family in found], 6, args, folder)
            numbers = read_text([family['address'] for family in found], 6, args, folder, 'guj', 0.5)

        texts, born = iter(cells), iter(births)
        for f, family in enumerate(found):
            family_number = re.sub(r'\D', '', serials[f].translate(NUMBERS))
            address, mobiles = split_address(addresses[f], numbers[f])
            for p, _ in enumerate(family['people']):
                row = dict.fromkeys(COLUMNS, '')
                row.update({cell: ' '.join(next(texts).split()).strip(' |') for cell in CELLS})
                row['relation'] = closest(row['relation'], RELATIONS)
                row['marital_status'] = closest(row['marital_status'], MARITAL)
                row['date_of_birth'] = re.sub(r'[^0-9\-/]', '', next(born).translate(NUMBERS))
                row['family_number'] = family_number
                row['page'] = number
                if p == 0:  # the book always lists the head first
                    row['relation'] = RELATIONS[0]
                    row.update({'gotra': gotras[f], 'home_address': address, 'mobiles': mobiles})
                rows.append(row)
        print(f'page {number}: {len(found)} families', flush=True)

    if not args.dump_cells:
        with open(args.output, 'w', encoding='utf-8-sig', newline='') as handle:
            writer = csv.DictWriter(handle, COLUMNS)
            writer.writeheader()
            writer.writerows(rows)
        print(f'{len(rows)} people written to {args.output}')
    if empty:
        print('No family table found on page(s): ' + ', '.join(map(str, empty)))


if __name__ == '__main__':
    main()

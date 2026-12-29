"""Research-only extraction of public geographic reference data; no application code.

Run from workspace root with pypdf and pdfplumber available.
Keep source PDFs unchanged. All output remains a review candidate.
"""
from pathlib import Path
import csv
import json
import re
import sys
import unicodedata

for tool_dir in ['tmp/region-pdf-tools', 'tmp/research-python']:
    if Path(tool_dir).exists():
        sys.path.insert(0, tool_dir)
import pdfplumber

BASE = Path('data/regions')
PDF = BASE / 'sources/jornal-2026-29-b-corrected.pdf'
SOURCE_URL = 'https://www.mj.gov.tl/jornal/public/docs/2026/serie_1/SERIE_I_NO_29_B.pdf'
ANNEXES = [('I', 'Aileu'), ('II', 'Ainaro'), ('III', 'Ataúro'), ('IV', 'Baucau'),
           ('V', 'Bobonaro'), ('VI', 'Covalima'), ('VII', 'Díli'), ('VIII', 'Ermera'),
           ('IX', 'Lautém'), ('X', 'Liquiçá'), ('XI', 'Manatuto'), ('XII', 'Manufahi'),
           ('XIII', 'Oe-Cusse Ambeno'), ('XIV', 'Viqueque')]


def clusters(values, tolerance=3):
    groups = []
    for v in sorted(values):
        if not groups or v - groups[-1][-1] > tolerance:
            groups.append([v])
        else:
            groups[-1].append(v)
    return [sum(g) / len(g) for g in groups]


def clean(s):
    return unicodedata.normalize('NFC', re.sub(r'\s+', ' ', s)).strip()


def text_in(page, x0, x1, top, bottom):
    chars = [c for c in page.chars if x0 < (c['x0'] + c['x1']) / 2 < x1
             and top < (c['top'] + c['bottom']) / 2 < bottom]
    return clean(pdfplumber.utils.extract_text(chars, x_tolerance=2, y_tolerance=3))


def numeric_cells(page, x0, x1):
    words = page.extract_words(x_tolerance=2, y_tolerance=2)
    return [(int(w['text']), (w['top'] + w['bottom']) / 2) for w in words
            if x0 < (w['x0'] + w['x1']) / 2 < x1 and w['text'].isdigit()
            and 45 < w['top'] and w['bottom'] < 795]


def interval(lines, y):
    return max([v for v in lines if v < y] or [45]), min([v for v in lines if v > y] or [795])


def visible_edge(edge):
    color = edge.get('non_stroking_color') if edge.get('fill') else edge.get('stroking_color')
    if isinstance(color, (tuple, list)):
        return max(color) < 0.5
    return color is None or color < 0.5


def main():
    sucos, aldeias, pages, issues, posto_regions = [], [], [], [], []
    municipality = None
    with pdfplumber.open(PDF) as pdf:
        for index, page in enumerate(pdf.pages[2:], start=3):
            text = page.extract_text() or ''
            match = re.search(r'ANEXO\s+([IVX]+)\s*[-–]', text)
            if match:
                municipality = dict(ANNEXES)[match.group(1)]
            assert municipality, index
            xs = clusters([e['x0'] for e in page.edges if e['orientation'] == 'v' and e['height'] > 5])
            # Each page has an outer decorative frame, followed by eight table edges.
            if len(xs) != 10:
                issues.append({'page': index, 'kind': 'unexpected_verticals', 'xs': xs})
                continue
            xs = xs[1:-1]
            rows = [e for e in page.edges if e['orientation'] == 'h' and e['width'] > 15 and visible_edge(e)]
            suco_lines = clusters([e['top'] for e in rows if e['x0'] < xs[1] + 3 and e['x1'] > xs[3] - 3], 2)
            aldeia_lines = clusters([e['top'] for e in rows if e['x0'] < xs[3] + 3 and e['x1'] > xs[5] - 3], 2)
            posto_lines = clusters([e['top'] for e in rows if abs(e['x0'] - xs[0]) < 3
                                    and e['x1'] > xs[1] - 3 and 49 < e['top'] < 792], 2)
            found_sucos = []
            for seq, y in numeric_cells(page, xs[1], xs[2]):
                top, bottom = interval(suco_lines, y)
                name = text_in(page, xs[2], xs[3], top, bottom)
                count = text_in(page, xs[5], xs[6], top, bottom)
                notes = text_in(page, xs[6], xs[7], top, bottom)
                rec = {'source_suco_no': seq, 'name_source': name, 'municipality': municipality,
                       'aldeia_count_declared': int(count) if count.isdigit() else None,
                       'source_page': index, 'source_notes': notes,
                       '_position': index * 1000 + y}
                sucos.append(rec)
                found_sucos.append(seq)
                if not name or not count.isdigit():
                    issues.append({'page': index, 'kind': 'suco_cell', 'record': rec})
            found_aldeias = []
            for seq, y in numeric_cells(page, xs[3], xs[4]):
                top, bottom = interval(aldeia_lines, y)
                name = text_in(page, xs[4], xs[5], top, bottom)
                aldeias.append({'source_aldeia_no': seq, 'name_source': name,
                                'municipality': municipality, 'source_page': index,
                                '_position': index * 1000 + y})
                found_aldeias.append(seq)
                if not name:
                    issues.append({'page': index, 'kind': 'empty_aldeia', 'seq': seq})
            # First-column merged cells may continue across page boundaries.
            # Store geographic segments for reconstruction and manual review.
            bounds = sorted(set([45, 795] + posto_lines))
            first_aldeia_y = min(y for _, y in numeric_cells(page, xs[3], xs[4]))
            for top, bottom in zip(bounds, bounds[1:]):
                if bottom - top < 5:
                    continue
                label = text_in(page, xs[0], xs[1], top, bottom)
                if label and bottom > first_aldeia_y and not any(x in label for x in ['POSTO', 'POETO', 'ADMINISTRATIVO', 'ANEXO']):
                    posto_regions.append({'municipality': municipality, 'label': label,
                                          'page': index, 'top': top, 'bottom': bottom,
                                          'position': index * 1000 + (top + bottom) / 2})
            pages.append({'page': index, 'municipality': municipality,
                          'suco_numbers': found_sucos, 'aldeia_numbers': found_aldeias,
                          'posto_lines': posto_lines})
    result = {'source_url': SOURCE_URL, 'sucos': sucos, 'aldeias': aldeias,
              'posto_segments': posto_regions, 'pages': pages, 'extraction_issues': issues}
    (BASE / 'extraction-raw.json').write_text(json.dumps(result, ensure_ascii=False, indent=2), encoding='utf-8')
    print(json.dumps({'sucos': len(sucos), 'aldeias': len(aldeias), 'issues': issues,
                      'posto_labels': [(x['municipality'], x['label'], x['page']) for x in posto_regions]}, ensure_ascii=False, indent=2))


if __name__ == '__main__':
    main()

"""Prepare reviewable geographic reference files, not database seeds."""
from pathlib import Path
from collections import Counter
import bisect
import csv
import hashlib
import json
import re

BASE = Path('data/regions')
SOURCE_URL = 'https://www.mj.gov.tl/jornal/public/docs/2026/serie_1/SERIE_I_NO_29_B.pdf'
SOURCE_VERSION = 'dm31-2026-republication-2026-07-24'


def write_csv(name, records):
    with (BASE / name).open('w', encoding='utf-8-sig', newline='') as stream:
        writer = csv.DictWriter(stream, fieldnames=list(records[0]))
        writer.writeheader()
        writer.writerows(records)


def main():
    raw = json.loads((BASE / 'extraction-raw.json').read_text(encoding='utf-8'))
    municipalities = list(dict.fromkeys(p['municipality'] for p in raw['pages']))
    all_sucos = sorted(raw['sucos'], key=lambda x: x['_position'])
    all_aldeias = sorted(raw['aldeias'], key=lambda x: x['source_aldeia_no'])
    assert len(all_sucos) == 472 and len(all_aldeias) == 2250
    assert [a['source_aldeia_no'] for a in all_aldeias] == list(range(1, 2251))
    groups = []
    for municipality in municipalities:
        aa = [a for a in all_aldeias if a['municipality'] == municipality]
        bounds = sorted({p['page'] * 1000 + y for p in raw['pages'] if p['municipality'] == municipality
                         for y in p['posto_lines'] if aa[0]['_position'] < p['page'] * 1000 + y < aa[-1]['_position']})
        buckets = {}
        for a in aa:
            bucket = bisect.bisect_right(bounds, a['_position'])
            buckets.setdefault(bucket, []).append(a)
        for bucket, records in buckets.items():
            lo = bounds[bucket - 1] if bucket else aa[0]['_position'] - 100
            hi = bounds[bucket] if bucket < len(bounds) else aa[-1]['_position'] + 100
            labels = [s for s in raw['posto_segments'] if s['municipality'] == municipality
                      and lo < s['position'] < hi]
            groups.append({'municipality': municipality, 'labels': [x['label'] for x in labels],
                           'label_pages': [x['page'] for x in labels],
                           'aldeia_first': records[0]['source_aldeia_no'],
                           'aldeia_last': records[-1]['source_aldeia_no']})
    (BASE / 'posto-groups-review.json').write_text(json.dumps(groups, ensure_ascii=False, indent=2), encoding='utf-8')
    # The first-column separator between Liquiçá and Maubara is absent in the PDF.
    # Reviewed visually: page 63 ends at 1661; page 64 labels its first block MAUBARA.
    resolved_groups = []
    for group in groups:
        if group['municipality'] == 'Liquiçá' and group['labels'] == ['LIQUICA', 'MAUBARA']:
            resolved_groups.extend([
                {**group, 'labels': ['LIQUICA'], 'label_pages': [63], 'aldeia_last': 1661,
                 'mapping_note': 'Reviewed page transition 63/64; first-column divider absent.'},
                {**group, 'labels': ['MAUBARA'], 'label_pages': [64], 'aldeia_first': 1662,
                 'mapping_note': 'Reviewed page transition 63/64; first-column divider absent.'}])
        else:
            resolved_groups.append(group)
    groups = resolved_groups
    municipality_rows = []
    for i, name in enumerate(municipalities, 1):
        municipality_rows.append({'candidate_id': f'M{i:02}', 'name': name,
                                  'kind_candidate': 'special_administrative_region' if name == 'Oe-Cusse Ambeno'
                                  else 'administrative_authority' if name == 'Ataúro' else 'municipality',
                                  'source_annex': i, 'source_url': SOURCE_URL,
                                  'review_status': 'candidate_pending_review'})
    mids = {m['name']: m['candidate_id'] for m in municipality_rows}
    postos = []
    for group in groups:
        assert len(group['labels']) <= 1, group
        group['posto_candidate_id'] = None
        if group['labels']:
            group['posto_candidate_id'] = f'P{len(postos)+1:03}'
            postos.append({'candidate_id': group['posto_candidate_id'],
                           'municipality_id': mids[group['municipality']],
                           'name_source': group['labels'][0],
                           'source_url': SOURCE_URL, 'source_page': group['label_pages'][0],
                           'review_status': 'candidate_pending_review'})
    # Cross-check the blank Lautém block against its official municipal portal.
    # Names remain exactly as printed in the 2026 source; portal spelling variants
    # are documented as a crosswalk, never silently substituted.
    lautem_post_id = f'P{len(postos)+1:03}'
    postos.append({'candidate_id': lautem_post_id, 'municipality_id': mids['Lautém'],
                   'name_source': 'Lautém',
                   'source_url': 'https://www.mj.gov.tl/jornal/public/docs/2023/serie_1/SERIE_I_NO_49_D.pdf',
                   'source_page': 38, 'review_status': 'supplementary_source_candidate'})
    lautem_url = 'https://lautem.gov.tl/municipality-post-administrative/lautem/'
    lautem_crosswalk = {'BADURO': 'Baduro', 'COM': 'Com', 'DAUDERE': 'Daudere',
                       'EUQUISI': 'Euquise', 'ILILAI': 'Ililai', 'MAINA 1': 'Maina I',
                       'MAINA 2': 'Maina II', 'PAIRARA': 'Pairara',
                       'PARLAMENTO': 'Parlemento', 'SERELAU': 'Serelau'}
    pids = {p['candidate_id']: p for p in postos}
    rows_s, rows_a, flat = [], [], []
    offset = 0
    for index, s in enumerate(all_sucos, 1):
        count = s['aldeia_count_declared']
        aa = all_aldeias[offset:offset+count]
        offset += count
        assert aa and all(a['municipality'] == s['municipality'] for a in aa), s
        matches = [g for g in groups if g['municipality'] == s['municipality']
                   and g['aldeia_first'] <= aa[0]['source_aldeia_no']
                   and aa[-1]['source_aldeia_no'] <= g['aldeia_last']]
        assert len(matches) == 1, (s, aa[0], aa[-1], matches)
        group = matches[0]
        pid = group['posto_candidate_id']
        relation = 'source_table_candidate' if pid else 'posto_blank_in_source'
        relation_source = SOURCE_URL
        if not pid and s['municipality'] == 'Lautém':
            assert s['name_source'] in lautem_crosswalk, s
            pid = lautem_post_id
            relation = 'official_municipal_portal_crosswalk_candidate'
            relation_source = lautem_url
        if group.get('mapping_note'):
            relation = 'page_transition_visually_reviewed_candidate'
        sid = f'S{index:04}'
        notes = s['source_notes']
        if s['municipality'] == 'Liquiçá' and s['source_suco_no'] == 354:
            notes = (notes + '; printed ordinal 354 duplicates Manatuto ILIHEU; expected sequence 344 not substituted').strip('; ')
        if s['name_source'] == 'VESSORU':
            notes = (notes + '; position is before first-column boundary on p84; confirm Posto assignment before production').strip('; ')
        rs = {'candidate_id': sid, 'municipality_id': mids[s['municipality']],
              'posto_id': pid, 'name_source': s['name_source'], 'source_suco_no': s['source_suco_no'],
              'aldeia_count': count, 'source_page': s['source_page'],
              'relation_status': relation, 'relation_source_url': relation_source, 'review_notes': notes,
              'source_url': SOURCE_URL, 'review_status': 'candidate_pending_review'}
        rows_s.append(rs)
        for a in aa:
            aid = f"A{a['source_aldeia_no']:05}"
            ra = {'candidate_id': aid, 'suco_id': sid, 'name_source': a['name_source'],
                  'source_aldeia_no': a['source_aldeia_no'], 'source_page': a['source_page'],
                  'source_url': SOURCE_URL, 'review_status': 'candidate_pending_review'}
            rows_a.append(ra)
            flat.append({'municipality_id': rs['municipality_id'], 'municipality': s['municipality'],
                         'posto_id': pid, 'posto': pids[pid]['name_source'] if pid else None,
                         'suco_id': sid, 'suco': rs['name_source'], 'aldeia_id': aid,
                         'aldeia': ra['name_source'], 'source_suco_no': rs['source_suco_no'],
                         'source_aldeia_no': ra['source_aldeia_no'], 'source_page': ra['source_page'],
                         'source_version': SOURCE_VERSION, 'relation_status': relation,
                         'relation_source_url': relation_source,
                         'review_status': 'candidate_pending_review'})
    assert offset == 2250
    summary = []
    for m in municipality_rows:
        ss = [s for s in rows_s if s['municipality_id'] == m['candidate_id']]
        summary.append({'municipality': m['name'],
                        'posto_names_found': sum(p['municipality_id'] == m['candidate_id'] for p in postos),
                        'sucos': len(ss), 'aldeias': sum(s['aldeia_count'] for s in ss),
                        'sucos_with_blank_posto': sum(s['posto_id'] is None for s in ss)})
    data = {'metadata': {'status': 'candidate_not_approved_for_production',
                         'retrieved_date': '2026-12-29', 'source_version': SOURCE_VERSION,
                         'source_url': SOURCE_URL,
                         'candidate_ids_are': 'Project research identifiers for this snapshot; NOT official geographic codes.',
                         'names': 'Preserved from source; no inferred spelling corrections.',
                         'counts': {'top_level_units': 14, 'named_postos': len(postos), 'sucos': len(rows_s), 'aldeias': len(rows_a)},
                         'blank_posto_policy': 'Atauro remains null. Lautem uses an explicitly attributed official municipal portal crosswalk.'},
            'municipalities': municipality_rows, 'postos': postos, 'sucos': rows_s, 'aldeias': rows_a}
    (BASE / 'regions-candidate.json').write_text(json.dumps(data, ensure_ascii=False, indent=2), encoding='utf-8')
    for name, records in [('municipalities.csv', municipality_rows), ('postos.csv', postos),
                          ('sucos.csv', rows_s), ('aldeias.csv', rows_a),
                          ('regions-flat.csv', flat), ('summary.csv', summary)]:
        write_csv(name, records)
    write_csv('lautem-crosswalk.csv', [
        {'suco_name_pdf': k, 'suco_name_portal': v, 'posto_candidate_id': lautem_post_id,
         'posto_name': 'Lautém', 'source_url': lautem_url, 'review_status': 'candidate_pending_review'}
        for k, v in lautem_crosswalk.items()])
    dup = Counter(s['source_suco_no'] for s in rows_s)
    validation = {'status': 'structural_checks_passed_with_review_items',
                  'counts': data['metadata']['counts'], 'declared_sucos': 472, 'declared_aldeias': 2250,
                  'extraction_issues': raw['extraction_issues'],
                  'aldeia_ordinals_exactly_1_to_2250': True,
                  'all_aldeias_have_one_suco': len({a['candidate_id'] for a in rows_a}) == 2250,
                  'all_sucos_declared_counts_match': all(sum(a['suco_id'] == s['candidate_id'] for a in rows_a) == s['aldeia_count'] for s in rows_s),
                  'duplicate_printed_suco_ordinals': [v for v, c in dup.items() if c > 1],
                  'missing_printed_suco_ordinals': sorted(set(range(1,473)) - set(dup)),
                  'sucos_with_blank_posto': sum(s['posto_id'] is None for s in rows_s),
                  'aldeias_with_blank_posto': sum(r['posto_id'] is None for r in flat),
                  'source_pdfs': [{'file': p.name, 'bytes': p.stat().st_size,
                                   'sha256': hashlib.sha256(p.read_bytes()).hexdigest()}
                                  for p in sorted((BASE / 'sources').glob('*.pdf'))],
                  'summary': summary, 'production_import_approved': False,
                  'geographic_names_only': True, 'application_or_database_changed': False}
    (BASE / 'validation.json').write_text(json.dumps(validation, ensure_ascii=False, indent=2), encoding='utf-8')
    print(json.dumps(validation, ensure_ascii=False, indent=2))


if __name__ == '__main__':
    main()

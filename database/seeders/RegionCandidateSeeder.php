<?php

namespace Database\Seeders;

use App\Modules\Regions\Models\Aldeia;
use App\Modules\Regions\Models\Municipality;
use App\Modules\Regions\Models\Posto;
use App\Modules\Regions\Models\RegionAlias;
use App\Modules\Regions\Models\RegionVersion;
use App\Modules\Regions\Models\Suco;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class RegionCandidateSeeder extends Seeder
{
    public function run(): void
    {
        $path = base_path('data/regions/regions-candidate.json');
        if (! file_exists($path)) {
            throw new RuntimeException("Region candidate JSON not found at: {$path}");
        }

        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data): void {
            $versionCode = $data['metadata']['source_version'] ?? 'dm31-2026-republication-2026-07-24';

            $version = RegionVersion::updateOrCreate(
                ['version_code' => $versionCode],
                [
                    'source_title' => 'Diploma Ministerial 31/2026 (Declaração de Retificação 3/2026, 24 Juli 2026) — Candidate Snapshot',
                    'source_url' => $data['metadata']['source_url'] ?? null,
                    'is_active' => true,
                    'published_at' => '2026-07-24 00:00:00',
                ]
            );

            // Idempotency guard: skip if this version already imported all 2,250 aldeias
            if (Municipality::where('region_version_id', $version->id)->count() === 14) {
                return;
            }

            $munMap = [];
            foreach ($data['municipalities'] as $m) {
                $mun = Municipality::create([
                    'region_version_id' => $version->id,
                    'code' => $m['candidate_id'],
                    'name_source' => $m['name'],
                    'kind' => $m['kind_candidate'] ?? 'municipality',
                    'source_annex' => $m['source_annex'] ?? null,
                    'is_active' => true,
                ]);
                $munMap[$m['candidate_id']] = $mun->id;
            }

            $postoMap = [];
            foreach ($data['postos'] as $p) {
                $posto = Posto::create([
                    'municipality_id' => $munMap[$p['municipality_id']],
                    'code' => $p['candidate_id'],
                    'name_source' => $p['name_source'],
                    'source_page' => $p['source_page'] ?? null,
                    'review_status' => $p['review_status'] ?? 'candidate_pending_review',
                    'is_active' => true,
                ]);
                $postoMap[$p['candidate_id']] = $posto->id;

                if (strtoupper($p['name_source']) === 'REMIXIO') {
                    RegionAlias::create([
                        'entity_type' => 'posto',
                        'entity_id' => $posto->id,
                        'alias_name' => 'Remexio',
                        'alias_normalized' => 'remexio',
                        'source_note' => 'Common spelling variant of source REMIXIO',
                    ]);
                } elseif (strtoupper($p['name_source']) === 'LIQUIDOE') {
                    RegionAlias::create([
                        'entity_type' => 'posto',
                        'entity_id' => $posto->id,
                        'alias_name' => 'Lequidoe',
                        'alias_normalized' => 'lequidoe',
                        'source_note' => 'Common spelling variant of source LIQUIDOE',
                    ]);
                }
            }

            $sucoMap = [];
            foreach ($data['sucos'] as $s) {
                $suco = Suco::create([
                    'municipality_id' => $munMap[$s['municipality_id']],
                    'posto_id' => $s['posto_id'] ? $postoMap[$s['posto_id']] : null,
                    'code' => $s['candidate_id'],
                    'name_source' => $s['name_source'],
                    'printed_ordinal' => $s['source_suco_no'] ?? null,
                    'declared_aldeia_count' => $s['aldeia_count'] ?? null,
                    'source_page' => $s['source_page'] ?? null,
                    'relation_source_type' => $s['relation_status'] ?? null,
                    'relation_source_url' => $s['relation_source_url'] ?? null,
                    'review_note' => ($s['review_notes'] ?? '') !== '' ? $s['review_notes'] : null,
                    'review_status' => $s['review_status'] ?? 'candidate_pending_review',
                    'is_active' => true,
                ]);
                $sucoMap[$s['candidate_id']] = $suco->id;
            }

            $now = now();
            $aldeiaBatch = [];
            foreach ($data['aldeias'] as $a) {
                $aldeiaBatch[] = [
                    'suco_id' => $sucoMap[$a['suco_id']],
                    'code' => $a['candidate_id'],
                    'name_source' => $a['name_source'],
                    'printed_ordinal' => $a['source_aldeia_no'] ?? null,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($aldeiaBatch) >= 500) {
                    Aldeia::insert($aldeiaBatch);
                    $aldeiaBatch = [];
                }
            }
            if ($aldeiaBatch !== []) {
                Aldeia::insert($aldeiaBatch);
            }
        });
    }
}

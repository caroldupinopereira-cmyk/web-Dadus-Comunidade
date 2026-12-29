<?php

namespace App\Modules\Regions\Services;

use App\Modules\Regions\Models\Aldeia;
use App\Modules\Regions\Models\Municipality;
use App\Modules\Regions\Models\Posto;
use App\Modules\Regions\Models\RegionAlias;
use App\Modules\Regions\Models\RegionVersion;
use App\Modules\Regions\Models\Suco;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class RegionHierarchyService
{
    public function activeVersion(): ?RegionVersion
    {
        return RegionVersion::where('is_active', true)->latest('id')->first();
    }

    /**
     * ALG-01: Validate Municipality -> Posto (nullable for Ataúro) -> Suco -> Aldeia chain.
     *
     * @return array{valid: bool, error: string|null}
     */
    public function validateChain(int $municipalityId, ?int $postoId, int $sucoId, int $aldeiaId): array
    {
        $municipality = Municipality::where('id', $municipalityId)->where('is_active', true)->first();
        if (! $municipality) {
            return ['valid' => false, 'error' => 'INVALID_MUNICIPALITY'];
        }

        $hasActivePostos = Posto::where('municipality_id', $municipality->id)->where('is_active', true)->exists();

        if (! $hasActivePostos) {
            if ($postoId !== null) {
                return ['valid' => false, 'error' => 'POSTO_MUST_BE_NULL_FOR_THIS_UNIT'];
            }

            $suco = Suco::where('id', $sucoId)
                ->where('municipality_id', $municipality->id)
                ->whereNull('posto_id')
                ->where('is_active', true)
                ->first();

            if (! $suco) {
                return ['valid' => false, 'error' => 'INVALID_SUCO_PARENT'];
            }
        } else {
            if ($postoId === null) {
                return ['valid' => false, 'error' => 'POSTO_REQUIRED'];
            }

            $posto = Posto::where('id', $postoId)
                ->where('municipality_id', $municipality->id)
                ->where('is_active', true)
                ->first();

            if (! $posto) {
                return ['valid' => false, 'error' => 'INVALID_POSTO_PARENT'];
            }

            $suco = Suco::where('id', $sucoId)
                ->where('municipality_id', $municipality->id)
                ->where('posto_id', $posto->id)
                ->where('is_active', true)
                ->first();

            if (! $suco) {
                return ['valid' => false, 'error' => 'INVALID_SUCO_PARENT'];
            }
        }

        $aldeia = Aldeia::where('id', $aldeiaId)
            ->where('suco_id', $suco->id)
            ->where('is_active', true)
            ->first();

        if (! $aldeia) {
            return ['valid' => false, 'error' => 'INVALID_ALDEIA_PARENT'];
        }

        return ['valid' => true, 'error' => null];
    }

    /**
     * ALG-02: Accent-folded search across canonical names and documented aliases.
     */
    public function searchSucos(string $query, ?int $municipalityId = null): Collection
    {
        $normalized = $this->normalize($query);
        if ($normalized === '') {
            return collect();
        }

        $aliasSucoIds = RegionAlias::where('entity_type', 'suco')
            ->where('alias_normalized', 'like', '%'.$normalized.'%')
            ->pluck('entity_id');

        $aliasPostoIds = RegionAlias::where('entity_type', 'posto')
            ->where('alias_normalized', 'like', '%'.$normalized.'%')
            ->pluck('entity_id');

        return Suco::with(['municipality', 'posto'])
            ->where('is_active', true)
            ->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))
            ->where(function ($q) use ($normalized, $aliasSucoIds, $aliasPostoIds) {
                $q->whereRaw('LOWER(name_source) LIKE ?', ['%'.$normalized.'%'])
                    ->orWhereIn('id', $aliasSucoIds)
                    ->orWhereIn('posto_id', $aliasPostoIds);
            })
            ->orderBy('name_source')
            ->limit(50)
            ->get();
    }

    public function normalize(string $value): string
    {
        return Str::lower(Str::ascii(trim($value)));
    }
}

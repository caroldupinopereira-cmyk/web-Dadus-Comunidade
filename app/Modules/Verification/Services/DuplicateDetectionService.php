<?php

namespace App\Modules\Verification\Services;

use App\Modules\Citizens\Models\Citizen;
use App\Modules\Verification\Models\DuplicateCandidate;
use Illuminate\Support\Collection;

class DuplicateDetectionService
{
    /**
     * ALG-03: Detect potential duplicates without auto-merging.
     *
     * @return Collection<int, DuplicateCandidate>
     */
    public function detectForCitizen(Citizen $citizen): Collection
    {
        $created = collect();

        // 1. Exact BI HMAC match
        if ($citizen->bi_hmac) {
            $biMatches = Citizen::where('id', '!=', $citizen->id)
                ->where('lifecycle_status', 'active')
                ->where('bi_hmac', $citizen->bi_hmac)
                ->get();

            foreach ($biMatches as $other) {
                $candidate = $this->recordCandidate($citizen, $other, 100, ['bi_exact_hmac' => true]);
                if ($candidate) {
                    $created->push($candidate);
                }
            }
        }

        // 2. Blocking candidates in same municipality
        $candidates = Citizen::where('id', '!=', $citizen->id)
            ->where('lifecycle_status', 'active')
            ->where('municipality_id', $citizen->municipality_id)
            ->limit(200)
            ->get();

        foreach ($candidates as $other) {
            $score = 0;
            $signals = [];

            similar_text($citizen->legal_name_normalized, $other->legal_name_normalized, $namePct);
            if ($namePct >= 70) {
                $namePoints = (int) round(($namePct / 100) * 50);
                $score += $namePoints;
                $signals['name_similarity'] = round($namePct, 1);
            }

            if ($citizen->dob && $other->dob) {
                if ($citizen->dob->isSameDay($other->dob)) {
                    $score += 30;
                    $signals['dob_exact'] = true;
                } elseif ($citizen->dob->year === $other->dob->year) {
                    $score += 15;
                    $signals['birth_year_match'] = true;
                }
            }

            if ($citizen->suco_id === $other->suco_id) {
                $score += 20;
                $signals['same_suco'] = true;
            } elseif ($citizen->municipality_id === $other->municipality_id) {
                $score += 10;
                $signals['same_municipality'] = true;
            }

            if ($score >= 75) {
                $candidate = $this->recordCandidate($citizen, $other, min(100, $score), $signals);
                if ($candidate) {
                    $created->push($candidate);
                }
            }
        }

        if ($created->isNotEmpty() && $citizen->duplicate_flag === 'none') {
            $citizen->forceFill(['duplicate_flag' => 'suspected'])->save();
        }

        return $created;
    }

    /**
     * @param  array<string, mixed>  $signals
     */
    private function recordCandidate(Citizen $a, Citizen $b, int $score, array $signals): ?DuplicateCandidate
    {
        $minId = min($a->id, $b->id);
        $maxId = max($a->id, $b->id);

        $existing = DuplicateCandidate::where('citizen_a_id', $minId)
            ->where('citizen_b_id', $maxId)
            ->first();

        if ($existing) {
            if ($existing->status === 'resolved_distinct') {
                return null;
            }
            if ($score > $existing->similarity_score) {
                $existing->update(['similarity_score' => $score, 'match_signals' => $signals]);
            }

            return $existing;
        }

        return DuplicateCandidate::create([
            'citizen_a_id' => $minId,
            'citizen_b_id' => $maxId,
            'similarity_score' => $score,
            'match_signals' => $signals,
            'status' => 'suspected',
        ]);
    }
}

<?php

namespace App\Modules\Reports\Services;

use App\Models\User;
use App\Modules\Audit\Services\AuditService;
use App\Modules\Auth\Services\ScopeQueryService;
use App\Modules\Citizens\Models\Citizen;
use App\Modules\Households\Models\Household;
use App\Modules\Reports\Models\ExportJob;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReportService
{
    public function __construct(
        private readonly ScopeQueryService $scopeQuery,
        private readonly AuditService $audit,
    ) {
    }

    /**
     * ALG-05: Scoped dashboard & aggregate KPIs at consistent snapshot_at.
     *
     * @return array<string, mixed>
     */
    public function dashboardSummary(User $user, ?Carbon $snapshotAt = null): array
    {
        $snapshot = $snapshotAt ?? now();

        $baseCitizens = Citizen::where('lifecycle_status', 'active')
            ->where('created_at', '<=', $snapshot);
        $this->scopeQuery->applyRegionScope($baseCitizens, $user);

        $totalActive = (clone $baseCitizens)->count();
        $verifiedActive = (clone $baseCitizens)->where('review_status', 'verified')->count();
        $pendingReview = (clone $baseCitizens)->whereIn('review_status', ['submitted', 'pending_review'])->count();
        $needsCorrection = (clone $baseCitizens)->where('review_status', 'needs_correction')->count();
        $dobUnknown = (clone $baseCitizens)->where('dob_unknown', true)->count();

        $householdsQuery = Household::where('status', 'active')->where('created_at', '<=', $snapshot);
        $this->scopeQuery->applyRegionScope($householdsQuery, $user);
        $totalHouseholds = $householdsQuery->count();

        return [
            'snapshot_at' => $snapshot->toIso8601String(),
            'total_active' => $totalActive,
            'verified_active' => $verifiedActive,
            'verified_pct' => $totalActive > 0 ? round(($verifiedActive / $totalActive) * 100, 1) : null,
            'pending_review' => $pendingReview,
            'needs_correction' => $needsCorrection,
            'dob_unknown' => $dobUnknown,
            'total_households' => $totalHouseholds,
        ];
    }

    /**
     * ALG-05: Apply <5 small-cell suppression (with complementary suppression when single cell <5).
     *
     * @param  array<string, int>  $counts
     * @return array<string, int|string>
     */
    public function suppressSmallCells(array $counts): array
    {
        $smallKeys = [];
        $nonZeroOthers = [];

        foreach ($counts as $key => $val) {
            if ($val > 0 && $val < 5) {
                $smallKeys[] = $key;
            } elseif ($val >= 5) {
                $nonZeroOthers[$key] = $val;
            }
        }

        $result = $counts;
        foreach ($smallKeys as $k) {
            $result[$k] = '<5';
        }

        // Complementary suppression: if exactly 1 cell was suppressed and >=1 other non-zero cell exists
        if (count($smallKeys) === 1 && count($nonZeroOthers) >= 1) {
            asort($nonZeroOthers);
            $secondSmallestKey = array_key_first($nonZeroOthers);
            if ($secondSmallestKey !== null) {
                $result[$secondSmallestKey] = '<5 (suppressed)';
            }
        }

        return $result;
    }

    /**
     * BP-07: Generate scoped aggregate export file (CSV/XLSX-TSV/PDF-HTML) with 24h expiry.
     *
     * @param  array<string, mixed>  $filters
     */
    public function createAggregateExport(User $user, string $format, array $filters = []): ExportJob
    {
        $snapshot = now();
        $job = ExportJob::create([
            'requester_id' => $user->id,
            'report_type' => 'aggregate_summary',
            'format' => $format,
            'filters' => $filters,
            'whitelisted_columns' => ['municipality', 'total_active', 'verified_active', 'pending_review'],
            'snapshot_at' => $snapshot,
            'status' => 'processing',
        ]);

        $query = Citizen::with('municipality')
            ->where('lifecycle_status', 'active')
            ->where('created_at', '<=', $snapshot);
        $this->scopeQuery->applyRegionScope($query, $user);

        $rows = $query->get()
            ->groupBy(fn (Citizen $c) => $c->municipality?->name_source ?? 'Unknown')
            ->map(function ($group, $munName) {
                $total = $group->count();
                $verified = $group->where('review_status', 'verified')->count();
                $pending = $group->whereIn('review_status', ['submitted', 'pending_review'])->count();
                $suppressed = $this->suppressSmallCells([
                    'total' => $total,
                    'verified' => $verified,
                    'pending' => $pending,
                ]);

                return [
                    'municipality' => $munName,
                    'total_active' => $suppressed['total'],
                    'verified_active' => $suppressed['verified'],
                    'pending_review' => $suppressed['pending'],
                ];
            })->values();

        $filename = 'exports/aggregate-'.Str::uuid().'.'.($format === 'pdf' ? 'html' : $format);
        $content = $this->renderExportContent($format, $rows->all(), $snapshot);

        Storage::disk('local')->put($filename, $content);
        $size = Storage::disk('local')->size($filename);

        $job->update([
            'status' => 'ready',
            'storage_path' => $filename,
            'file_size' => $size,
            'expires_at' => now()->addHours(24),
        ]);

        $this->audit->log('export.generated', $user, 'success', 'export_job', $job->id, null, [
            'format' => $format,
            'snapshot_at' => $snapshot->toIso8601String(),
        ]);

        return $job->fresh();
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function renderExportContent(string $format, array $rows, Carbon $snapshot): string
    {
        $lines = ["municipality,total_active,verified_active,pending_review"];
        foreach ($rows as $r) {
            $lines[] = implode(',', [
                '"'.str_replace('"', '""', (string) $r['municipality']).'"',
                $r['total_active'],
                $r['verified_active'],
                $r['pending_review'],
            ]);
        }

        if ($format === 'csv' || $format === 'xlsx') {
            return "\xEF\xBB\xBF".implode("\r\n", $lines)."\r\n";
        }

        // Printable A4 HTML report for PDF print/download
        $htmlRows = '';
        foreach ($rows as $r) {
            $mun = e((string) $r['municipality']);
            $tot = e((string) $r['total_active']);
            $ver = e((string) $r['verified_active']);
            $pen = e((string) $r['pending_review']);
            $htmlRows .= "<tr><td>{$mun}</td><td>{$tot}</td><td>{$ver}</td><td>{$pen}</td></tr>";
        }

        return "<!DOCTYPE html><html><head><meta charset=\"utf-8\"><title>DadosComunidade Report</title></head><body><h1>DadosComunidade Aggregate Report</h1><p>Snapshot: ".e($snapshot->toIso8601String())."</p><table border=\"1\" cellpadding=\"6\"><thead><tr><th>Municipality</th><th>Total Active</th><th>Verified</th><th>Pending</th></tr></thead><tbody>{$htmlRows}</tbody></table></body></html>";
    }
}

<?php

namespace App\Modules\Reports\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Services\AuditService;
use App\Modules\Reports\Models\ExportJob;
use App\Modules\Reports\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly AuditService $audit,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->hasPermission('view_dashboard_reports'), 403);

        return view('reports.index', [
            'summary' => $this->reports->dashboardSummary($user),
            'canExport' => $user->hasPermission('export_aggregate'),
            'exports' => ExportJob::where('requester_id', $user->id)->latest('id')->limit(15)->get(),
        ]);
    }

    public function export(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasPermission('export_aggregate'), 403);

        $format = (string) $request->validate([
            'format' => ['required', 'string', 'in:csv,xlsx,pdf'],
        ])['format'];

        $this->reports->createAggregateExport($user, $format);

        return back()->with('status', 'Export job ready for download.');
    }

    public function download(Request $request, ExportJob $exportJob): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasPermission('export_aggregate'), 403);
        abort_unless($exportJob->requester_id === $user->id, 403);

        if ($exportJob->status !== 'ready' || $exportJob->isExpired()) {
            $exportJob->update(['status' => 'expired']);
            abort(410, 'Export file has expired.');
        }

        abort_unless($exportJob->storage_path && Storage::disk('local')->exists($exportJob->storage_path), 404);

        $this->audit->log('export.downloaded', $user, 'success', 'export_job', $exportJob->id);

        return Storage::disk('local')->download($exportJob->storage_path);
    }
}

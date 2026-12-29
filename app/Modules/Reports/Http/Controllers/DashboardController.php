<?php

namespace App\Modules\Reports\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reports\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly ReportService $reports)
    {
    }

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $summary = $user->hasPermission('view_dashboard_reports')
            ? $this->reports->dashboardSummary($user)
            : null;

        return view('dashboard', [
            'summary' => $summary,
        ]);
    }
}

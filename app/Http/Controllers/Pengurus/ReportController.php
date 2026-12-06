<?php

namespace App\Http\Controllers\Pengurus;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Period;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService) {}

    public function index(Request $request): View
    {
        $reportType = $request->input('report_type', 'attendances');
        $filters = $request->only(['start_date', 'end_date', 'organization', 'activity_id', 'period_id']);

        $dataset = $this->reportService->generateDataset($reportType, $filters);
        $periods = Period::orderByDesc('is_active')->orderByDesc('start_date')->get();
        $activities = Activity::notArchived()->orderByDesc('activity_date')->limit(100)->get();
        $routePrefix = 'pengurus';
        $canExport = false;

        return view('reports.index', compact('reportType', 'filters', 'dataset', 'periods', 'activities', 'routePrefix', 'canExport'));
    }
}

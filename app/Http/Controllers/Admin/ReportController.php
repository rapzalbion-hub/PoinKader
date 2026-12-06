<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Period;
use App\Services\AuditLogService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly AuditLogService $auditLog
    ) {}

    public function index(Request $request): View
    {
        $reportType = $request->input('report_type', 'members');
        $filters = $request->only(['start_date', 'end_date', 'organization', 'activity_id', 'period_id']);

        $dataset = $this->reportService->generateDataset($reportType, $filters);
        $periods = Period::orderByDesc('is_active')->orderByDesc('start_date')->get();
        $activities = Activity::notArchived()->orderByDesc('activity_date')->limit(100)->get();
        $routePrefix = 'admin';
        $canExport = true;

        return view('reports.index', compact('reportType', 'filters', 'dataset', 'periods', 'activities', 'routePrefix', 'canExport'));
    }

    public function exportPdf(Request $request): Response
    {
        $reportType = $request->input('report_type', 'members');
        $filters = $request->only(['start_date', 'end_date', 'organization', 'activity_id', 'period_id']);

        $pdfBinary = $this->reportService->renderPdfBinary($reportType, $filters);
        $filename = 'poin-kader-laporan-'.$reportType.'-'.now()->format('Ymd-His').'.pdf';

        $this->auditLog->log(
            action: 'report.exported_pdf',
            description: "Admin Utama mengekspor laporan '{$reportType}' dalam format PDF.",
            newValues: $filters,
            actor: $request->user()
        );

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $reportType = $request->input('report_type', 'members');
        $filters = $request->only(['start_date', 'end_date', 'organization', 'activity_id', 'period_id']);

        $filePath = $this->reportService->generateExcelTempFile($reportType, $filters);
        $filename = 'poin-kader-laporan-'.$reportType.'-'.now()->format('Ymd-His').'.xlsx';

        $this->auditLog->log(
            action: 'report.exported_excel',
            description: "Admin Utama mengekspor laporan '{$reportType}' dalam format Excel (.xlsx).",
            newValues: $filters,
            actor: $request->user()
        );

        return response()->download($filePath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}

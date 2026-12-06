<?php

namespace App\Http\Controllers\Pengurus;

use App\Enums\AttendanceStatus;
use App\Enums\Organization;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendanceService) {}

    public function index(Request $request): View
    {
        $statusFilter = $request->input('status', AttendanceStatus::Pending->value);

        $counts = [
            'all' => Attendance::count(),
            'pending' => Attendance::where('status', AttendanceStatus::Pending->value)->count(),
            'approved' => Attendance::where('status', AttendanceStatus::Approved->value)->count(),
            'rejected' => Attendance::where('status', AttendanceStatus::Rejected->value)->count(),
        ];

        $query = Attendance::with(['member', 'activity', 'qrSession', 'verifier']);

        if (in_array($statusFilter, AttendanceStatus::values(), true)) {
            $query->where('status', $statusFilter);
        }

        if ($activityId = $request->input('activity_id')) {
            $query->where('activity_id', $activityId);
        }

        if ($org = $request->input('organization')) {
            if (in_array($org, Organization::values(), true)) {
                $query->whereHas('member', fn ($m) => $m->where('organization', $org));
            }
        }

        $attendances = $query->latest('checked_in_at')->paginate(20)->withQueryString();
        $activities = Activity::notArchived()->orderByDesc('activity_date')->limit(50)->get();
        $routePrefix = 'pengurus';

        return view('attendances.index', compact('attendances', 'counts', 'statusFilter', 'activities', 'routePrefix'));
    }

    public function approve(Request $request, Attendance $attendance): RedirectResponse
    {
        $validated = $request->validate([
            'participation_role' => ['nullable', 'in:peserta,panitia,pemateri'],
        ]);

        $this->attendanceService->approve(
            $attendance,
            $request->user(),
            $validated['participation_role'] ?? null
        );

        return back()->with('success', "Presensi {$attendance->member->full_name} disetujui dan poin telah dicatat ke ledger.");
    }

    public function reject(Request $request, Attendance $attendance): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan presensi wajib diisi.',
            'rejection_reason.min' => 'Alasan penolakan minimal 3 karakter.',
        ]);

        $this->attendanceService->reject($attendance, $request->user(), $validated['rejection_reason']);

        return back()->with('success', "Presensi {$attendance->member->full_name} telah ditolak.");
    }
}

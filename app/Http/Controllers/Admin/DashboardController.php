<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Enums\Organization;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\Period;
use App\Models\PointTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $activePeriod = Period::current();

        $stats = [
            'total_members' => Member::count(),
            'active_members' => Member::where('status', 'active')->count(),
            'ipnu_members' => Member::where('organization', Organization::IPNU->value)->count(),
            'ippnu_members' => Member::where('organization', Organization::IPPNU->value)->count(),
            'total_pengurus' => User::where('role', UserRole::Pengurus->value)->count(),
            'total_activities' => Activity::notArchived()->count(),
            'total_attendances' => Attendance::where('status', AttendanceStatus::Approved->value)->count(),
            'total_points' => (int) PointTransaction::sum('points'),
        ];

        $attendanceStats = [
            'pending' => Attendance::where('status', AttendanceStatus::Pending->value)->count(),
            'approved' => Attendance::where('status', AttendanceStatus::Approved->value)->count(),
            'rejected' => Attendance::where('status', AttendanceStatus::Rejected->value)->count(),
        ];

        // Grafik 6 bulan terakhir: kegiatan & presensi disetujui
        $months = collect(range(5, 0))->map(fn (int $i) => Carbon::now()->startOfMonth()->subMonths($i));
        $chartLabels = $months->map(fn (Carbon $m) => $m->translatedFormat('M Y'))->values();
        $activityTrend = $months->map(fn (Carbon $m) => Activity::notArchived()
            ->whereBetween('activity_date', [$m->copy()->startOfMonth()->toDateString(), $m->copy()->endOfMonth()->toDateString()])
            ->count()
        )->values();
        $attendanceTrend = $months->map(fn (Carbon $m) => Attendance::where('status', AttendanceStatus::Approved->value)
            ->whereBetween('checked_in_at', [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()])
            ->count()
        )->values();

        // Anggota paling aktif (top 5 berdasarkan total poin ledger)
        $topMembers = Member::query()
            ->select('members.*', DB::raw('COALESCE(SUM(point_transactions.points), 0) as total_points'))
            ->leftJoin('point_transactions', 'members.id', '=', 'point_transactions.member_id')
            ->where('members.status', 'active')
            ->groupBy('members.id')
            ->orderByDesc('total_points')
            ->orderBy('members.full_name')
            ->limit(5)
            ->get();

        $recentActivities = Activity::with('category')
            ->notArchived()
            ->latest('activity_date')
            ->limit(5)
            ->get();

        $recentLogs = AuditLog::with('actor')
            ->latest('created_at')
            ->limit(6)
            ->get();

        return view('admin.dashboard', compact(
            'activePeriod',
            'stats',
            'attendanceStats',
            'chartLabels',
            'activityTrend',
            'attendanceTrend',
            'topMembers',
            'recentActivities',
            'recentLogs'
        ));
    }
}

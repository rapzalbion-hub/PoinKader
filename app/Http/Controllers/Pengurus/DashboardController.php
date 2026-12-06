<?php

namespace App\Http\Controllers\Pengurus;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
use App\Enums\Organization;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Member;
use App\Models\Period;
use App\Models\PointTransaction;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $activePeriod = Period::current();

        $stats = [
            'total_members' => Member::where('status', 'active')->count(),
            'ipnu_members' => Member::where('status', 'active')->where('organization', Organization::IPNU->value)->count(),
            'ippnu_members' => Member::where('status', 'active')->where('organization', Organization::IPPNU->value)->count(),
            'upcoming_activities' => Activity::notArchived()
                ->where('status', ActivityStatus::Published->value)
                ->whereDate('activity_date', '>=', now()->toDateString())
                ->count(),
            'ongoing_activities' => Activity::notArchived()
                ->where('status', ActivityStatus::Ongoing->value)
                ->count(),
            'pending_attendances' => Attendance::where('status', AttendanceStatus::Pending->value)->count(),
            'period_points' => $activePeriod
                ? (int) PointTransaction::where('period_id', $activePeriod->id)->sum('points')
                : 0,
        ];

        $recentActivities = Activity::with('category')
            ->notArchived()
            ->latest('activity_date')
            ->limit(6)
            ->get();

        $pendingList = Attendance::with(['member', 'activity'])
            ->where('status', AttendanceStatus::Pending->value)
            ->latest('checked_in_at')
            ->limit(6)
            ->get();

        return view('pengurus.dashboard', compact(
            'activePeriod',
            'stats',
            'recentActivities',
            'pendingList'
        ));
    }
}

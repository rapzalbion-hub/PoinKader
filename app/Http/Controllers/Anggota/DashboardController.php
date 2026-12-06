<?php

namespace App\Http\Controllers\Anggota;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Member;
use App\Models\Period;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $member = $user->member;
        $activePeriod = Period::current();

        $totalPoints = 0;
        $periodPoints = 0;
        $leaderboardRank = null;
        $activitiesJoined = 0;
        $approvedAttendances = 0;
        $badges = collect();
        $upcomingActivities = collect();
        $recentAttendances = collect();

        if ($member) {
            $totalPoints = $member->totalPoints();
            $periodPoints = $activePeriod ? $member->totalPoints($activePeriod->id) : $totalPoints;

            $approvedAttendances = Attendance::where('member_id', $member->id)
                ->where('status', AttendanceStatus::Approved->value)
                ->count();

            $activitiesJoined = Attendance::where('member_id', $member->id)
                ->where('status', AttendanceStatus::Approved->value)
                ->distinct('activity_id')
                ->count('activity_id');

            // Hitung peringkat di periode aktif
            if ($activePeriod) {
                $ranked = Member::query()
                    ->select('members.id', DB::raw('COALESCE(SUM(pt.points), 0) as total_points'))
                    ->leftJoin('point_transactions as pt', function ($join) use ($activePeriod) {
                        $join->on('members.id', '=', 'pt.member_id')
                            ->where('pt.period_id', '=', $activePeriod->id);
                    })
                    ->where('members.status', 'active')
                    ->groupBy('members.id', 'members.full_name')
                    ->orderByDesc('total_points')
                    ->orderBy('members.full_name')
                    ->pluck('id');

                $position = $ranked->search($member->id);
                $leaderboardRank = $position !== false ? $position + 1 : null;
            }

            $badges = $member->badges()->latest('member_badges.awarded_at')->get();

            $upcomingActivities = Activity::with('category')
                ->visibleToMember($member)
                ->whereIn('status', [ActivityStatus::Published->value, ActivityStatus::Ongoing->value])
                ->whereDate('activity_date', '>=', now()->toDateString())
                ->orderBy('activity_date')
                ->limit(5)
                ->get();

            $recentAttendances = Attendance::with('activity')
                ->where('member_id', $member->id)
                ->latest('checked_in_at')
                ->limit(6)
                ->get();
        }

        $recentNotifications = $user->appNotifications()->latest()->limit(5)->get();

        return view('anggota.dashboard', compact(
            'user',
            'member',
            'activePeriod',
            'totalPoints',
            'periodPoints',
            'leaderboardRank',
            'activitiesJoined',
            'approvedAttendances',
            'badges',
            'upcomingActivities',
            'recentAttendances',
            'recentNotifications'
        ));
    }
}

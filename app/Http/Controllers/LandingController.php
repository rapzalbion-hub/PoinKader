<?php

namespace App\Http\Controllers;

use App\Enums\ActivityStatus;
use App\Enums\Organization;
use App\Models\Activity;
use App\Models\Member;
use App\Models\PointRule;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_members' => Member::where('status', 'active')->count(),
            'ipnu_members' => Member::where('status', 'active')->where('organization', Organization::IPNU->value)->count(),
            'ippnu_members' => Member::where('status', 'active')->where('organization', Organization::IPPNU->value)->count(),
            'total_activities' => Activity::notArchived()
                ->whereIn('status', [ActivityStatus::Published->value, ActivityStatus::Ongoing->value, ActivityStatus::Completed->value])
                ->count(),
        ];

        $pointRules = PointRule::where('is_active', true)->orderBy('points')->take(6)->get();

        return view('landing', compact('stats', 'pointRules'));
    }
}

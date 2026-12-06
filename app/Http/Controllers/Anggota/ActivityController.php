<?php

namespace App\Http\Controllers\Anggota;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $member = $request->user()->member;
        abort_unless($member !== null, 403, 'Profil anggota tidak ditemukan.');

        $query = Activity::with(['category', 'pointRule'])
            ->visibleToMember($member);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'ILIKE', "%{$search}%")
                    ->orWhere('location', 'ILIKE', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        $activities = $query->orderByDesc('activity_date')->paginate(12)->withQueryString();
        $categories = ActivityCategory::where('is_active', true)->orderBy('name')->get();

        return view('anggota.activities.index', compact('activities', 'categories', 'member'));
    }

    public function show(Request $request, Activity $activity): View
    {
        Gate::authorize('view', $activity);

        $member = $request->user()->member;
        $activity->load(['category', 'pointRule', 'period']);
        $myAttendance = $member
            ? $activity->attendances()->where('member_id', $member->id)->latest('checked_in_at')->first()
            : null;
        $hasOpenQrSession = $activity->qrSessions()
            ->where('status', 'open')
            ->whereNull('closed_at')
            ->where('expires_at', '>', now())
            ->exists();

        return view('anggota.activities.show', compact('activity', 'myAttendance', 'hasOpenQrSession'));
    }
}

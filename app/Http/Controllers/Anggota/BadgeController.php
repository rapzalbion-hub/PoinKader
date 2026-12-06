<?php

namespace App\Http\Controllers\Anggota;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BadgeController extends Controller
{
    public function index(Request $request): View
    {
        $member = $request->user()->member;
        abort_unless($member !== null, 403, 'Profil anggota tidak ditemukan.');

        $earnedBadges = $member->badges()->latest('member_badges.awarded_at')->get();
        $earnedIds = $earnedBadges->pluck('id')->all();
        $availableBadges = Badge::where('is_active', true)
            ->whereNotIn('id', $earnedIds)
            ->orderBy('name')
            ->get();

        return view('anggota.badges.index', compact('member', 'earnedBadges', 'availableBadges'));
    }
}

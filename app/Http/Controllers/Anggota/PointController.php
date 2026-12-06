<?php

namespace App\Http\Controllers\Anggota;

use App\Http\Controllers\Controller;
use App\Models\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PointController extends Controller
{
    public function index(Request $request): View
    {
        $member = $request->user()->member;
        abort_unless($member !== null, 403, 'Profil anggota tidak ditemukan.');

        $activePeriod = Period::current();
        $totalPoints = $member->totalPoints();
        $periodPoints = $activePeriod ? $member->totalPoints($activePeriod->id) : $totalPoints;

        $transactions = $member->pointTransactions()
            ->with(['activity', 'period', 'creator'])
            ->latest('transacted_at')
            ->paginate(15);

        return view('anggota.points.index', compact('member', 'activePeriod', 'totalPoints', 'periodPoints', 'transactions'));
    }
}

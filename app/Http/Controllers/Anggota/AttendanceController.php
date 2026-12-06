<?php

namespace App\Http\Controllers\Anggota;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $member = $request->user()->member;
        abort_unless($member !== null, 403, 'Profil anggota tidak ditemukan.');

        $attendances = $member->attendances()
            ->with(['activity.category', 'verifier'])
            ->latest('checked_in_at')
            ->paginate(15);

        return view('anggota.attendances.index', compact('attendances', 'member'));
    }
}

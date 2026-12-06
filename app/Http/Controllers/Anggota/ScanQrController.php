<?php

namespace App\Http\Controllers\Anggota;

use App\Http\Controllers\Controller;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScanQrController extends Controller
{
    public function __construct(private readonly AttendanceService $attendanceService) {}

    public function index(Request $request): View
    {
        $member = $request->user()->member;
        abort_unless($member !== null, 403, 'Profil anggota tidak ditemukan.');

        return view('anggota.scan.index', compact('member'));
    }

    public function submitQr(Request $request): RedirectResponse
    {
        $member = $request->user()->member;
        abort_unless($member !== null, 403, 'Profil anggota tidak ditemukan.');

        $validated = $request->validate([
            'qr_token' => ['required', 'string', 'max:500'],
        ], [
            'qr_token.required' => 'Token QR Code wajib diisi atau dipindai.',
        ]);

        $attendance = $this->attendanceService->checkInWithQrToken($member, $validated['qr_token']);

        return redirect()
            ->route('anggota.attendances.index')
            ->with('success', "Presensi untuk '{$attendance->activity->title}' berhasil dikirim! Status: Menunggu Verifikasi Pengurus.");
    }

    public function submitManual(Request $request): RedirectResponse
    {
        $member = $request->user()->member;
        abort_unless($member !== null, 403, 'Profil anggota tidak ditemukan.');

        $validated = $request->validate([
            'manual_code' => ['required', 'string', 'max:30'],
        ], [
            'manual_code.required' => 'Kode presensi manual wajib diisi.',
        ]);

        $attendance = $this->attendanceService->checkInWithManualCode($member, $validated['manual_code']);

        return redirect()
            ->route('anggota.attendances.index')
            ->with('success', "Presensi manual untuk '{$attendance->activity->title}' berhasil dikirim! Status: Menunggu Verifikasi Pengurus.");
    }
}

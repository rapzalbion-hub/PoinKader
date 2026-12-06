<?php

namespace App\Http\Controllers\Pengurus;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\QrAttendanceSession;
use App\Services\QRCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QrSessionController extends Controller
{
    public function __construct(private readonly QRCodeService $qrCodeService) {}

    public function store(Request $request, Activity $activity): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
        ]);

        $session = $this->qrCodeService->openSession(
            $activity,
            $validated['title'],
            (int) $validated['duration_minutes'],
            $request->user()
        );

        return redirect()
            ->route('pengurus.qr-sessions.show', $session)
            ->with('success', 'Sesi presensi QR Code berhasil dibuka.');
    }

    public function show(QrAttendanceSession $qrSession): View
    {
        $qrSession->load(['activity.category', 'opener', 'attendances.member']);
        $qrSvg = $this->qrCodeService->renderSvg($qrSession, 280);
        $manualCode = $qrSession->getPlainManualCode();
        $routePrefix = 'pengurus';

        return view('qr-sessions.show', compact('qrSession', 'qrSvg', 'manualCode', 'routePrefix'));
    }

    public function close(Request $request, QrAttendanceSession $qrSession): RedirectResponse
    {
        $this->qrCodeService->closeSession($qrSession, $request->user());

        return back()->with('success', 'Sesi presensi QR Code telah ditutup.');
    }
}

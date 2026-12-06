<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PointTransactionType;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Period;
use App\Models\PointTransaction;
use App\Services\PointService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PointTransactionController extends Controller
{
    public function __construct(private readonly PointService $pointService) {}

    public function index(Request $request): View
    {
        $query = PointTransaction::with(['member', 'period', 'activity', 'creator']);

        if ($memberId = $request->input('member_id')) {
            $query->where('member_id', $memberId);
        }

        if ($periodId = $request->input('period_id')) {
            $query->where('period_id', $periodId);
        }

        if ($type = $request->input('transaction_type')) {
            if (in_array($type, PointTransactionType::values(), true)) {
                $query->where('transaction_type', $type);
            }
        }

        $transactions = $query->latest('transacted_at')->paginate(20)->withQueryString();
        $members = Member::where('status', 'active')->orderBy('full_name')->get();
        $periods = Period::orderByDesc('start_date')->get();
        $activePeriod = Period::current();
        $reversedIds = PointTransaction::whereNotNull('reversed_transaction_id')->pluck('reversed_transaction_id')->all();

        return view('admin.points.index', compact('transactions', 'members', 'periods', 'activePeriod', 'reversedIds'));
    }

    public function adjust(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'period_id' => ['required', 'exists:periods,id'],
            'points' => ['required', 'integer', 'between:-500,500', 'not_in:0'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Alasan perubahan poin manual wajib diisi.',
            'points.not_in' => 'Nilai poin tidak boleh 0.',
        ]);

        $member = Member::findOrFail($validated['member_id']);
        $period = Period::findOrFail($validated['period_id']);

        $this->pointService->adjustPoints(
            $member,
            $period,
            (int) $validated['points'],
            $validated['reason'],
            $request->user()
        );

        return back()->with('success', "Penyesuaian poin untuk {$member->full_name} berhasil dicatat ke ledger.");
    }

    public function reverse(Request $request, PointTransaction $pointTransaction): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Alasan koreksi/pembalikan transaksi wajib diisi.',
        ]);

        $this->pointService->reverseTransaction($pointTransaction, $validated['reason'], $request->user());

        return back()->with('success', "Transaksi koreksi (REVERSAL) untuk transaksi #{$pointTransaction->id} berhasil dibuat.");
    }
}

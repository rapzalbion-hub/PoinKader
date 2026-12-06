<?php

namespace App\Http\Controllers\Pengurus;

use App\Enums\PointTransactionType;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Period;
use App\Models\PointTransaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PointTransactionController extends Controller
{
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

        return view('pengurus.points.index', compact('transactions', 'members', 'periods'));
    }
}

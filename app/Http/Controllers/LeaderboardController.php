<?php

namespace App\Http\Controllers;

use App\Models\Period;
use App\Services\LeaderboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function __construct(private readonly LeaderboardService $leaderboardService) {}

    public function index(Request $request): View
    {
        $type = $request->input('type', 'monthly');
        if (! in_array($type, ['monthly', 'period'], true)) {
            $type = 'monthly';
        }

        $organization = $request->input('organization');
        $monthParam = $request->input('month', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', (string) $monthParam)) {
            $monthParam = now()->format('Y-m');
        }
        [$year, $month] = array_map('intval', explode('-', $monthParam));

        $periods = Period::orderByDesc('is_active')->orderByDesc('start_date')->get();
        $selectedPeriod = $request->filled('period_id')
            ? $periods->firstWhere('id', (int) $request->input('period_id'))
            : ($periods->firstWhere('is_active', true) ?? $periods->first());

        $rankings = collect();
        if ($type === 'monthly') {
            $rankings = $this->leaderboardService->getMonthlyLeaderboard($year, $month, $organization);
        } elseif ($selectedPeriod) {
            $rankings = $this->leaderboardService->getPeriodLeaderboard($selectedPeriod, $organization);
        }

        $routePrefix = match ($request->user()->role->value) {
            'admin_utama' => 'admin',
            'pengurus' => 'pengurus',
            default => 'anggota',
        };

        return view('leaderboard.index', compact(
            'type',
            'organization',
            'monthParam',
            'periods',
            'selectedPeriod',
            'rankings',
            'routePrefix'
        ));
    }
}

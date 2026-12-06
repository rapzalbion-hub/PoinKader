<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Period;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PeriodController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(): View
    {
        $periods = Period::withCount(['activities', 'pointTransactions'])
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->get();

        return view('admin.periods.index', compact('periods'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:periods,name'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'status' => ['required', Rule::in(['upcoming', 'active', 'archived'])],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $activate = $validated['status'] === 'active';
            if ($activate) {
                Period::where('is_active', true)->update([
                    'is_active' => false,
                    'status' => 'archived',
                ]);
            }

            $period = Period::create([
                'name' => $validated['name'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'status' => $validated['status'],
                'is_active' => $activate,
                'description' => $validated['description'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $this->auditLog->log(
                action: 'period.created',
                description: "Periode kepengurusan '{$period->name}' dibuat ({$period->start_date->toDateString()} s.d. {$period->end_date->toDateString()}).",
                auditable: $period,
                actor: $request->user()
            );
        });

        return back()->with('success', 'Periode kepengurusan baru berhasil ditambahkan.');
    }

    public function activate(Request $request, Period $period): RedirectResponse
    {
        DB::transaction(function () use ($period, $request) {
            Period::where('is_active', true)
                ->where('id', '!=', $period->id)
                ->update([
                    'is_active' => false,
                    'status' => 'archived',
                ]);

            $period->update([
                'is_active' => true,
                'status' => 'active',
            ]);

            $this->auditLog->log(
                action: 'period.activated',
                description: "Periode kepengurusan '{$period->name}' ditetapkan sebagai periode aktif.",
                auditable: $period,
                actor: $request->user()
            );
        });

        return back()->with('success', "Periode '{$period->name}' kini aktif.");
    }
}

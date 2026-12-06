<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityCategory;
use App\Models\PointRule;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PointRuleController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(): View
    {
        $rules = PointRule::with(['category', 'updater'])->orderBy('role_type')->orderBy('points')->get();
        $categories = ActivityCategory::orderBy('name')->get();

        return view('admin.point-rules.index', compact('rules', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category_id' => ['nullable', 'exists:activity_categories,id'],
            'role_type' => ['required', Rule::in(['peserta', 'panitia', 'pemateri'])],
            'points' => ['required', 'integer', 'min:1', 'max:1000'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $baseCode = Str::slug($validated['name'], '_');
        $code = $baseCode;
        $i = 1;
        while (PointRule::where('code', $code)->exists()) {
            $code = $baseCode.'_'.$i++;
        }

        $rule = PointRule::create([
            'code' => $code,
            'name' => $validated['name'],
            'category_id' => $validated['category_id'] ?? null,
            'role_type' => $validated['role_type'],
            'points' => (int) $validated['points'],
            'description' => $validated['description'] ?? null,
            'is_active' => true,
            'updated_by' => $request->user()->id,
        ]);

        $this->auditLog->log(
            action: 'point_rule.created',
            description: "Aturan poin '{$rule->name}' ({$rule->points} poin) ditambahkan oleh Admin Utama.",
            auditable: $rule,
            newValues: ['name' => $rule->name, 'points' => $rule->points, 'role_type' => $rule->role_type],
            actor: $request->user()
        );

        return back()->with('success', "Aturan poin '{$rule->name}' berhasil ditambahkan.");
    }

    public function update(Request $request, PointRule $pointRule): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'points' => ['required', 'integer', 'min:1', 'max:1000'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $oldValues = ['name' => $pointRule->name, 'points' => $pointRule->points, 'is_active' => $pointRule->is_active];

        $pointRule->update([
            'name' => $validated['name'],
            'points' => (int) $validated['points'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'updated_by' => $request->user()->id,
        ]);

        $this->auditLog->log(
            action: 'point_rule.updated',
            description: "Aturan poin '{$pointRule->name}' diperbarui dari {$oldValues['points']} menjadi {$pointRule->points} poin.",
            auditable: $pointRule,
            oldValues: $oldValues,
            newValues: ['name' => $pointRule->name, 'points' => $pointRule->points, 'is_active' => $pointRule->is_active],
            actor: $request->user()
        );

        return back()->with('success', "Aturan poin '{$pointRule->name}' berhasil diperbarui.");
    }
}

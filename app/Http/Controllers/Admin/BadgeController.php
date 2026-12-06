<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityCategory;
use App\Models\Badge;
use App\Models\Member;
use App\Services\AuditLogService;
use App\Services\BadgeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BadgeController extends Controller
{
    public function __construct(
        private readonly BadgeService $badgeService,
        private readonly AuditLogService $auditLog
    ) {}

    public function index(): View
    {
        $badges = Badge::with('ruleCategory')->withCount('memberBadges')->orderBy('name')->get();
        $categories = ActivityCategory::where('is_active', true)->orderBy('name')->get();
        $members = Member::where('status', 'active')->orderBy('full_name')->get();

        return view('admin.badges.index', compact('badges', 'categories', 'members'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'icon' => ['required', 'string', 'max:80'],
            'color' => ['required', Rule::in(['emerald', 'success', 'warning', 'info', 'danger'])],
            'rule_type' => ['required', Rule::in(['manual', 'min_points', 'min_attendances', 'category_attendances'])],
            'rule_threshold' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'rule_category_id' => ['nullable', 'exists:activity_categories,id'],
        ]);

        $baseCode = Str::slug($validated['name']);
        $code = $baseCode;
        $i = 1;
        while (Badge::where('code', $code)->exists()) {
            $code = $baseCode.'-'.$i++;
        }

        $badge = Badge::create([
            'code' => $code,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'icon' => $validated['icon'],
            'color' => $validated['color'],
            'rule_type' => $validated['rule_type'],
            'rule_threshold' => $validated['rule_type'] === 'manual' ? null : ($validated['rule_threshold'] ?? 1),
            'rule_category_id' => $validated['rule_type'] === 'category_attendances' ? ($validated['rule_category_id'] ?? null) : null,
            'is_active' => true,
        ]);

        $this->auditLog->log(
            action: 'badge.created',
            description: "Badge '{$badge->name}' dibuat oleh Admin Utama.",
            auditable: $badge,
            actor: $request->user()
        );

        return back()->with('success', "Badge '{$badge->name}' berhasil ditambahkan.");
    }

    public function update(Request $request, Badge $badge): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'rule_threshold' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $badge->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'rule_threshold' => $badge->rule_type === 'manual' ? null : ($validated['rule_threshold'] ?? $badge->rule_threshold),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLog->log(
            action: 'badge.updated',
            description: "Badge '{$badge->name}' diperbarui oleh Admin Utama.",
            auditable: $badge,
            actor: $request->user()
        );

        return back()->with('success', "Badge '{$badge->name}' berhasil diperbarui.");
    }

    public function award(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'badge_id' => ['required', 'exists:badges,id'],
            'award_reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'award_reason.required' => 'Alasan pemberian badge wajib diisi.',
        ]);

        $member = Member::findOrFail($validated['member_id']);
        $badge = Badge::findOrFail($validated['badge_id']);

        $this->badgeService->awardManualBadge($member, $badge, $validated['award_reason'], $request->user());

        return back()->with('success', "Badge '{$badge->name}' berhasil diberikan kepada {$member->full_name}.");
    }

    public function evaluateAll(): RedirectResponse
    {
        $totalAwarded = 0;
        Member::where('status', 'active')->chunk(50, function ($members) use (&$totalAwarded) {
            foreach ($members as $member) {
                $totalAwarded += count($this->badgeService->evaluateAndAwardAutomaticBadges($member));
            }
        });

        return back()->with('success', "Evaluasi badge selesai. {$totalAwarded} badge baru dianugerahkan.");
    }
}

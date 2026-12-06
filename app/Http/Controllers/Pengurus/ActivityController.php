<?php

namespace App\Http\Controllers\Pengurus;

use App\Enums\ActivityStatus;
use App\Enums\TargetOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\Activities\StoreActivityRequest;
use App\Http\Requests\Activities\UpdateActivityRequest;
use App\Models\Activity;
use App\Models\ActivityCategory;
use App\Models\Period;
use App\Models\PointRule;
use App\Services\ActivityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function __construct(private readonly ActivityService $activityService) {}

    public function index(Request $request): View
    {
        $query = Activity::with(['category', 'period'])
            ->withCount('attendances')
            ->notArchived();

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'ILIKE', "%{$search}%")
                    ->orWhere('location', 'ILIKE', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($target = $request->input('target_organization')) {
            if (in_array($target, TargetOrganization::values(), true)) {
                $query->where('target_organization', $target);
            }
        }

        if ($status = $request->input('status')) {
            if (in_array($status, ActivityStatus::values(), true)) {
                $query->where('status', $status);
            }
        }

        $activities = $query->orderByDesc('activity_date')->paginate(12)->withQueryString();
        $categories = ActivityCategory::where('is_active', true)->orderBy('name')->get();
        $routePrefix = 'pengurus';

        return view('activities.index', compact('activities', 'categories', 'routePrefix'));
    }

    public function create(): View
    {
        $categories = ActivityCategory::where('is_active', true)->orderBy('name')->get();
        $pointRules = PointRule::where('is_active', true)->where('role_type', 'peserta')->orderBy('name')->get();
        $periods = Period::where('is_active', true)->get();
        $routePrefix = 'pengurus';

        return view('activities.create', compact('categories', 'pointRules', 'periods', 'routePrefix'));
    }

    public function store(StoreActivityRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['period_id'] = Period::current()?->id;

        $activity = $this->activityService->create(
            $data,
            $request->file('poster'),
            $request->user()
        );

        return redirect()
            ->route('pengurus.activities.show', $activity)
            ->with('success', "Kegiatan '{$activity->title}' berhasil dibuat.");
    }

    public function show(Activity $activity): View
    {
        $activity->load([
            'category',
            'period',
            'pointRule',
            'creator',
            'qrSessions' => fn ($q) => $q->latest('opened_at'),
        ]);
        $attendances = $activity->attendances()
            ->with(['member', 'verifier'])
            ->latest('checked_in_at')
            ->paginate(15);
        $routePrefix = 'pengurus';

        return view('activities.show', compact('activity', 'attendances', 'routePrefix'));
    }

    public function edit(Activity $activity): View
    {
        $categories = ActivityCategory::where('is_active', true)->orderBy('name')->get();
        $pointRules = PointRule::where('is_active', true)->where('role_type', 'peserta')->orderBy('name')->get();
        $periods = Period::where('id', $activity->period_id)->get();
        $routePrefix = 'pengurus';

        return view('activities.edit', compact('activity', 'categories', 'pointRules', 'periods', 'routePrefix'));
    }

    public function update(UpdateActivityRequest $request, Activity $activity): RedirectResponse
    {
        $data = $request->validated();
        $data['period_id'] = $activity->period_id;

        $this->activityService->update(
            $activity,
            $data,
            $request->file('poster'),
            $request->user()
        );

        return redirect()
            ->route('pengurus.activities.show', $activity)
            ->with('success', "Kegiatan '{$activity->title}' berhasil diperbarui.");
    }

    public function destroy(Request $request, Activity $activity): RedirectResponse
    {
        $result = $this->activityService->archiveOrDelete($activity, $request->user());
        $message = $result === 'archived'
            ? 'Kegiatan memiliki riwayat presensi/poin sehingga diarsipkan secara aman.'
            : 'Kegiatan berhasil dihapus.';

        return redirect()->route('pengurus.activities.index')->with('success', $message);
    }
}

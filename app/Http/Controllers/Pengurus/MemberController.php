<?php

namespace App\Http\Controllers\Pengurus;

use App\Enums\Organization;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\StoreMemberRequest;
use App\Http\Requests\Users\UpdateMemberRequest;
use App\Models\Member;
use App\Services\MemberManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function __construct(private readonly MemberManagementService $memberService) {}

    public function index(Request $request): View
    {
        $query = Member::with('user')
            ->withSum('pointTransactions as total_points', 'points');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'ILIKE', "%{$search}%")
                    ->orWhere('member_code', 'ILIKE', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u
                        ->where('username', 'ILIKE', "%{$search}%")
                        ->orWhere('email', 'ILIKE', "%{$search}%"));
            });
        }

        if ($org = $request->input('organization')) {
            if (in_array($org, Organization::values(), true)) {
                $query->where('organization', $org);
            }
        }

        if ($status = $request->input('status')) {
            if (in_array($status, ['active', 'inactive'], true)) {
                $query->where('status', $status);
            }
        }

        $members = $query->orderBy('full_name')->paginate(15)->withQueryString();
        $routePrefix = 'pengurus';

        return view('members.index', compact('members', 'routePrefix'));
    }

    public function create(): View
    {
        $routePrefix = 'pengurus';

        return view('members.create', compact('routePrefix'));
    }

    public function store(StoreMemberRequest $request): RedirectResponse
    {
        $member = $this->memberService->createMember(
            $request->validated(),
            $request->file('photo'),
            $request->user()
        );

        return redirect()
            ->route('pengurus.members.show', $member)
            ->with('success', "Akun anggota {$member->full_name} berhasil dibuat.")
            ->with('generated_credentials', [
                'member_code' => $member->member_code,
                'username' => $member->user->username,
                'password' => $this->memberService->generateInitialPassword($member->full_name, (string) $member->phone),
            ]);
    }

    public function show(Member $member): View
    {
        $member->load(['user', 'badges']);
        $totalPoints = $member->totalPoints();
        $attendances = $member->attendances()->with('activity')->latest('checked_in_at')->paginate(10, ['*'], 'presensi_page');
        $pointTransactions = $member->pointTransactions()->with(['activity', 'creator'])->latest('transacted_at')->paginate(10, ['*'], 'poin_page');
        $routePrefix = 'pengurus';

        return view('members.show', compact('member', 'totalPoints', 'attendances', 'pointTransactions', 'routePrefix'));
    }

    public function edit(Member $member): View
    {
        $member->load('user');
        $routePrefix = 'pengurus';

        return view('members.edit', compact('member', 'routePrefix'));
    }

    public function update(UpdateMemberRequest $request, Member $member): RedirectResponse
    {
        $this->memberService->updateMember(
            $member,
            $request->validated(),
            $request->file('photo'),
            $request->user()
        );

        return redirect()
            ->route('pengurus.members.show', $member)
            ->with('success', "Data anggota {$member->full_name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, Member $member): RedirectResponse
    {
        $updated = $this->memberService->toggleMemberStatus($member, $request->user());
        $label = $updated->status === 'active' ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('success', "Akun anggota {$updated->full_name} berhasil {$label}.");
    }
}

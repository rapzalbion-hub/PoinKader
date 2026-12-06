<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\StorePengurusRequest;
use App\Http\Requests\Users\UpdatePengurusRequest;
use App\Models\Member;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PengurusController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly NotificationService $notificationService
    ) {}

    public function index(Request $request): View
    {
        $query = User::with('member')->where('role', UserRole::Pengurus->value);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%")
                    ->orWhere('username', 'ILIKE', "%{$search}%")
                    ->orWhere('email', 'ILIKE', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $pengurusList = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.pengurus.index', compact('pengurusList'));
    }

    public function create(): View
    {
        $eligibleMembers = Member::with('user')
            ->where('status', 'active')
            ->whereHas('user', fn ($q) => $q
                ->where('role', UserRole::Anggota->value)
                ->where('is_active', true))
            ->orderBy('full_name')
            ->get();

        return view('admin.pengurus.create', compact('eligibleMembers'));
    }

    public function store(StorePengurusRequest $request): RedirectResponse
    {
        $memberId = $request->integer('member_id');

        $pengurus = DB::transaction(function () use ($memberId, $request) {
            $member = Member::with('user')->lockForUpdate()->findOrFail($memberId);
            $user = $member->user;

            $oldRole = $user->role->value;
            $user->update([
                'name' => $member->full_name,
                'role' => UserRole::Pengurus,
            ]);

            $this->auditLog->log(
                action: 'pengurus.promoted_from_member',
                description: "Anggota {$member->full_name} ({$user->username}) diangkat menjadi Pengurus oleh Admin Utama.",
                auditable: $user,
                oldValues: ['role' => $oldRole],
                newValues: ['role' => UserRole::Pengurus->value, 'member_id' => $member->id],
                actor: $request->user()
            );

            $this->notificationService->sendToUser(
                user: $user,
                type: 'role_promoted',
                title: 'Pengangkatan Sebagai Pengurus',
                message: 'Akun Anda telah diangkat menjadi Pengurus POIN KADER oleh Admin Utama. Silakan login kembali untuk mengakses dashboard Pengurus.',
                actionUrl: route('pengurus.dashboard', [], false),
                data: ['new_role' => UserRole::Pengurus->value]
            );

            return $user;
        });

        return redirect()
            ->route('admin.pengurus.index')
            ->with('success', "Anggota {$pengurus->name} berhasil dijadikan Pengurus.");
    }

    public function edit(User $pengurus): View
    {
        abort_unless($pengurus->isPengurus(), 404);

        return view('admin.pengurus.edit', compact('pengurus'));
    }

    public function update(UpdatePengurusRequest $request, User $pengurus): RedirectResponse
    {
        abort_unless($pengurus->isPengurus(), 404);

        $data = $request->validated();
        $oldValues = [
            'name' => $pengurus->name,
            'username' => $pengurus->username,
            'email' => $pengurus->email,
        ];

        $updateData = [
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
        ];

        if (! empty($data['password'])) {
            $updateData['password'] = Hash::make($data['password']);
        }

        $pengurus->update($updateData);

        $this->auditLog->log(
            action: 'pengurus.updated',
            description: "Akun Pengurus {$pengurus->name} diperbarui oleh Admin Utama.",
            auditable: $pengurus,
            oldValues: $oldValues,
            newValues: ['name' => $pengurus->name, 'username' => $pengurus->username, 'email' => $pengurus->email],
            actor: $request->user()
        );

        return redirect()
            ->route('admin.pengurus.index')
            ->with('success', "Akun Pengurus {$pengurus->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, User $pengurus): RedirectResponse
    {
        abort_unless($pengurus->isPengurus(), 404);

        $newState = ! $pengurus->is_active;
        $pengurus->update(['is_active' => $newState]);

        $this->auditLog->log(
            action: $newState ? 'pengurus.activated' : 'pengurus.deactivated',
            description: "Status akun Pengurus {$pengurus->name} diubah menjadi ".($newState ? 'aktif' : 'nonaktif').'.',
            auditable: $pengurus,
            oldValues: ['is_active' => ! $newState],
            newValues: ['is_active' => $newState],
            actor: $request->user()
        );

        $label = $newState ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('success', "Akun Pengurus {$pengurus->name} berhasil {$label}.");
    }
}

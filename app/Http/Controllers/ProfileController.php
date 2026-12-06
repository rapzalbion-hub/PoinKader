<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\UpdateProfileRequest;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function edit(): View
    {
        $user = auth()->user()->load(['member.badges']);
        $member = $user->member;

        return view('profile.edit', compact('user', 'member'));
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
        ]);

        if ($user->member) {
            $photoPath = $user->member->photo_path;
            if ($request->hasFile('photo')) {
                if ($photoPath && Storage::disk('public')->exists($photoPath)) {
                    Storage::disk('public')->delete($photoPath);
                }
                $photoPath = $request->file('photo')->store('members/photos', 'public');
            }

            $user->member->update([
                'full_name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'photo_path' => $photoPath,
            ]);
        }

        $this->auditLog->log(
            action: 'profile.updated',
            description: "Pengguna {$user->username} memperbarui profil pribadinya.",
            auditable: $user,
            actor: $user
        );

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}

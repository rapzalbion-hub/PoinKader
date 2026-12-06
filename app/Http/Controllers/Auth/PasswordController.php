<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;

class PasswordController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->update([
            'password' => Hash::make($request->string('password')->toString()),
        ]);

        $this->auditLog->log(
            action: 'auth.password_changed',
            description: "Pengguna {$user->username} memperbarui password akunnya.",
            auditable: $user,
            actor: $user
        );

        return back()->with('success', 'Password berhasil diperbarui.');
    }
}

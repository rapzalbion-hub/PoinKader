<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(): View
    {
        $settings = AppSetting::orderBy('group')->orderBy('key')->get();

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($validated['settings'] as $key => $value) {
            if (AppSetting::where('key', $key)->exists()) {
                AppSetting::setValue($key, $value, $request->user()->id);
            }
        }

        $this->auditLog->log(
            action: 'settings.updated',
            description: 'Admin Utama memperbarui pengaturan aplikasi POIN KADER.',
            newValues: $validated['settings'],
            actor: $request->user()
        );

        return back()->with('success', 'Pengaturan aplikasi berhasil disimpan.');
    }
}

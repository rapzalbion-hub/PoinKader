<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Activities\StoreCategoryRequest;
use App\Models\ActivityCategory;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ActivityCategoryController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(): View
    {
        $categories = ActivityCategory::withCount('activities')->orderBy('name')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $category = ActivityCategory::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'description' => $data['description'] ?? null,
            'is_active' => true,
        ]);

        $this->auditLog->log(
            action: 'category.created',
            description: "Kategori kegiatan '{$category->name}' dibuat.",
            auditable: $category,
            actor: $request->user()
        );

        return back()->with('success', "Kategori '{$category->name}' berhasil ditambahkan.");
    }

    public function update(StoreCategoryRequest $request, ActivityCategory $category): RedirectResponse
    {
        $data = $request->validated();
        $oldName = $category->name;

        $category->update([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLog->log(
            action: 'category.updated',
            description: "Kategori kegiatan '{$oldName}' diperbarui menjadi '{$category->name}'.",
            auditable: $category,
            actor: $request->user()
        );

        return back()->with('success', "Kategori '{$category->name}' berhasil diperbarui.");
    }
}

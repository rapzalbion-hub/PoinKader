<?php

namespace App\Http\Requests\Activities;

use App\Enums\ActivityStatus;
use App\Enums\TargetOrganization;
use App\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Activity::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'period_id' => ['nullable', 'exists:periods,id'],
            'category_id' => ['required', 'exists:activity_categories,id'],
            'point_rule_id' => ['nullable', 'exists:point_rules,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'activity_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'location' => ['required', 'string', 'max:255'],
            'organizer' => ['required', 'string', 'max:150'],
            'target_organization' => ['required', Rule::in(TargetOrganization::values())],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'status' => ['required', Rule::in(ActivityStatus::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Nama kegiatan wajib diisi.',
            'category_id.required' => 'Kategori kegiatan wajib dipilih.',
            'activity_date.required' => 'Tanggal kegiatan wajib diisi.',
            'start_time.required' => 'Waktu mulai wajib diisi.',
            'end_time.after' => 'Waktu selesai harus lebih akhir dari waktu mulai.',
            'location.required' => 'Lokasi kegiatan wajib diisi.',
            'organizer.required' => 'Penyelenggara wajib diisi.',
            'poster.image' => 'Poster harus berupa file gambar.',
            'poster.max' => 'Ukuran poster maksimal 2 MB.',
        ];
    }
}

<?php

namespace App\Http\Requests\Activities;

use App\Enums\ActivityStatus;
use App\Enums\TargetOrganization;
use App\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Activity|null $activity */
        $activity = $this->route('activity');

        return $activity !== null && ($this->user()?->can('update', $activity) ?? false);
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
}

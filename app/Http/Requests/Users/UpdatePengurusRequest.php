<?php

namespace App\Http\Requests\Users;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdatePengurusRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $pengurus */
        $pengurus = $this->route('pengurus');

        return $pengurus !== null && ($this->user()?->can('updatePengurus', $pengurus) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $pengurus */
        $pengurus = $this->route('pengurus');

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:100', 'alpha_dash', Rule::unique('users', 'username')->ignore($pengurus->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($pengurus->id)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ];
    }
}

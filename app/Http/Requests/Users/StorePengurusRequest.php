<?php

namespace App\Http\Requests\Users;

use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePengurusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('createPengurus', User::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', 'exists:members,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'member_id.required' => 'Silakan pilih anggota yang akan dijadikan Pengurus.',
            'member_id.exists' => 'Data anggota tidak ditemukan.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $member = Member::with('user')->find($this->integer('member_id'));
                if (! $member || ! $member->user) {
                    $validator->errors()->add('member_id', 'Akun pengguna anggota tidak ditemukan.');

                    return;
                }

                if ($member->user->role !== UserRole::Anggota) {
                    $validator->errors()->add('member_id', 'Pengguna ini sudah berstatus Pengurus atau Admin Utama.');

                    return;
                }

                if ($member->status !== 'active' || ! $member->user->is_active) {
                    $validator->errors()->add('member_id', 'Hanya anggota berstatus aktif yang dapat dijadikan Pengurus.');
                }
            },
        ];
    }
}

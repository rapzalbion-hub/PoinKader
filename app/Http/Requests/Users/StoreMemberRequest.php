<?php

namespace App\Http\Requests\Users;

use App\Enums\Organization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', \App\Models\Member::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'organization' => ['required', Rule::in(Organization::values())],
            'phone' => ['required', 'string', 'max:30', 'regex:/(?:\D*\d){4}/'],
            'address' => ['nullable', 'string', 'max:1000'],
            'joined_at' => ['required', 'date'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'organization.required' => 'Organisasi (IPNU atau IPPNU) wajib dipilih.',
            'phone.required' => 'Nomor HP / WhatsApp wajib diisi untuk pembuatan password otomatis.',
            'phone.regex' => 'Nomor HP / WhatsApp minimal harus memiliki 4 digit angka.',
            'joined_at.required' => 'Tanggal bergabung wajib diisi.',
            'photo.image' => 'File foto profil harus berupa gambar.',
            'photo.max' => 'Ukuran foto profil maksimal 2 MB.',
        ];
    }
}

<?php

namespace App\Services;

use App\Enums\Organization;
use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MemberManagementService
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createMember(array $data, ?UploadedFile $photo, User $actor): Member
    {
        return DB::transaction(function () use ($data, $photo, $actor) {
            $organization = Organization::from($data['organization']);
            $username = $this->generateUsername((string) $data['full_name']);
            $plainPassword = $this->generateInitialPassword((string) $data['full_name'], (string) $data['phone']);

            $user = User::create([
                'name' => $data['full_name'],
                'username' => $username,
                'email' => $data['email'],
                'password' => Hash::make($plainPassword),
                'role' => UserRole::Anggota,
                'is_active' => true,
            ]);

            $photoPath = $photo ? $photo->store('members/photos', 'public') : null;
            $memberCode = $this->generateMemberCode($organization, (string) $data['joined_at']);

            $member = Member::create([
                'user_id' => $user->id,
                'member_code' => $memberCode,
                'full_name' => $data['full_name'],
                'organization' => $organization,
                'gender' => $organization->defaultGender(),
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'photo_path' => $photoPath,
                'joined_at' => $data['joined_at'],
                'status' => 'active',
            ]);

            $this->auditLog->log(
                action: 'member.created',
                description: "Akun anggota {$member->full_name} ({$member->organization->value}) dibuat oleh {$actor->username}.",
                auditable: $member,
                newValues: [
                    'username' => $user->username,
                    'email' => $user->email,
                    'organization' => $member->organization->value,
                    'member_code' => $member->member_code,
                ],
                actor: $actor
            );

            return $member;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateMember(Member $member, array $data, ?UploadedFile $photo, User $actor): Member
    {
        return DB::transaction(function () use ($member, $data, $photo, $actor) {
            $organization = Organization::from($data['organization']);
            $oldValues = [
                'full_name' => $member->full_name,
                'organization' => $member->organization->value,
                'username' => $member->user->username,
                'email' => $member->user->email,
            ];

            $userUpdate = [
                'name' => $data['full_name'],
                'username' => $data['username'],
                'email' => $data['email'],
            ];

            if (! empty($data['password'])) {
                $userUpdate['password'] = Hash::make($data['password']);
            }

            $member->user->update($userUpdate);

            $photoPath = $member->photo_path;
            if ($photo) {
                if ($photoPath && Storage::disk('public')->exists($photoPath)) {
                    Storage::disk('public')->delete($photoPath);
                }
                $photoPath = $photo->store('members/photos', 'public');
            }

            $memberCode = $member->member_code ?: $this->generateMemberCode($organization, (string) $data['joined_at']);

            $member->update([
                'member_code' => $memberCode,
                'full_name' => $data['full_name'],
                'organization' => $organization,
                'gender' => $organization->defaultGender(),
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'photo_path' => $photoPath,
                'joined_at' => $data['joined_at'],
            ]);

            $this->auditLog->log(
                action: 'member.updated',
                description: "Data anggota {$member->full_name} diperbarui oleh {$actor->username}.",
                auditable: $member,
                oldValues: $oldValues,
                newValues: [
                    'full_name' => $member->full_name,
                    'organization' => $member->organization->value,
                    'username' => $member->user->username,
                    'email' => $member->user->email,
                ],
                actor: $actor
            );

            return $member->fresh(['user']);
        });
    }

    public function toggleMemberStatus(Member $member, User $actor): Member
    {
        return DB::transaction(function () use ($member, $actor) {
            $newActive = ! $member->user->is_active;
            $newStatus = $newActive ? 'active' : 'inactive';

            $member->user->update(['is_active' => $newActive]);
            $member->update(['status' => $newStatus]);

            $this->auditLog->log(
                action: $newActive ? 'member.activated' : 'member.deactivated',
                description: "Status akun anggota {$member->full_name} diubah menjadi {$newStatus} oleh {$actor->username}.",
                auditable: $member,
                oldValues: ['status' => $newActive ? 'inactive' : 'active'],
                newValues: ['status' => $newStatus],
                actor: $actor
            );

            return $member->fresh(['user']);
        });
    }

    /**
     * Hasilkan nomor identitas anggota unik secara otomatis (format: IPNU-YYYY-0001 / IPPNU-YYYY-0001).
     */
    private function generateMemberCode(Organization $organization, string $joinedAt): string
    {
        $year = Carbon::parse($joinedAt)->format('Y');
        $prefix = "{$organization->value}-{$year}-";

        $existingCodes = Member::where('member_code', 'LIKE', $prefix.'%')
            ->lockForUpdate()
            ->pluck('member_code');

        $maxSequence = 0;
        foreach ($existingCodes as $code) {
            if (preg_match('/^'.preg_quote($prefix, '/').'(\d+)$/', (string) $code, $matches)) {
                $sequence = (int) $matches[1];
                if ($sequence > $maxSequence) {
                    $maxSequence = $sequence;
                }
            }
        }

        $next = $maxSequence + 1;
        do {
            $candidate = $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (Member::where('member_code', $candidate)->exists());

        return $candidate;
    }

    /**
     * Hasilkan username otomatis berdasarkan nama lengkap dengan spasi diganti underscore (_).
     */
    private function generateUsername(string $fullName): string
    {
        $base = Str::slug($fullName, '_');
        if ($base === '') {
            $base = 'kader';
        }

        $base = Str::limit($base, 90, '');
        $candidate = $base;
        $counter = 2;

        while (User::where('username', $candidate)->lockForUpdate()->exists()) {
            $candidate = "{$base}_{$counter}";
            $counter++;
        }

        return $candidate;
    }

    /**
     * Hasilkan password awal otomatis dari nama depan + 4 digit terakhir nomor WhatsApp.
     */
    public function generateInitialPassword(string $fullName, string $phone): string
    {
        $words = preg_split('/\s+/', trim($fullName)) ?: [];
        $firstWord = $words[0] ?? 'kader';
        $firstName = Str::slug($firstWord, '');
        if ($firstName === '') {
            $firstName = 'kader';
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $lastFour = substr($digits, -4);

        return $firstName.$lastFour;
    }
}

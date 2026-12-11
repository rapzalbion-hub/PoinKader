<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\Concerns\GuardsDemoEnvironment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    use GuardsDemoEnvironment;

    public function run(): void
    {
        $this->ensureDemoEnvironment();

        $accounts = [
            ['admin', 'Admin Utama POIN KADER', 'admin@poinkader.test', UserRole::AdminUtama],
            ['pengurus.ipnu1', 'Ahmad Fauzan', 'pengurus.ipnu1@poinkader.test', UserRole::Pengurus],
            ['pengurus.ipnu2', 'Rizky Maulana', 'pengurus.ipnu2@poinkader.test', UserRole::Pengurus],
            ['pengurus.ippnu1', 'Siti Nur Aisyah', 'pengurus.ippnu1@poinkader.test', UserRole::Pengurus],
            ['pengurus.ippnu2', 'Nadia Putri Lestari', 'pengurus.ippnu2@poinkader.test', UserRole::Pengurus],
        ];

        foreach ([['ipnu', 'IPNU', UserRole::Anggota], ['ippnu', 'IPPNU', UserRole::Anggota]] as [$prefix, $org, $role]) {
            for ($i = 1; $i <= 15; $i++) {
                $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                $names = $org === 'IPNU'
                    ? ['Bima Pratama', 'Dimas Saputra', 'Fajar Ramadhan', 'Galih Permana', 'Hafiz Akbar', 'Ilham Nugroho', 'Joko Santoso', 'Kamal Hidayat', 'Luthfi Hakim', 'Muhammad Arif', 'Naufal Rizal', 'Rafi Kurniawan', 'Rangga Firmansyah', 'Yoga Prasetyo', 'Zidan Maulana']
                    : ['Aulia Rahma', 'Citra Maharani', 'Dewi Anggraini', 'Fitri Handayani', 'Intan Permata', 'Kirana Ayuningtyas', 'Laila Khairunnisa', 'Maya Safitri', 'Nisa Aprilia', 'Putri Amelia', 'Rara Puspita', 'Salma Nurfadila', 'Tiara Wulandari', 'Vina Oktaviani', 'Zahra Azzahra'];
                $accounts[] = ["anggota.{$prefix}{$num}", $names[$i - 1], "anggota.{$prefix}{$num}@poinkader.test", $role];
            }
        }

        foreach ($accounts as [$username, $name, $email, $role]) {
            $user = User::firstOrNew(['username' => $username]);
            $user->fill(['name' => $name, 'email' => $email, 'role' => $role, 'is_active' => true]);
            if (! $user->exists || ! Hash::check('password123', (string) $user->password)) {
                $user->password = Hash::make('password123');
            }
            $user->email_verified_at ??= now();
            $user->save();
        }
    }
}

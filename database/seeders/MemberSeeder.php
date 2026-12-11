<?php

namespace Database\Seeders;

use App\Enums\Organization;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\Concerns\GuardsDemoEnvironment;
use Illuminate\Database\Seeder;

class MemberSeeder extends Seeder
{
    use GuardsDemoEnvironment;

    public function run(): void
    {
        $this->ensureDemoEnvironment();

        $profiles = [
            ['pengurus.ipnu1', 'Ahmad Fauzan', 'IPNU', 9101], ['pengurus.ipnu2', 'Rizky Maulana', 'IPNU', 9102],
            ['pengurus.ippnu1', 'Siti Nur Aisyah', 'IPPNU', 9201], ['pengurus.ippnu2', 'Nadia Putri Lestari', 'IPPNU', 9202],
        ];
        $ipnu = ['Bima Pratama', 'Dimas Saputra', 'Fajar Ramadhan', 'Galih Permana', 'Hafiz Akbar', 'Ilham Nugroho', 'Joko Santoso', 'Kamal Hidayat', 'Luthfi Hakim', 'Muhammad Arif', 'Naufal Rizal', 'Rafi Kurniawan', 'Rangga Firmansyah', 'Yoga Prasetyo', 'Zidan Maulana'];
        $ippnu = ['Aulia Rahma', 'Citra Maharani', 'Dewi Anggraini', 'Fitri Handayani', 'Intan Permata', 'Kirana Ayuningtyas', 'Laila Khairunnisa', 'Maya Safitri', 'Nisa Aprilia', 'Putri Amelia', 'Rara Puspita', 'Salma Nurfadila', 'Tiara Wulandari', 'Vina Oktaviani', 'Zahra Azzahra'];

        foreach ([['ipnu', 'IPNU', $ipnu, 1], ['ippnu', 'IPPNU', $ippnu, 1]] as [$prefix, $org, $names, $offset]) {
            foreach ($names as $i => $name) {
                $num = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
                $profiles[] = ["anggota.{$prefix}{$num}", $name, $org, $i + 1];
            }
        }

        foreach ($profiles as [$username, $name, $org, $number]) {
            $user = User::where('username', $username)->firstOrFail();
            $organization = Organization::from($org);
            $year = now()->year;
            $memberNumber = $number >= 9000 ? $number - 9000 : $number;
            $code = sprintf('%s-%d-D%04d', $org, $year, $memberNumber);
            Member::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'member_code' => $code,
                    'full_name' => $name,
                    'organization' => $organization,
                    'gender' => $organization->defaultGender(),
                    'phone' => '08'.str_pad((string) (7000000000 + abs(crc32($username)) % 2999999999), 10, '0', STR_PAD_LEFT),
                    'address' => sprintf('Desa Nglarangan, RT %02d/RW %02d', ($memberNumber % 8) + 1, ($memberNumber % 4) + 1),
                    'joined_at' => now()->subMonths(($memberNumber % 18) + 1)->toDateString(),
                    'status' => 'active',
                ]
            );
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Period;
use App\Models\User;
use Database\Seeders\Concerns\GuardsDemoEnvironment;
use Illuminate\Database\Seeder;

class PeriodSeeder extends Seeder
{
    use GuardsDemoEnvironment;

    public function run(): void
    {
        $this->ensureDemoEnvironment();
        $adminId = User::where('username', 'admin')->value('id');
        $active = Period::where('is_active', true)->first();
        $startYear = now()->year;
        $activeName = "Periode Kepengurusan {$startYear}-".($startYear + 1);

        if ($active) {
            $active->update([
                'name' => $activeName,
                'start_date' => "{$startYear}-01-01",
                'end_date' => ($startYear + 1).'-12-31',
                'status' => 'active',
                'is_active' => true,
                'description' => 'Periode demo dua tahun IPNU dan IPPNU Desa Nglarangan.',
                'created_by' => $adminId,
            ]);
        } else {
            $active = Period::updateOrCreate(['name' => $activeName], [
                'start_date' => "{$startYear}-01-01", 'end_date' => ($startYear + 1).'-12-31',
                'status' => 'active', 'is_active' => true,
                'description' => 'Periode demo dua tahun IPNU dan IPPNU Desa Nglarangan.', 'created_by' => $adminId,
            ]);
        }

        $archiveStart = $startYear - 2;
        Period::updateOrCreate(['name' => "Periode Arsip {$archiveStart}-".($archiveStart + 1)], [
            'start_date' => "{$archiveStart}-01-01", 'end_date' => ($archiveStart + 1).'-12-31',
            'status' => 'archived', 'is_active' => false,
            'description' => 'Periode arsip demo untuk membandingkan leaderboard kepengurusan.', 'created_by' => $adminId,
        ]);
    }
}

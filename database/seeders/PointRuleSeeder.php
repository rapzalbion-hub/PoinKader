<?php

namespace Database\Seeders;

use App\Models\ActivityCategory;
use App\Models\PointRule;
use App\Models\User;
use Database\Seeders\Concerns\GuardsDemoEnvironment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PointRuleSeeder extends Seeder
{
    use GuardsDemoEnvironment;

    public function run(): void
    {
        $this->ensureDemoEnvironment();
        $adminId = User::where('username', 'admin')->value('id');
        $rules = [
            ['rapat', 'Rapat', 'Kehadiran Rapat', 10, 'peserta'],
            ['kajian', 'Kajian', 'Kehadiran Kajian', 15, 'peserta'],
            ['bakti_sosial', 'Bakti Sosial', 'Kehadiran Bakti Sosial', 20, 'peserta'],
            ['pelatihan', 'Pelatihan', 'Kehadiran Pelatihan', 25, 'peserta'],
            ['pendidikan_kaderisasi', 'Pendidikan dan Kaderisasi', 'Kehadiran Kaderisasi', 25, 'peserta'],
            ['kegiatan_organisasi', 'Kegiatan Organisasi', 'Kehadiran Kegiatan Organisasi', 15, 'peserta'],
            ['lainnya', 'Lainnya', 'Kehadiran Kegiatan Lainnya', 10, 'peserta'],
            ['panitia', null, 'Kontribusi Panitia', 30, 'panitia'],
            ['pemateri', null, 'Kontribusi Pemateri', 40, 'pemateri'],
        ];
        foreach ($rules as [$code, $categoryName, $name, $points, $role]) {
            $category = $categoryName ? ActivityCategory::where('slug', Str::slug($categoryName))->first() : null;
            PointRule::updateOrCreate(['code' => $code], [
                'name' => $name, 'category_id' => $category?->id, 'role_type' => $role,
                'points' => $points, 'description' => "Aturan poin demo: {$name}.", 'is_active' => true, 'updated_by' => $adminId,
            ]);
        }
    }
}

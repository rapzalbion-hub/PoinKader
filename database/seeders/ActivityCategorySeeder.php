<?php

namespace Database\Seeders;

use App\Models\ActivityCategory;
use Database\Seeders\Concerns\GuardsDemoEnvironment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ActivityCategorySeeder extends Seeder
{
    use GuardsDemoEnvironment;

    public function run(): void
    {
        $this->ensureDemoEnvironment();
        foreach (['Rapat', 'Kajian', 'Pelatihan', 'Pendidikan dan Kaderisasi', 'Bakti Sosial', 'Kegiatan Organisasi', 'Lainnya'] as $name) {
            ActivityCategory::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => "Kategori kegiatan {$name} IPNU dan IPPNU Desa Nglarangan.", 'is_active' => true]
            );
        }
    }
}

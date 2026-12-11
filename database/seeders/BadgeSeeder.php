<?php

namespace Database\Seeders;

use App\Models\ActivityCategory;
use App\Models\Badge;
use Database\Seeders\Concerns\GuardsDemoEnvironment;
use Illuminate\Database\Seeder;

class BadgeSeeder extends Seeder
{
    use GuardsDemoEnvironment;

    public function run(): void
    {
        $this->ensureDemoEnvironment();
        $training = ActivityCategory::where('slug', 'pelatihan')->first();
        $badges = [
            ['kader-aktif', 'Kader Aktif', 'Mengumpulkan sedikitnya 100 poin.', 'bi-lightning-charge-fill', 'emerald', 'min_points', 100, null],
            ['rajin-mengikuti-kegiatan', 'Kader Rajin', 'Mengikuti sedikitnya 5 kegiatan yang disetujui.', 'bi-calendar2-check-fill', 'info', 'min_attendances', 5, null],
            ['peserta-pelatihan', 'Peserta Pelatihan', 'Mengikuti sedikitnya satu pelatihan.', 'bi-mortarboard-fill', 'warning', 'category_attendances', 1, $training?->id],
            ['kader-terdisiplin', 'Kader Disiplin', 'Mengikuti sedikitnya 6 kegiatan yang disetujui.', 'bi-shield-check', 'success', 'min_attendances', 6, null],
            ['kontributor-terbaik', 'Kontributor Terbaik', 'Apresiasi manual atas kontribusi terbaik.', 'bi-trophy-fill', 'warning', 'manual', null, null],
            ['anggota-teraktif', 'Anggota Teraktif', 'Mencapai sedikitnya 100 poin kontribusi.', 'bi-stars', 'emerald', 'min_points', 100, null],
            ['bintang-organisasi', 'Bintang Organisasi', 'Apresiasi manual atas kontribusi organisasi.', 'bi-star-fill', 'warning', 'manual', null, null],
            ['kader-inspiratif', 'Kader Inspiratif', 'Apresiasi manual atas teladan dan kontribusi kader.', 'bi-heart-fill', 'danger', 'manual', null, null],
        ];
        foreach ($badges as [$code, $name, $description, $icon, $color, $rule, $threshold, $categoryId]) {
            Badge::updateOrCreate(['code' => $code], [
                'name' => $name, 'description' => $description, 'icon' => $icon, 'color' => $color,
                'rule_type' => $rule, 'rule_threshold' => $threshold, 'rule_category_id' => $categoryId, 'is_active' => true,
            ]);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\ActivityCategory;
use App\Models\Period;
use App\Models\PointRule;
use App\Models\User;
use Database\Seeders\Concerns\GuardsDemoEnvironment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ActivitySeeder extends Seeder
{
    use GuardsDemoEnvironment;

    public function run(): void
    {
        $this->ensureDemoEnvironment();
        $adminId = User::where('username', 'admin')->value('id');
        $current = Period::where('is_active', true)->firstOrFail();
        $archive = Period::where('status', 'archived')->firstOrFail();
        $items = [
            ['Rapat Rutin Pengurus IPNU', 'Rapat', 'IPNU', 'completed', -55],
            ['Rapat Rutin Pengurus IPPNU', 'Rapat', 'IPPNU', 'completed', -48],
            ['Kajian Keislaman Pelajar', 'Kajian', 'GABUNGAN', 'completed', -40],
            ['Pelatihan Kepemimpinan Dasar', 'Pelatihan', 'IPNU', 'completed', -32],
            ['Bakti Sosial Desa Nglarangan', 'Bakti Sosial', 'GABUNGAN', 'completed', -25],
            ['Diskusi Pelajar dan Literasi', 'Kajian', 'IPPNU', 'completed', -18],
            ['Kaderisasi Anggota Baru', 'Pendidikan dan Kaderisasi', 'GABUNGAN', 'ongoing', 0],
            ['Pelatihan Administrasi Organisasi', 'Pelatihan', 'IPNU', 'published', 7],
            ['Peringatan Hari Santri', 'Kegiatan Organisasi', 'GABUNGAN', 'published', 14],
            ['Makesta IPPNU', 'Pendidikan dan Kaderisasi', 'IPPNU', 'published', 21],
            ['Kegiatan Gabungan IPNU dan IPPNU', 'Kegiatan Organisasi', 'GABUNGAN', 'published', 28],
            ['Pelatihan Public Speaking', 'Pelatihan', 'IPPNU', 'published', 35],
            ['Rapat Persiapan Harlah', 'Rapat', 'GABUNGAN', 'draft', 42],
            ['Aksi Bersih Lingkungan', 'Bakti Sosial', 'IPNU', 'cancelled', 49],
            ['Pekan Prestasi Kader', 'Lainnya', 'GABUNGAN', 'completed', -900],
        ];

        foreach ($items as $index => [$title, $categoryName, $target, $status, $offset]) {
            $category = ActivityCategory::where('slug', Str::slug($categoryName))->firstOrFail();
            $period = $index === 14 ? $archive : $current;
            $date = now()->startOfDay()->addDays($offset);
            $slug = Str::slug($title);
            $rule = PointRule::where('category_id', $category->id)->where('role_type', 'peserta')->first();
            Activity::updateOrCreate(['slug' => $slug], [
                'period_id' => $period->id, 'category_id' => $category->id, 'point_rule_id' => $rule?->id,
                'title' => $title, 'description' => "{$title} untuk kader IPNU dan IPPNU Desa Nglarangan.",
                'activity_date' => $date->toDateString(), 'start_time' => '08:00:00', 'end_time' => '11:00:00',
                'location' => 'Balai Desa Nglarangan',
                'organizer' => $target === 'IPNU' ? 'PR IPNU Desa Nglarangan' : ($target === 'IPPNU' ? 'PR IPPNU Desa Nglarangan' : 'PR IPNU & IPPNU Desa Nglarangan'),
                'target_organization' => $target, 'capacity' => 80, 'status' => $status,
                'created_by' => $adminId, 'updated_by' => $adminId, 'archived_at' => null,
            ]);
        }
    }
}

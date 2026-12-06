<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\ActivityCategory;
use App\Models\AppSetting;
use App\Models\Badge;
use App\Models\Period;
use App\Models\PointRule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class InitialSetupSeeder extends Seeder
{
    public function run(): void
    {
        $admin = $this->seedAdminUtama();
        $this->seedActivePeriod($admin);
        $categories = $this->seedActivityCategories();
        $this->seedPointRules($categories, $admin);
        $this->seedBadges($categories);
        $this->seedAppSettings($admin);
    }

    private function seedAdminUtama(): User
    {
        $existingAdmin = User::where('role', UserRole::AdminUtama->value)->first();
        if ($existingAdmin) {
            return $existingAdmin;
        }

        $name = env('INITIAL_ADMIN_NAME', 'Admin Utama POIN KADER');
        $username = env('INITIAL_ADMIN_USERNAME', 'admin');
        $email = env('INITIAL_ADMIN_EMAIL', 'admin@poinkader.id');
        $password = env('INITIAL_ADMIN_PASSWORD');

        if (empty($password)) {
            if (app()->isProduction()) {
                throw new RuntimeException(
                    'INITIAL_ADMIN_PASSWORD wajib diisi pada environment production sebelum menjalankan InitialSetupSeeder.'
                );
            }
            $password = 'AdminPoinKader#2026';
            $this->command?->warn("Password Admin Utama lokal disetel ke default pengembangan (username: {$username}). Segera ubah setelah login pertama.");
        }

        return User::create([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => UserRole::AdminUtama,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    private function seedActivePeriod(User $admin): void
    {
        if (Period::exists()) {
            return;
        }

        $startYear = (int) now()->format('Y');
        $endYear = $startYear + 2;

        Period::create([
            'name' => "Periode Kepengurusan {$startYear}–{$endYear}",
            'start_date' => "{$startYear}-01-01",
            'end_date' => ($endYear - 1).'-12-31',
            'status' => 'active',
            'is_active' => true,
            'description' => 'Periode kepengurusan 2 tahun PR IPNU & IPPNU Desa Nglarangan.',
            'created_by' => $admin->id,
        ]);
    }

    /**
     * @return array<string, ActivityCategory>
     */
    private function seedActivityCategories(): array
    {
        $items = [
            ['name' => 'Rapat', 'description' => 'Rapat pengurus, rapat koordinasi, dan rapat anggota.'],
            ['name' => 'Kajian', 'description' => 'Kajian keislaman, rutinan, dan diskusi intelektual pelajar NU.'],
            ['name' => 'Pelatihan', 'description' => 'Pelatihan keterampilan, organisasi, dan pengembangan kapasitas kader.'],
            ['name' => 'Pendidikan dan Kaderisasi', 'description' => 'MAKESTA, LAKMUD, dan program kaderisasi resmi IPNU-IPPNU.'],
            ['name' => 'Bakti Sosial', 'description' => 'Aksi sosial, gotong royong, dan pengabdian masyarakat Desa Nglarangan.'],
            ['name' => 'Kegiatan Organisasi', 'description' => 'Peringatan hari besar, peringatan harlah, dan agenda keorganisasian.'],
            ['name' => 'Lainnya', 'description' => 'Kegiatan pendukung lainnya di lingkungan IPNU & IPPNU Desa Nglarangan.'],
        ];

        $map = [];
        foreach ($items as $item) {
            $slug = Str::slug($item['name']);
            $category = ActivityCategory::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'is_active' => true,
                ]
            );
            $map[$slug] = $category;
        }

        return $map;
    }

    /**
     * @param  array<string, ActivityCategory>  $categories
     */
    private function seedPointRules(array $categories, User $admin): void
    {
        $rules = [
            [
                'code' => 'rapat',
                'name' => 'Kehadiran Rapat',
                'category_id' => $categories['rapat']->id ?? null,
                'role_type' => 'peserta',
                'points' => 10,
                'description' => 'Poin kehadiran peserta pada kegiatan rapat.',
            ],
            [
                'code' => 'kajian',
                'name' => 'Kehadiran Kajian',
                'category_id' => $categories['kajian']->id ?? null,
                'role_type' => 'peserta',
                'points' => 15,
                'description' => 'Poin kehadiran peserta pada kegiatan kajian.',
            ],
            [
                'code' => 'bakti_sosial',
                'name' => 'Kehadiran Bakti Sosial',
                'category_id' => $categories['bakti-sosial']->id ?? null,
                'role_type' => 'peserta',
                'points' => 20,
                'description' => 'Poin partisipasi peserta pada kegiatan bakti sosial.',
            ],
            [
                'code' => 'pelatihan',
                'name' => 'Kehadiran Pelatihan',
                'category_id' => $categories['pelatihan']->id ?? null,
                'role_type' => 'peserta',
                'points' => 25,
                'description' => 'Poin keikutsertaan peserta pada kegiatan pelatihan.',
            ],
            [
                'code' => 'pendidikan_kaderisasi',
                'name' => 'Pendidikan dan Kaderisasi',
                'category_id' => $categories['pendidikan-dan-kaderisasi']->id ?? null,
                'role_type' => 'peserta',
                'points' => 25,
                'description' => 'Poin partisipasi peserta pada pendidikan dan kaderisasi.',
            ],
            [
                'code' => 'kegiatan_organisasi',
                'name' => 'Kegiatan Organisasi',
                'category_id' => $categories['kegiatan-organisasi']->id ?? null,
                'role_type' => 'peserta',
                'points' => 15,
                'description' => 'Poin kehadiran peserta pada kegiatan organisasi umum.',
            ],
            [
                'code' => 'lainnya',
                'name' => 'Kegiatan Lainnya',
                'category_id' => $categories['lainnya']->id ?? null,
                'role_type' => 'peserta',
                'points' => 10,
                'description' => 'Poin default untuk kategori kegiatan lainnya.',
            ],
            [
                'code' => 'panitia',
                'name' => 'Kontribusi Panitia',
                'category_id' => null,
                'role_type' => 'panitia',
                'points' => 30,
                'description' => 'Poin bagi kader yang bertugas sebagai panitia kegiatan.',
            ],
            [
                'code' => 'pemateri',
                'name' => 'Kontribusi Pemateri',
                'category_id' => null,
                'role_type' => 'pemateri',
                'points' => 40,
                'description' => 'Poin bagi kader yang berkontribusi sebagai pemateri/narasumber.',
            ],
        ];

        foreach ($rules as $rule) {
            PointRule::firstOrCreate(
                ['code' => $rule['code']],
                [
                    ...$rule,
                    'is_active' => true,
                    'updated_by' => $admin->id,
                ]
            );
        }
    }

    /**
     * @param  array<string, ActivityCategory>  $categories
     */
    private function seedBadges(array $categories): void
    {
        $badges = [
            [
                'code' => 'kader-aktif',
                'name' => 'Kader Aktif',
                'description' => 'Diberikan kepada kader yang telah mengumpulkan minimal 100 poin kontribusi.',
                'icon' => 'bi-lightning-charge-fill',
                'color' => 'emerald',
                'rule_type' => 'min_points',
                'rule_threshold' => 100,
                'rule_category_id' => null,
            ],
            [
                'code' => 'rajin-mengikuti-kegiatan',
                'name' => 'Rajin Mengikuti Kegiatan',
                'description' => 'Diberikan kepada kader dengan minimal 5 kehadiran terverifikasi.',
                'icon' => 'bi-calendar2-check-fill',
                'color' => 'info',
                'rule_type' => 'min_attendances',
                'rule_threshold' => 5,
                'rule_category_id' => null,
            ],
            [
                'code' => 'peserta-pelatihan',
                'name' => 'Peserta Pelatihan',
                'description' => 'Diberikan kepada kader yang mengikuti minimal 2 kegiatan pelatihan.',
                'icon' => 'bi-mortarboard-fill',
                'color' => 'warning',
                'rule_type' => 'category_attendances',
                'rule_threshold' => 2,
                'rule_category_id' => $categories['pelatihan']->id ?? null,
            ],
            [
                'code' => 'kader-terdisiplin',
                'name' => 'Kader Terdisiplin',
                'description' => 'Diberikan kepada kader dengan minimal 10 kehadiran terverifikasi.',
                'icon' => 'bi-shield-check',
                'color' => 'success',
                'rule_type' => 'min_attendances',
                'rule_threshold' => 10,
                'rule_category_id' => null,
            ],
            [
                'code' => 'kontributor-terbaik',
                'name' => 'Kontributor Terbaik',
                'description' => 'Penghargaan khusus dari Admin Utama atas dedikasi luar biasa kader.',
                'icon' => 'bi-trophy-fill',
                'color' => 'warning',
                'rule_type' => 'manual',
                'rule_threshold' => null,
                'rule_category_id' => null,
            ],
            [
                'code' => 'anggota-teraktif',
                'name' => 'Anggota Teraktif',
                'description' => 'Diberikan kepada kader yang mencapai minimal 250 poin dalam periode kepengurusan.',
                'icon' => 'bi-stars',
                'color' => 'emerald',
                'rule_type' => 'min_points',
                'rule_threshold' => 250,
                'rule_category_id' => null,
            ],
        ];

        foreach ($badges as $badge) {
            Badge::firstOrCreate(
                ['code' => $badge['code']],
                [...$badge, 'is_active' => true]
            );
        }
    }

    private function seedAppSettings(User $admin): void
    {
        $settings = [
            ['key' => 'app_name', 'value' => 'POIN KADER', 'group' => 'general', 'description' => 'Nama singkat aplikasi'],
            ['key' => 'app_full_name', 'value' => 'Sistem Apresiasi dan Monitoring Aktivitas Kader IPNU & IPPNU Desa Nglarangan', 'group' => 'general', 'description' => 'Nama lengkap aplikasi'],
            ['key' => 'app_tagline', 'value' => 'Mencatat Aktivitas, Mengapresiasi Kontribusi, Membangun Kader yang Aktif.', 'group' => 'general', 'description' => 'Tagline resmi aplikasi'],
            ['key' => 'village_name', 'value' => 'Desa Nglarangan', 'group' => 'organization', 'description' => 'Nama desa / ranting'],
            ['key' => 'organization_ipnu', 'value' => 'PR IPNU Desa Nglarangan', 'group' => 'organization', 'description' => 'Nama resmi pimpinan ranting IPNU'],
            ['key' => 'organization_ippnu', 'value' => 'PR IPPNU Desa Nglarangan', 'group' => 'organization', 'description' => 'Nama resmi pimpinan ranting IPPNU'],
            ['key' => 'qr_default_expiry_minutes', 'value' => '60', 'group' => 'attendance', 'description' => 'Durasi default kedaluwarsa sesi QR Code dalam menit'],
        ];

        foreach ($settings as $setting) {
            AppSetting::firstOrCreate(
                ['key' => $setting['key']],
                [...$setting, 'updated_by' => $admin->id]
            );
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\User;
use Database\Seeders\Concerns\GuardsDemoEnvironment;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    use GuardsDemoEnvironment;

    public function run(): void
    {
        $this->ensureDemoEnvironment();
        $users = User::where('role', 'anggota')->orderBy('username')->get()->values();
        $examples = [
            ['activity_published', 'Kegiatan Baru Dipublikasikan', 'Kegiatan baru tersedia di daftar kegiatan Anda.'],
            ['attendance_submitted', 'Presensi Berhasil Dikirim', 'Presensi Anda tercatat dan menunggu verifikasi.'],
            ['attendance_approved', 'Presensi Disetujui', 'Presensi Anda telah disetujui pengurus.'],
            ['attendance_rejected', 'Presensi Ditolak', 'Presensi demo ditolak karena data tidak sesuai.'],
            ['points_earned', 'Poin Berhasil Ditambahkan', 'Poin kontribusi telah masuk ke riwayat Anda.'],
            ['badge_awarded', 'Badge Baru Diperoleh', 'Anda mendapatkan badge atas kontribusi kegiatan.'],
        ];
        for ($i = 0; $i < 36; $i++) {
            $user = $users[$i % $users->count()];
            [$type, $title, $message] = $examples[$i % count($examples)];
            $title = $title.' #'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
            AppNotification::firstOrCreate(
                ['user_id' => $user->id, 'type' => $type, 'title' => $title],
                ['message' => $message, 'action_url' => '/anggota/dashboard', 'data' => ['demo' => true, 'sequence' => $i + 1], 'read_at' => $i % 3 === 0 ? now()->subDays(2) : null]
            );
        }
    }
}

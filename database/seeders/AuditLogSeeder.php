<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\Concerns\GuardsDemoEnvironment;
use Illuminate\Database\Seeder;

class AuditLogSeeder extends Seeder
{
    use GuardsDemoEnvironment;

    public function run(): void
    {
        $this->ensureDemoEnvironment();
        $actors = User::whereIn('username', ['admin', 'pengurus.ipnu1', 'pengurus.ippnu1'])->get()->keyBy('username');
        $events = [
            ['admin', 'member.created', 'Admin menambahkan profil anggota demo.'],
            ['admin', 'activity.created', 'Admin membuat kegiatan demo.'],
            ['pengurus.ipnu1', 'qr_session.opened', 'Pengurus membuka sesi presensi kegiatan.'],
            ['pengurus.ippnu1', 'attendance.approved', 'Pengurus menyetujui presensi anggota.'],
            ['pengurus.ipnu1', 'attendance.rejected', 'Pengurus menolak presensi dengan alasan.'],
            ['admin', 'point.adjusted', 'Admin membuat penyesuaian poin dengan alasan.'],
            ['admin', 'badge.awarded', 'Admin memberikan badge apresiasi.'],
            ['admin', 'report.exported', 'Admin membuka laporan organisasi.'],
        ];
        for ($i = 0; $i < 32; $i++) {
            [$username, $action, $description] = $events[$i % count($events)];
            $actor = $actors[$username];
            $description .= ' Catatan demo #'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
            AuditLog::firstOrCreate(
                ['actor_id' => $actor->id, 'action' => $action, 'description' => $description],
                ['actor_role' => $actor->role->value, 'auditable_type' => User::class, 'auditable_id' => $actor->id,
                    'new_values' => ['demo' => true, 'sequence' => $i + 1], 'ip_address' => '127.0.0.1', 'user_agent' => 'POIN KADER demo seeder']
            );
        }
    }
}

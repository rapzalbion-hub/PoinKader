<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\QrAttendanceSession;
use App\Models\User;
use Database\Seeders\Concerns\GuardsDemoEnvironment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;

class QrAttendanceSessionSeeder extends Seeder
{
    use GuardsDemoEnvironment;

    public function run(): void
    {
        $this->ensureDemoEnvironment();
        $opener = User::where('username', 'pengurus.ipnu1')->firstOrFail();
        $activities = Activity::whereIn('slug', [
            'rapat-rutin-pengurus-ipnu', 'rapat-rutin-pengurus-ippnu', 'kajian-keislaman-pelajar',
            'pelatihan-kepemimpinan-dasar', 'bakti-sosial-desa-nglarangan', 'diskusi-pelajar-dan-literasi',
            'kaderisasi-anggota-baru', 'pelatihan-administrasi-organisasi', 'peringatan-hari-santri', 'makesta-ippnu', 'pekan-prestasi-kader',
        ])->orderBy('activity_date')->get();

        foreach ($activities as $activity) {
            $plainToken = 'POINKADER-DEMO-'.strtoupper(substr(hash('sha256', $activity->slug), 0, 32));
            $tokenHash = hash('sha256', $plainToken);
            $manual = strtoupper(substr(hash('sha256', 'demo-manual-'.$activity->slug), 0, 8));
            $opened = $activity->activity_date->copy()->setTime(7, 30);
            $open = in_array($activity->status->value, ['published', 'ongoing'], true);
            QrAttendanceSession::updateOrCreate(['token_hash' => $tokenHash], [
                'activity_id' => $activity->id, 'title' => 'Sesi Presensi Utama', 'token_encrypted' => Crypt::encryptString($plainToken),
                'manual_code_hash' => hash('sha256', 'PK-'.$manual), 'manual_code_encrypted' => Crypt::encryptString('PK-'.$manual),
                'opened_by' => $opener->id, 'opened_at' => $opened,
                'expires_at' => $activity->activity_date->copy()->setTime(23, 59),
                'closed_at' => $open ? null : $activity->activity_date->copy()->setTime(12, 0),
                'closed_by' => $open ? null : $opener->id, 'status' => $open ? 'open' : 'closed',
            ]);
        }
    }
}

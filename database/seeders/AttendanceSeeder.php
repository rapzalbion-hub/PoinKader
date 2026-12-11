<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Member;
use App\Models\QrAttendanceSession;
use App\Models\User;
use Database\Seeders\Concerns\GuardsDemoEnvironment;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    use GuardsDemoEnvironment;

    public function run(): void
    {
        $this->ensureDemoEnvironment();
        $members = Member::whereHas('user', fn ($q) => $q->where('role', 'anggota'))->orderBy('id')->get();
        $verifier = User::where('username', 'pengurus.ipnu1')->firstOrFail();
        $sessions = QrAttendanceSession::with('activity')
            ->whereHas('activity', fn ($q) => $q->whereIn('slug', [
                'rapat-rutin-pengurus-ipnu', 'rapat-rutin-pengurus-ippnu', 'kajian-keislaman-pelajar',
                'pelatihan-kepemimpinan-dasar', 'bakti-sosial-desa-nglarangan', 'diskusi-pelajar-dan-literasi',
                'kaderisasi-anggota-baru', 'pelatihan-administrasi-organisasi', 'peringatan-hari-santri', 'makesta-ippnu', 'pekan-prestasi-kader',
            ]))->orderBy('id')->get();

        foreach ($sessions as $sessionIndex => $session) {
            if (! in_array($session->activity->status->value, ['completed', 'ongoing'], true)) {
                continue;
            }
            $eligible = $members->filter(fn (Member $member) => $session->activity->target_organization->allowsOrganization($member->organization))->values();
            $selected = $eligible->take(6);
            foreach ($selected as $position => $member) {
                $status = match ($position) {
                    2 => 'pending', 3 => 'rejected', default => 'approved'
                };
                $checkedIn = $session->activity->activity_date->copy()->setTime(8, 0)->addMinutes($position * 3);
                Attendance::updateOrCreate(
                    ['qr_session_id' => $session->id, 'member_id' => $member->id],
                    [
                        'activity_id' => $session->activity_id,
                        'participation_role' => ($position === 5 || ($sessionIndex === 0 && $position === 0)) ? 'panitia' : 'peserta',
                        'check_in_method' => $position % 2 === 0 ? 'qr_scan' : 'manual_code', 'checked_in_at' => $checkedIn,
                        'status' => $status,
                        'verified_by' => $status === 'pending' ? null : $verifier->id,
                        'verified_at' => $status === 'pending' ? null : $checkedIn->copy()->addMinutes(20),
                        'rejection_reason' => $status === 'rejected' ? 'Data presensi demo tidak memenuhi verifikasi kegiatan.' : null,
                        'notes' => null,
                    ]
                );
            }
        }
    }
}

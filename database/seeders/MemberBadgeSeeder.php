<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Models\Badge;
use App\Models\Member;
use App\Models\MemberBadge;
use App\Models\Period;
use App\Models\User;
use Database\Seeders\Concerns\GuardsDemoEnvironment;
use Illuminate\Database\Seeder;

class MemberBadgeSeeder extends Seeder
{
    use GuardsDemoEnvironment;

    public function run(): void
    {
        $this->ensureDemoEnvironment();
        $period = Period::where('is_active', true)->firstOrFail();
        $admin = User::where('username', 'admin')->firstOrFail();
        $badges = Badge::where('is_active', true)->get()->keyBy('code');
        $members = Member::whereHas('user', fn ($q) => $q->where('role', 'anggota'))->get();

        foreach ($members as $member) {
            $approved = $member->attendances()->where('status', AttendanceStatus::Approved->value)->with('activity')->get();
            $points = $member->totalPoints();
            $count = $approved->count();
            $eligible = [];
            if ($points >= 100) {
                $eligible[] = 'kader-aktif';
            }
            if ($count >= 5) {
                $eligible[] = 'rajin-mengikuti-kegiatan';
            }
            if ($count >= 6) {
                $eligible[] = 'kader-terdisiplin';
            }
            if ($approved->filter(fn ($a) => $a->activity->category_id === $badges['peserta-pelatihan']->rule_category_id)->isNotEmpty()) {
                $eligible[] = 'peserta-pelatihan';
            }
            if ($points >= 100) {
                $eligible[] = 'anggota-teraktif';
            }

            foreach ($eligible as $code) {
                $badge = $badges[$code];
                MemberBadge::firstOrCreate(['member_id' => $member->id, 'badge_id' => $badge->id], [
                    'period_id' => $period->id, 'awarded_by' => null,
                    'award_reason' => 'Syarat badge terpenuhi berdasarkan presensi disetujui dan ledger poin.', 'awarded_at' => now(),
                ]);
            }
        }

        $topMembers = $members->sortByDesc(fn ($member) => $member->totalPoints())->take(2);
        foreach (['kontributor-terbaik', 'bintang-organisasi', 'kader-inspiratif'] as $code) {
            $badge = $badges[$code];
            foreach ($topMembers as $member) {
                if ($member->totalPoints() <= 0) {
                    continue;
                }
                MemberBadge::firstOrCreate(['member_id' => $member->id, 'badge_id' => $badge->id], [
                    'period_id' => $period->id, 'awarded_by' => $admin->id,
                    'award_reason' => 'Penghargaan data demo untuk kader dengan kontribusi poin teratas.', 'awarded_at' => now(),
                ]);
            }
        }
    }
}

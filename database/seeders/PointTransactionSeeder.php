<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\PointTransactionType;
use App\Models\Attendance;
use App\Models\Member;
use App\Models\Period;
use App\Models\PointRule;
use App\Models\PointTransaction;
use App\Models\User;
use Database\Seeders\Concerns\GuardsDemoEnvironment;
use Illuminate\Database\Seeder;

class PointTransactionSeeder extends Seeder
{
    use GuardsDemoEnvironment;

    public function run(): void
    {
        $this->ensureDemoEnvironment();
        $admin = User::where('username', 'admin')->firstOrFail();
        foreach (Attendance::with(['activity.pointRule'])->where('status', AttendanceStatus::Approved->value)->get() as $attendance) {
            $rule = $attendance->participation_role === 'panitia'
                ? PointRule::where('role_type', 'panitia')->first()
                : $attendance->activity->pointRule;
            $points = $rule?->points ?? 10;
            PointTransaction::firstOrCreate(
                ['attendance_id' => $attendance->id, 'transaction_type' => PointTransactionType::Earn],
                [
                    'member_id' => $attendance->member_id, 'period_id' => $attendance->activity->period_id,
                    'activity_id' => $attendance->activity_id, 'point_rule_id' => $rule?->id,
                    'points' => $points,
                    'reason' => "Kehadiran disetujui pada kegiatan '{$attendance->activity->title}' ({$attendance->participation_role}).",
                    'transacted_at' => $attendance->checked_in_at, 'created_by' => $admin->id,
                ]
            );
        }

        $member = Member::whereHas('user', fn ($q) => $q->where('username', 'anggota.ipnu01'))->firstOrFail();
        $period = $member->pointTransactions()->with('period')->first()?->period
            ?? Period::where('is_active', true)->firstOrFail();
        $adjustment = PointTransaction::firstOrCreate(
            ['member_id' => $member->id, 'transaction_type' => PointTransactionType::Adjustment, 'reason' => 'Penyesuaian demo atas kontribusi dokumentasi kegiatan.'],
            ['period_id' => $period->id, 'points' => 5, 'transacted_at' => now()->subDays(2), 'created_by' => $admin->id]
        );
        PointTransaction::firstOrCreate(
            ['reversed_transaction_id' => $adjustment->id, 'transaction_type' => PointTransactionType::Reversal],
            [
                'member_id' => $member->id, 'period_id' => $adjustment->period_id, 'points' => -$adjustment->points,
                'reason' => "Koreksi/Pembalikan transaksi #{$adjustment->id}: koreksi demonstrasi ledger.",
                'transacted_at' => now()->subDay(), 'created_by' => $admin->id,
            ]
        );
    }
}

<?php

namespace App\Services;

use App\Enums\PointTransactionType;
use App\Models\Attendance;
use App\Models\Member;
use App\Models\Period;
use App\Models\PointRule;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PointService
{
    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly NotificationService $notificationService
    ) {}

    public function resolvePointRuleForAttendance(Attendance $attendance): ?PointRule
    {
        $attendance->loadMissing(['activity.pointRule', 'activity.category']);

        if (in_array($attendance->participation_role, ['panitia', 'pemateri'], true)) {
            $roleRule = PointRule::where('role_type', $attendance->participation_role)
                ->where('is_active', true)
                ->first();
            if ($roleRule) {
                return $roleRule;
            }
        }

        if ($attendance->activity->pointRule && $attendance->activity->pointRule->is_active) {
            return $attendance->activity->pointRule;
        }

        return PointRule::where('category_id', $attendance->activity->category_id)
            ->where('role_type', 'peserta')
            ->where('is_active', true)
            ->first();
    }

    public function awardForApprovedAttendance(Attendance $attendance, User $actor): ?PointTransaction
    {
        // Idempotent guard: jangan pernah memberikan poin EARN dua kali untuk presensi yang sama
        $existing = PointTransaction::where('attendance_id', $attendance->id)
            ->where('transaction_type', PointTransactionType::Earn->value)
            ->first();

        if ($existing) {
            return $existing;
        }

        $rule = $this->resolvePointRuleForAttendance($attendance);
        $points = $rule?->points ?? 10;
        $periodId = $attendance->activity->period_id ?? Period::current()?->id;

        if (! $periodId) {
            return null;
        }

        $transaction = PointTransaction::create([
            'member_id' => $attendance->member_id,
            'period_id' => $periodId,
            'activity_id' => $attendance->activity_id,
            'attendance_id' => $attendance->id,
            'point_rule_id' => $rule?->id,
            'transaction_type' => PointTransactionType::Earn,
            'points' => $points,
            'reason' => "Kehadiran disetujui pada kegiatan '{$attendance->activity->title}' ({$attendance->participation_role}).",
            'transacted_at' => now(),
            'created_by' => $actor->id,
        ]);

        $this->notificationService->sendToUser(
            user: $attendance->member->user_id,
            type: 'points_earned',
            title: "+{$points} Poin Ditambahkan",
            message: "Anda memperoleh +{$points} poin dari kegiatan '{$attendance->activity->title}'.",
            actionUrl: route('anggota.dashboard', [], false),
            data: ['point_transaction_id' => $transaction->id, 'points' => $points]
        );

        return $transaction;
    }

    public function adjustPoints(Member $member, Period $period, int $points, string $reason, User $actor): PointTransaction
    {
        if ($points === 0) {
            throw ValidationException::withMessages([
                'points' => 'Nilai penyesuaian poin tidak boleh 0.',
            ]);
        }

        return DB::transaction(function () use ($member, $period, $points, $reason, $actor) {
            $tx = PointTransaction::create([
                'member_id' => $member->id,
                'period_id' => $period->id,
                'transaction_type' => PointTransactionType::Adjustment,
                'points' => $points,
                'reason' => $reason,
                'transacted_at' => now(),
                'created_by' => $actor->id,
            ]);

            $sign = $points > 0 ? "+{$points}" : (string) $points;

            $this->auditLog->log(
                action: 'point.adjusted',
                description: "Penyesuaian poin {$sign} untuk {$member->full_name}. Alasan: {$reason}",
                auditable: $tx,
                newValues: ['member_id' => $member->id, 'points' => $points, 'reason' => $reason],
                actor: $actor
            );

            $this->notificationService->sendToUser(
                user: $member->user_id,
                type: 'points_earned',
                title: "Penyesuaian Poin ({$sign})",
                message: "Admin Utama melakukan penyesuaian {$sign} poin. Alasan: {$reason}",
                actionUrl: route('anggota.dashboard', [], false),
                data: ['point_transaction_id' => $tx->id, 'points' => $points]
            );

            return $tx;
        });
    }

    public function reverseTransaction(PointTransaction $original, string $reason, User $actor): PointTransaction
    {
        if ($original->transaction_type === PointTransactionType::Reversal) {
            throw ValidationException::withMessages([
                'reason' => 'Transaksi REVERSAL tidak dapat dibalikkan kembali.',
            ]);
        }

        $alreadyReversed = PointTransaction::where('reversed_transaction_id', $original->id)->exists();
        if ($alreadyReversed) {
            throw ValidationException::withMessages([
                'reason' => 'Transaksi poin ini sudah pernah dikoreksi/dibalikkan sebelumnya.',
            ]);
        }

        return DB::transaction(function () use ($original, $reason, $actor) {
            $reversalPoints = -1 * $original->points;

            $tx = PointTransaction::create([
                'member_id' => $original->member_id,
                'period_id' => $original->period_id,
                'activity_id' => $original->activity_id,
                'attendance_id' => $original->attendance_id,
                'reversed_transaction_id' => $original->id,
                'transaction_type' => PointTransactionType::Reversal,
                'points' => $reversalPoints,
                'reason' => "Koreksi/Pembalikan transaksi #{$original->id}: {$reason}",
                'transacted_at' => now(),
                'created_by' => $actor->id,
            ]);

            $this->auditLog->log(
                action: 'point.reversed',
                description: "Pembalikan transaksi poin #{$original->id} ({$reversalPoints} poin) oleh {$actor->username}. Alasan: {$reason}",
                auditable: $tx,
                newValues: ['reversed_transaction_id' => $original->id, 'points' => $reversalPoints, 'reason' => $reason],
                actor: $actor
            );

            return $tx;
        });
    }
}

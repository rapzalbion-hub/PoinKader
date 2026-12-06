<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Badge;
use App\Models\Member;
use App\Models\MemberBadge;
use App\Models\Period;
use App\Models\User;

class BadgeService
{
    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly NotificationService $notificationService
    ) {}

    /**
     * Evaluasi dan berikan seluruh badge otomatis yang memenuhi syarat untuk anggota.
     *
     * @return list<MemberBadge>
     */
    public function evaluateAndAwardAutomaticBadges(Member $member, ?Period $period = null): array
    {
        $period ??= Period::current();
        $ownedBadgeIds = $member->memberBadges()->pluck('badge_id')->all();

        $candidateBadges = Badge::where('is_active', true)
            ->where('rule_type', '!=', 'manual')
            ->whereNotIn('id', $ownedBadgeIds)
            ->get();

        if ($candidateBadges->isEmpty()) {
            return [];
        }

        $totalPoints = $member->totalPoints();
        $approvedAttendancesCount = Attendance::where('member_id', $member->id)
            ->where('status', AttendanceStatus::Approved->value)
            ->count();

        $awarded = [];

        foreach ($candidateBadges as $badge) {
            $threshold = (int) ($badge->rule_threshold ?? 0);
            if ($threshold <= 0) {
                continue;
            }

            $qualified = match ($badge->rule_type) {
                'min_points' => $totalPoints >= $threshold,
                'min_attendances' => $approvedAttendancesCount >= $threshold,
                'category_attendances' => $badge->rule_category_id !== null
                    && Attendance::where('member_id', $member->id)
                        ->where('status', AttendanceStatus::Approved->value)
                        ->whereHas('activity', fn ($q) => $q->where('category_id', $badge->rule_category_id))
                        ->count() >= $threshold,
                default => false,
            };

            if (! $qualified) {
                continue;
            }

            $memberBadge = MemberBadge::firstOrCreate(
                [
                    'member_id' => $member->id,
                    'badge_id' => $badge->id,
                ],
                [
                    'period_id' => $period?->id,
                    'awarded_by' => null,
                    'award_reason' => 'Otomatis diperoleh berdasarkan pencapaian aturan badge.',
                    'awarded_at' => now(),
                ]
            );

            if ($memberBadge->wasRecentlyCreated) {
                $awarded[] = $memberBadge;

                $this->notificationService->sendToUser(
                    user: $member->user_id,
                    type: 'badge_awarded',
                    title: "Badge Baru Diperoleh: {$badge->name}",
                    message: "Selamat! Anda berhasil meraih badge '{$badge->name}'.",
                    actionUrl: route('anggota.dashboard', [], false),
                    data: ['badge_id' => $badge->id]
                );
            }
        }

        return $awarded;
    }

    public function awardManualBadge(Member $member, Badge $badge, string $reason, User $actor, ?Period $period = null): MemberBadge
    {
        $period ??= Period::current();

        $memberBadge = MemberBadge::firstOrCreate(
            [
                'member_id' => $member->id,
                'badge_id' => $badge->id,
            ],
            [
                'period_id' => $period?->id,
                'awarded_by' => $actor->id,
                'award_reason' => $reason,
                'awarded_at' => now(),
            ]
        );

        if ($memberBadge->wasRecentlyCreated) {
            $this->auditLog->log(
                action: 'badge.awarded',
                description: "Badge '{$badge->name}' diberikan secara manual kepada {$member->full_name} oleh {$actor->username}.",
                auditable: $memberBadge,
                newValues: ['member_id' => $member->id, 'badge_id' => $badge->id, 'reason' => $reason],
                actor: $actor
            );

            $this->notificationService->sendToUser(
                user: $member->user_id,
                type: 'badge_awarded',
                title: "Badge Penghargaan: {$badge->name}",
                message: "Admin Utama menganugerahkan badge '{$badge->name}' kepada Anda. Catatan: {$reason}",
                actionUrl: route('anggota.dashboard', [], false),
                data: ['badge_id' => $badge->id]
            );
        }

        return $memberBadge;
    }
}

<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Member;
use App\Models\QrAttendanceSession;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function __construct(
        private readonly QRCodeService $qrCodeService,
        private readonly PointService $pointService,
        private readonly BadgeService $badgeService,
        private readonly NotificationService $notificationService,
        private readonly AuditLogService $auditLog
    ) {}

    public function checkInWithQrToken(Member $member, string $rawToken, string $participationRole = 'peserta'): Attendance
    {
        $session = $this->qrCodeService->resolveActiveSessionByToken($rawToken);

        return $this->recordPendingAttendance($member, $session, 'qr_scan', $participationRole, 'qr_token');
    }

    public function checkInWithManualCode(Member $member, string $manualCode, string $participationRole = 'peserta'): Attendance
    {
        $session = $this->qrCodeService->resolveActiveSessionByManualCode($manualCode);

        return $this->recordPendingAttendance($member, $session, 'manual_code', $participationRole, 'manual_code');
    }

    public function approve(Attendance $attendance, User $verifier, ?string $participationRole = null): Attendance
    {
        return DB::transaction(function () use ($attendance, $verifier, $participationRole) {
            /** @var Attendance $locked */
            $locked = Attendance::with(['activity', 'member.user'])
                ->whereKey($attendance->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Idempotent: jika sudah approved, pastikan tidak ada duplikasi poin dan langsung kembalikan
            if ($locked->status === AttendanceStatus::Approved) {
                return $locked;
            }

            $oldStatus = $locked->status->value;
            $roleToUse = in_array($participationRole, ['peserta', 'panitia', 'pemateri'], true)
                ? $participationRole
                : $locked->participation_role;

            $locked->update([
                'participation_role' => $roleToUse,
                'status' => AttendanceStatus::Approved,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            $this->pointService->awardForApprovedAttendance($locked, $verifier);
            $this->badgeService->evaluateAndAwardAutomaticBadges($locked->member, $locked->activity->period);

            $this->notificationService->sendToUser(
                user: $locked->member->user_id,
                type: 'attendance_approved',
                title: 'Presensi Disetujui',
                message: "Presensi Anda pada kegiatan '{$locked->activity->title}' telah disetujui oleh {$verifier->name}.",
                actionUrl: route('anggota.dashboard', [], false),
                data: ['attendance_id' => $locked->id]
            );

            $this->auditLog->log(
                action: 'attendance.approved',
                description: "Presensi {$locked->member->full_name} pada '{$locked->activity->title}' disetujui oleh {$verifier->username}.",
                auditable: $locked,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => AttendanceStatus::Approved->value, 'participation_role' => $roleToUse],
                actor: $verifier
            );

            return $locked->fresh(['member', 'activity', 'verifier']);
        });
    }

    public function reject(Attendance $attendance, User $verifier, string $reason): Attendance
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($attendance, $verifier, $cleanReason) {
            /** @var Attendance $locked */
            $locked = Attendance::with(['activity', 'member.user'])
                ->whereKey($attendance->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === AttendanceStatus::Approved) {
                throw ValidationException::withMessages([
                    'rejection_reason' => 'Presensi yang sudah disetujui dan menghasilkan poin tidak dapat langsung ditolak. Gunakan koreksi poin (REVERSAL) oleh Admin Utama.',
                ]);
            }

            $oldStatus = $locked->status->value;

            $locked->update([
                'status' => AttendanceStatus::Rejected,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'rejection_reason' => $cleanReason,
            ]);

            $this->notificationService->sendToUser(
                user: $locked->member->user_id,
                type: 'attendance_rejected',
                title: 'Presensi Ditolak',
                message: "Presensi Anda pada kegiatan '{$locked->activity->title}' ditolak. Alasan: {$cleanReason}",
                actionUrl: route('anggota.dashboard', [], false),
                data: ['attendance_id' => $locked->id, 'reason' => $cleanReason]
            );

            $this->auditLog->log(
                action: 'attendance.rejected',
                description: "Presensi {$locked->member->full_name} pada '{$locked->activity->title}' ditolak oleh {$verifier->username}. Alasan: {$cleanReason}",
                auditable: $locked,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => AttendanceStatus::Rejected->value, 'rejection_reason' => $cleanReason],
                actor: $verifier
            );

            return $locked->fresh(['member', 'activity', 'verifier']);
        });
    }

    private function recordPendingAttendance(
        Member $member,
        QrAttendanceSession $session,
        string $method,
        string $participationRole,
        string $errorField
    ): Attendance {
        $activity = $session->activity;

        if ($member->status !== 'active') {
            throw ValidationException::withMessages([
                $errorField => 'Akun anggota Anda tidak aktif.',
            ]);
        }

        if ($activity->archived_at !== null || ! $activity->status->isVisibleToMembers()) {
            throw ValidationException::withMessages([
                $errorField => 'Kegiatan ini tidak terbuka untuk presensi.',
            ]);
        }

        if (! $activity->target_organization->allowsOrganization($member->organization)) {
            throw ValidationException::withMessages([
                $errorField => "Kegiatan ini khusus untuk peserta {$activity->target_organization->label()}.",
            ]);
        }

        $alreadyExists = Attendance::where('qr_session_id', $session->id)
            ->where('member_id', $member->id)
            ->exists();

        if ($alreadyExists) {
            throw ValidationException::withMessages([
                $errorField => 'Anda sudah melakukan presensi pada sesi kegiatan ini.',
            ]);
        }

        if ($activity->capacity !== null) {
            $currentCount = Attendance::where('activity_id', $activity->id)
                ->where('status', '!=', AttendanceStatus::Rejected->value)
                ->count();
            if ($currentCount >= $activity->capacity) {
                throw ValidationException::withMessages([
                    $errorField => 'Kapasitas peserta kegiatan sudah terpenuhi.',
                ]);
            }
        }

        $role = in_array($participationRole, ['peserta', 'panitia', 'pemateri'], true)
            ? $participationRole
            : 'peserta';

        try {
            $attendance = Attendance::create([
                'activity_id' => $activity->id,
                'qr_session_id' => $session->id,
                'member_id' => $member->id,
                'participation_role' => $role,
                'check_in_method' => $method,
                'checked_in_at' => now(),
                'status' => AttendanceStatus::Pending,
            ]);
        } catch (QueryException) {
            throw ValidationException::withMessages([
                $errorField => 'Anda sudah melakukan presensi pada sesi kegiatan ini.',
            ]);
        }

        $this->notificationService->sendToUser(
            user: $member->user_id,
            type: 'attendance_submitted',
            title: 'Presensi Berhasil Dikirim',
            message: "Presensi Anda pada kegiatan '{$activity->title}' tercatat dan menunggu verifikasi Pengurus.",
            actionUrl: route('anggota.dashboard', [], false),
            data: ['attendance_id' => $attendance->id]
        );

        return $attendance;
    }
}

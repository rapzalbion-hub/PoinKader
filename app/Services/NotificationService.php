<?php

namespace App\Services;

use App\Enums\TargetOrganization;
use App\Models\Activity;
use App\Models\AppNotification;
use App\Models\Member;
use App\Models\User;

class NotificationService
{
    /**
     * @param  array<string, mixed>|null  $data
     */
    public function sendToUser(
        User|int $user,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        ?array $data = null
    ): AppNotification {
        $userId = $user instanceof User ? $user->id : $user;

        return AppNotification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'data' => $data,
        ]);
    }

    public function notifyActivityPublished(Activity $activity): int
    {
        return $this->notifyTargetedMembers(
            $activity,
            'activity_created',
            'Kegiatan Baru: '.$activity->title,
            "Kegiatan {$activity->title} dijadwalkan pada {$activity->activity_date->translatedFormat('d M Y')} pukul ".substr($activity->start_time, 0, 5)." WIB di {$activity->location}."
        );
    }

    public function notifyActivityScheduleChanged(Activity $activity): int
    {
        return $this->notifyTargetedMembers(
            $activity,
            'activity_updated',
            'Perubahan Jadwal: '.$activity->title,
            "Jadwal/lokasi kegiatan {$activity->title} diperbarui menjadi {$activity->activity_date->translatedFormat('d M Y')} pukul ".substr($activity->start_time, 0, 5)." WIB di {$activity->location}."
        );
    }

    private function notifyTargetedMembers(Activity $activity, string $type, string $title, string $message): int
    {
        $query = Member::query()
            ->where('status', 'active')
            ->whereHas('user', fn ($u) => $u->where('is_active', true));

        if ($activity->target_organization !== TargetOrganization::Gabungan) {
            $query->where('organization', $activity->target_organization->value);
        }

        $userIds = $query->pluck('user_id');
        if ($userIds->isEmpty()) {
            return 0;
        }

        $now = now();
        $actionUrl = route('anggota.activities.show', $activity, false);

        $rows = $userIds->map(fn (int $userId) => [
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'data' => json_encode(['activity_id' => $activity->id]),
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        AppNotification::insert($rows);

        return count($rows);
    }
}

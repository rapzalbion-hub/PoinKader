<?php

namespace App\Services;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\Period;
use App\Models\PointRule;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ActivityService
{
    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly NotificationService $notificationService
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?UploadedFile $poster, User $actor): Activity
    {
        return DB::transaction(function () use ($data, $poster, $actor) {
            $periodId = $data['period_id'] ?? Period::current()?->id;
            if (! $periodId) {
                throw new RuntimeException('Belum ada periode kepengurusan aktif.');
            }

            $pointRuleId = $data['point_rule_id'] ?? PointRule::where('category_id', $data['category_id'])
                ->where('role_type', 'peserta')
                ->where('is_active', true)
                ->value('id');

            $posterPath = $poster ? $poster->store('activities/posters', 'public') : null;

            $activity = Activity::create([
                'period_id' => $periodId,
                'category_id' => $data['category_id'],
                'point_rule_id' => $pointRuleId,
                'title' => $data['title'],
                'slug' => $this->generateUniqueSlug($data['title']),
                'description' => $data['description'] ?? null,
                'poster_path' => $posterPath,
                'activity_date' => $data['activity_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'location' => $data['location'],
                'organizer' => $data['organizer'],
                'target_organization' => $data['target_organization'],
                'capacity' => $data['capacity'] ?? null,
                'status' => $data['status'],
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->auditLog->log(
                action: 'activity.created',
                description: "Kegiatan '{$activity->title}' ({$activity->target_organization->label()}) dibuat oleh {$actor->username}.",
                auditable: $activity,
                newValues: [
                    'title' => $activity->title,
                    'status' => $activity->status->value,
                    'target_organization' => $activity->target_organization->value,
                    'activity_date' => $activity->activity_date->toDateString(),
                ],
                actor: $actor
            );

            if ($activity->status === ActivityStatus::Published || $activity->status === ActivityStatus::Ongoing) {
                $this->notificationService->notifyActivityPublished($activity);
            }

            return $activity;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Activity $activity, array $data, ?UploadedFile $poster, User $actor): Activity
    {
        return DB::transaction(function () use ($activity, $data, $poster, $actor) {
            $oldStatus = $activity->status;
            $scheduleChanged =
                $activity->activity_date->toDateString() !== $data['activity_date'] ||
                substr($activity->start_time, 0, 5) !== substr($data['start_time'], 0, 5) ||
                $activity->location !== $data['location'];

            $oldValues = [
                'title' => $activity->title,
                'status' => $activity->status->value,
                'activity_date' => $activity->activity_date->toDateString(),
                'location' => $activity->location,
            ];

            $posterPath = $activity->poster_path;
            if ($poster) {
                if ($posterPath && Storage::disk('public')->exists($posterPath)) {
                    Storage::disk('public')->delete($posterPath);
                }
                $posterPath = $poster->store('activities/posters', 'public');
            }

            $pointRuleId = $data['point_rule_id'] ?? $activity->point_rule_id ?? PointRule::where('category_id', $data['category_id'])
                ->where('role_type', 'peserta')
                ->where('is_active', true)
                ->value('id');

            $activity->update([
                'period_id' => $data['period_id'] ?? $activity->period_id,
                'category_id' => $data['category_id'],
                'point_rule_id' => $pointRuleId,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'poster_path' => $posterPath,
                'activity_date' => $data['activity_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'location' => $data['location'],
                'organizer' => $data['organizer'],
                'target_organization' => $data['target_organization'],
                'capacity' => $data['capacity'] ?? null,
                'status' => $data['status'],
                'updated_by' => $actor->id,
            ]);

            $this->auditLog->log(
                action: 'activity.updated',
                description: "Kegiatan '{$activity->title}' diperbarui oleh {$actor->username}.",
                auditable: $activity,
                oldValues: $oldValues,
                newValues: [
                    'title' => $activity->title,
                    'status' => $activity->status->value,
                    'activity_date' => $activity->activity_date->toDateString(),
                    'location' => $activity->location,
                ],
                actor: $actor
            );

            $activity->refresh();

            if ($oldStatus === ActivityStatus::Draft && in_array($activity->status, [ActivityStatus::Published, ActivityStatus::Ongoing], true)) {
                $this->notificationService->notifyActivityPublished($activity);
            } elseif ($scheduleChanged && in_array($activity->status, [ActivityStatus::Published, ActivityStatus::Ongoing], true)) {
                $this->notificationService->notifyActivityScheduleChanged($activity);
            }

            return $activity;
        });
    }

    public function archiveOrDelete(Activity $activity, User $actor): string
    {
        return DB::transaction(function () use ($activity, $actor) {
            if ($activity->hasHistory() || $activity->qrSessions()->exists()) {
                $activity->update([
                    'archived_at' => now(),
                    'updated_by' => $actor->id,
                ]);

                $this->auditLog->log(
                    action: 'activity.archived',
                    description: "Kegiatan '{$activity->title}' diarsipkan (memiliki riwayat presensi/poin/sesi QR) oleh {$actor->username}.",
                    auditable: $activity,
                    actor: $actor
                );

                return 'archived';
            }

            $title = $activity->title;
            $posterPath = $activity->poster_path;
            $activity->delete();

            if ($posterPath && Storage::disk('public')->exists($posterPath)) {
                Storage::disk('public')->delete($posterPath);
            }

            $this->auditLog->log(
                action: 'activity.deleted',
                description: "Kegiatan '{$title}' (tanpa riwayat) dihapus oleh {$actor->username}.",
                actor: $actor
            );

            return 'deleted';
        });
    }

    private function generateUniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'kegiatan';
        $slug = $base;
        $counter = 1;

        while (Activity::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}

<?php

namespace App\Models;

use App\Enums\ActivityStatus;
use App\Enums\TargetOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Activity extends Model
{
    protected $fillable = [
        'period_id',
        'category_id',
        'point_rule_id',
        'title',
        'slug',
        'description',
        'poster_path',
        'activity_date',
        'start_time',
        'end_time',
        'location',
        'organizer',
        'target_organization',
        'capacity',
        'status',
        'created_by',
        'updated_by',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'target_organization' => TargetOrganization::class,
            'status' => ActivityStatus::class,
            'capacity' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ActivityCategory::class, 'category_id');
    }

    public function pointRule(): BelongsTo
    {
        return $this->belongsTo(PointRule::class, 'point_rule_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function qrSessions(): HasMany
    {
        return $this->hasMany(QrAttendanceSession::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeVisibleToMember(Builder $query, Member $member): Builder
    {
        return $query
            ->notArchived()
            ->whereIn('status', [
                ActivityStatus::Published->value,
                ActivityStatus::Ongoing->value,
                ActivityStatus::Completed->value,
            ])
            ->whereIn('target_organization', [
                TargetOrganization::Gabungan->value,
                $member->organization->value,
            ]);
    }

    public function hasHistory(): bool
    {
        return $this->attendances()->exists() || $this->pointTransactions()->exists();
    }
}

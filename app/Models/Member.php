<?php

namespace App\Models;

use App\Enums\Organization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'member_code',
        'full_name',
        'organization',
        'gender',
        'phone',
        'address',
        'photo_path',
        'joined_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'organization' => Organization::class,
            'joined_at' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    public function memberBadges(): HasMany
    {
        return $this->hasMany(MemberBadge::class);
    }

    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'member_badges')
            ->withPivot(['period_id', 'awarded_by', 'award_reason', 'awarded_at'])
            ->withTimestamps();
    }

    public function totalPoints(?int $periodId = null): int
    {
        $query = $this->pointTransactions();

        if ($periodId !== null) {
            $query->where('period_id', $periodId);
        }

        return (int) $query->sum('points');
    }

    public function hasHistory(): bool
    {
        return $this->attendances()->exists() || $this->pointTransactions()->exists();
    }
}

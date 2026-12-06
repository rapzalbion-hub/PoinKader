<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Badge extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'icon',
        'color',
        'rule_type',
        'rule_threshold',
        'rule_category_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'rule_threshold' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function ruleCategory(): BelongsTo
    {
        return $this->belongsTo(ActivityCategory::class, 'rule_category_id');
    }

    public function memberBadges(): HasMany
    {
        return $this->hasMany(MemberBadge::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'member_badges')
            ->withPivot(['period_id', 'awarded_by', 'award_reason', 'awarded_at'])
            ->withTimestamps();
    }
}

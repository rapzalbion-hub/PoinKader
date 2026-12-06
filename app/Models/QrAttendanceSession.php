<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class QrAttendanceSession extends Model
{
    protected $fillable = [
        'activity_id',
        'title',
        'token_hash',
        'token_encrypted',
        'manual_code_hash',
        'manual_code_encrypted',
        'opened_by',
        'opened_at',
        'expires_at',
        'closed_at',
        'closed_by',
        'status',
    ];

    protected $hidden = [
        'token_hash',
        'token_encrypted',
        'manual_code_hash',
        'manual_code_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'expires_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'qr_session_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isCurrentlyOpen(): bool
    {
        return $this->status === 'open' && $this->closed_at === null && ! $this->isExpired();
    }

    public function getPlainToken(): ?string
    {
        if (! $this->token_encrypted || ! $this->isCurrentlyOpen()) {
            return null;
        }

        return Crypt::decryptString($this->token_encrypted);
    }

    public function getPlainManualCode(): ?string
    {
        if (! $this->manual_code_encrypted || ! $this->isCurrentlyOpen()) {
            return null;
        }

        return Crypt::decryptString($this->manual_code_encrypted);
    }
}

<?php

namespace App\Models;

use App\Enums\PointTransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class PointTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'member_id',
        'period_id',
        'activity_id',
        'attendance_id',
        'point_rule_id',
        'reversed_transaction_id',
        'transaction_type',
        'points',
        'reason',
        'transacted_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'transaction_type' => PointTransactionType::class,
            'points' => 'integer',
            'transacted_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Transaksi poin bersifat immutable dan tidak boleh diubah. Buat transaksi ADJUSTMENT atau REVERSAL baru.');
        });

        static::deleting(function () {
            throw new LogicException('Transaksi poin bersifat immutable dan tidak boleh dihapus.');
        });
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function pointRule(): BelongsTo
    {
        return $this->belongsTo(PointRule::class);
    }

    public function reversedTransaction(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversed_transaction_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

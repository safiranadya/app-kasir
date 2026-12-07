<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_SIAP = 'siap';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_BATAL = 'batal';

    public const PAYMENT_BELUM = 'belum';
    public const PAYMENT_LUNAS = 'lunas';

    public const VALID_STATUSES = [
        self::STATUS_DIPROSES,
        self::STATUS_SIAP,
        self::STATUS_SELESAI,
        self::STATUS_BATAL,
    ];

    protected $fillable = [
        'order_code',
        'user_id',
        'customer_name',
        'total_amount',
        'status',
        'payment_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany('paid_at');
    }

    public function stockLogs(): HasMany
    {
        return $this->hasMany(StockLog::class);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_LUNAS;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_BATAL;
    }

    public function canTransitionTo(string $targetStatus): bool
    {
        return match ($this->status) {
            self::STATUS_DIPROSES => $targetStatus === self::STATUS_SIAP,
            self::STATUS_SIAP => $targetStatus === self::STATUS_SELESAI,
            default => false,
        };
    }

    public function nextStatus(): ?string
    {
        return match ($this->status) {
            self::STATUS_DIPROSES => self::STATUS_SIAP,
            self::STATUS_SIAP => self::STATUS_SELESAI,
            default => null,
        };
    }
}

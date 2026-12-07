<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const METHOD_TUNAI = 'tunai';
    public const METHOD_QRIS = 'qris';
    public const METHOD_TRANSFER = 'transfer';

    public const VALID_METHODS = [
        self::METHOD_TUNAI,
        self::METHOD_QRIS,
        self::METHOD_TRANSFER,
    ];

    protected $fillable = [
        'order_id',
        'amount',
        'method',
        'cash_received',
        'change_amount',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'cash_received' => 'integer',
            'change_amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}

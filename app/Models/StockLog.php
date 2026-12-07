<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockLog extends Model
{
    public const ACTION_KELUAR = 'keluar';
    public const ACTION_BATAL_KEMBALI = 'batal_kembali';
    public const ACTION_TAMBAH_STOK = 'tambah_stok';

    protected $fillable = [
        'menu_id',
        'order_id',
        'user_id',
        'action',
        'change_qty',
        'stock_before',
        'stock_after',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'change_qty' => 'integer',
            'stock_before' => 'integer',
            'stock_after' => 'integer',
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

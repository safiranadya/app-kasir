<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\StockLog;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function addStock(Menu $menu, User $admin, int $qty, ?string $note = null): StockLog
    {
        if (! $admin->isAdmin()) {
            throw new DomainException('Hanya Admin yang dapat menambah stok menu.');
        }

        if ($qty < 1) {
            throw new DomainException('Jumlah penambahan stok minimal 1.');
        }

        return DB::transaction(function () use ($menu, $admin, $qty, $note): StockLog {
            $lockedMenu = Menu::query()
                ->whereKey($menu->id)
                ->lockForUpdate()
                ->firstOrFail();

            $before = $lockedMenu->stock;
            $after = $before + $qty;

            $lockedMenu->stock = $after;
            if ($before === 0 && $after > 0) {
                $lockedMenu->is_available = true;
            }
            $lockedMenu->save();

            return StockLog::create([
                'menu_id' => $lockedMenu->id,
                'user_id' => $admin->id,
                'action' => StockLog::ACTION_TAMBAH_STOK,
                'change_qty' => $qty,
                'stock_before' => $before,
                'stock_after' => $after,
                'note' => $note !== null && trim($note) !== ''
                    ? trim($note)
                    : 'Penambahan stok oleh '.$admin->name,
            ]);
        });
    }
}

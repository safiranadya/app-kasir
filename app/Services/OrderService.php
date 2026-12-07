<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\StockLog;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    /**
     * @param  array<int, array{menu_id: int, qty: int, note?: string|null}>  $items
     * @param  array{method: string, cash_received?: int|null}|null  $paymentData
     */
    public function createOrder(
        User $cashier,
        string $customerName,
        array $items,
        ?string $notes = null,
        ?array $paymentData = null,
    ): Order {
        if (empty($items)) {
            throw new DomainException('Minimal pilih 1 menu untuk membuat pesanan.');
        }

        $menuIds = collect($items)->pluck('menu_id')->map(fn ($id) => (int) $id);

        if ($menuIds->duplicates()->isNotEmpty()) {
            throw new DomainException('Menu tidak boleh duplikat dalam satu pesanan.');
        }

        return DB::transaction(function () use ($cashier, $customerName, $items, $menuIds, $notes, $paymentData): Order {
            $sortedIds = $menuIds->sort()->values()->all();

            $menus = Menu::query()
                ->whereIn('id', $sortedIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $preparedItems = [];
            $totalAmount = 0;

            foreach ($items as $item) {
                $menuId = (int) $item['menu_id'];
                $qty = (int) $item['qty'];

                if ($qty < 1) {
                    throw new DomainException('Jumlah pesanan minimal 1.');
                }

                /** @var Menu|null $menu */
                $menu = $menus->get($menuId);

                if (! $menu) {
                    throw new DomainException("Menu dengan ID {$menuId} tidak ditemukan.");
                }

                if (! $menu->is_available || $menu->stock <= 0) {
                    throw new DomainException("Menu {$menu->name} sedang tidak tersedia atau stok habis.");
                }

                if ($menu->stock < $qty) {
                    throw new DomainException(
                        "Stok {$menu->name} tidak mencukupi (tersedia: {$menu->stock}, diminta: {$qty})."
                    );
                }

                $price = $menu->price;
                $subtotal = $price * $qty;
                $totalAmount += $subtotal;

                $preparedItems[] = [
                    'menu' => $menu,
                    'qty' => $qty,
                    'price' => $price,
                    'subtotal' => $subtotal,
                    'note' => isset($item['note']) && trim((string) $item['note']) !== ''
                        ? trim((string) $item['note'])
                        : null,
                ];
            }

            $order = Order::create([
                'order_code' => $this->generateOrderCode(),
                'user_id' => $cashier->id,
                'customer_name' => trim($customerName),
                'total_amount' => $totalAmount,
                'status' => Order::STATUS_DIPROSES,
                'payment_status' => Order::PAYMENT_BELUM,
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            ]);

            foreach ($preparedItems as $prepared) {
                /** @var Menu $menu */
                $menu = $prepared['menu'];
                $qty = $prepared['qty'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_id' => $menu->id,
                    'qty' => $qty,
                    'price_at_transaction' => $prepared['price'],
                    'subtotal' => $prepared['subtotal'],
                    'note' => $prepared['note'],
                ]);

                $stockBefore = $menu->stock;
                $stockAfter = $stockBefore - $qty;

                $menu->stock = $stockAfter;
                if ($stockAfter === 0) {
                    $menu->is_available = false;
                }
                $menu->save();

                StockLog::create([
                    'menu_id' => $menu->id,
                    'order_id' => $order->id,
                    'user_id' => $cashier->id,
                    'action' => StockLog::ACTION_KELUAR,
                    'change_qty' => -$qty,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'note' => "Pesanan {$order->order_code}",
                ]);
            }

            if ($paymentData !== null && ! empty($paymentData['method'])) {
                $this->recordPayment(
                    $order,
                    $paymentData['method'],
                    isset($paymentData['cash_received']) ? (int) $paymentData['cash_received'] : null,
                );
            }

            return $order->fresh(['items.menu', 'user', 'payments']);
        });
    }

    public function payOrder(Order $order, string $method, ?int $cashReceived = null): Payment
    {
        return DB::transaction(function () use ($order, $method, $cashReceived): Payment {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            return $this->recordPayment($lockedOrder, $method, $cashReceived);
        });
    }

    public function updateStatus(Order $order, string $targetStatus): Order
    {
        return DB::transaction(function () use ($order, $targetStatus): Order {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedOrder->canTransitionTo($targetStatus)) {
                throw new DomainException(
                    "Status pesanan tidak dapat diubah dari '{$lockedOrder->status}' ke '{$targetStatus}'."
                );
            }

            $lockedOrder->status = $targetStatus;
            $lockedOrder->save();

            return $lockedOrder->fresh(['items.menu', 'user', 'payments']);
        });
    }

    public function cancelOrder(Order $order, User $admin, ?string $reason = null): Order
    {
        if (! $admin->isAdmin()) {
            throw new DomainException('Hanya Admin yang dapat membatalkan pesanan.');
        }

        return DB::transaction(function () use ($order, $admin, $reason): Order {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== Order::STATUS_DIPROSES) {
                throw new DomainException(
                    "Pesanan hanya dapat dibatalkan saat berstatus 'diproses' (status saat ini: {$lockedOrder->status})."
                );
            }

            $items = $lockedOrder->items()->orderBy('menu_id')->get();
            $menuIds = $items->pluck('menu_id')->unique()->sort()->values()->all();

            $menus = Menu::query()
                ->whereIn('id', $menuIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $cleanReason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;

            foreach ($items as $item) {
                /** @var Menu|null $menu */
                $menu = $menus->get($item->menu_id);
                if (! $menu) {
                    continue;
                }

                $stockBefore = $menu->stock;
                $stockAfter = $stockBefore + $item->qty;

                $menu->stock = $stockAfter;
                if ($stockBefore === 0 && $stockAfter > 0) {
                    $menu->is_available = true;
                }
                $menu->save();

                StockLog::create([
                    'menu_id' => $menu->id,
                    'order_id' => $lockedOrder->id,
                    'user_id' => $admin->id,
                    'action' => StockLog::ACTION_BATAL_KEMBALI,
                    'change_qty' => $item->qty,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'note' => "Batal {$lockedOrder->order_code}".($cleanReason ? " ({$cleanReason})" : ''),
                ]);
            }

            $noteParts = [];
            if ($lockedOrder->notes) {
                $noteParts[] = $lockedOrder->notes;
            }
            $cancelNote = 'Dibatalkan oleh '.$admin->name.($cleanReason ? ": {$cleanReason}" : '');
            if ($lockedOrder->isPaid()) {
                $cancelNote .= ' | Status sudah lunas: refund dicatat manual di luar sistem.';
            }
            $noteParts[] = $cancelNote;

            $lockedOrder->status = Order::STATUS_BATAL;
            $lockedOrder->notes = implode("\n", $noteParts);
            $lockedOrder->save();

            return $lockedOrder->fresh(['items.menu', 'user', 'payments']);
        });
    }

    private function recordPayment(Order $order, string $method, ?int $cashReceived): Payment
    {
        if ($order->isCancelled()) {
            throw new DomainException('Pesanan yang sudah dibatalkan tidak dapat dibayar.');
        }

        if ($order->isPaid()) {
            throw new DomainException('Pesanan ini sudah lunas.');
        }

        if (! in_array($method, Payment::VALID_METHODS, true)) {
            throw new DomainException('Metode pembayaran tidak valid.');
        }

        $total = $order->total_amount;

        if ($method === Payment::METHOD_TUNAI) {
            if ($cashReceived === null || $cashReceived < $total) {
                throw new DomainException(
                    'Uang diterima kurang dari total tagihan (Rp '.number_format($total, 0, ',', '.').').'
                );
            }
            $received = $cashReceived;
            $change = $received - $total;
        } else {
            $received = $total;
            $change = 0;
        }

        $payment = Payment::create([
            'order_id' => $order->id,
            'amount' => $total,
            'method' => $method,
            'cash_received' => $received,
            'change_amount' => $change,
            'paid_at' => now(),
        ]);

        $order->payment_status = Order::PAYMENT_LUNAS;
        $order->save();

        return $payment;
    }

    private function generateOrderCode(): string
    {
        $prefix = 'ORD-'.now()->format('Ymd').'-';
        $latest = Order::query()
            ->where('order_code', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('order_code');

        $nextNumber = 1;
        if ($latest) {
            $lastSegment = (int) Str::afterLast($latest, '-');
            $nextNumber = $lastSegment + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'menu_id' => $this->menu_id,
            'menu' => $this->whenLoaded('menu', fn () => [
                'id' => $this->menu->id,
                'code' => $this->menu->code,
                'name' => $this->menu->name,
            ]),
            'order_id' => $this->order_id,
            'order_code' => $this->whenLoaded('order', fn () => $this->order?->order_code),
            'actor' => $this->whenLoaded('user', fn () => $this->user?->name),
            'action' => $this->action,
            'change_qty' => $this->change_qty,
            'stock_before' => $this->stock_before,
            'stock_after' => $this->stock_after,
            'note' => $this->note,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}

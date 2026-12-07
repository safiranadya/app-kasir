<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'menu_id' => $this->menu_id,
            'menu_code' => $this->whenLoaded('menu', fn () => $this->menu->code),
            'menu_name' => $this->whenLoaded('menu', fn () => $this->menu->name),
            'qty' => $this->qty,
            'price_at_transaction' => $this->price_at_transaction,
            'subtotal' => $this->subtotal,
            'note' => $this->note,
        ];
    }
}

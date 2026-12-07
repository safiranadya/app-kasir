<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'amount' => $this->amount,
            'method' => $this->method,
            'cash_received' => $this->cash_received,
            'change_amount' => $this->change_amount,
            'paid_at' => $this->paid_at?->toISOString(),
        ];
    }
}

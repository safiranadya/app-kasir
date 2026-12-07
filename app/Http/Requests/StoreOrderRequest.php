<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->items)) {
            $filtered = collect($this->items)
                ->filter(fn ($item) => is_array($item) && isset($item['menu_id']) && (int) ($item['qty'] ?? 0) > 0)
                ->values()
                ->all();

            $this->merge(['items' => $filtered]);
        }
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'integer', 'distinct', 'exists:menus,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
            'pay_now' => ['nullable', 'boolean'],
            'payment_method' => ['required_if:pay_now,1,true', 'nullable', 'in:tunai,qris,transfer'],
            'cash_received' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required' => 'Nama pemesan atau nomor meja wajib diisi.',
            'items.required' => 'Pilih minimal 1 menu untuk membuat pesanan.',
            'items.min' => 'Pilih minimal 1 menu untuk membuat pesanan.',
            'items.*.menu_id.distinct' => 'Menu tidak boleh duplikat dalam satu pesanan.',
            'items.*.qty.min' => 'Jumlah pesanan minimal 1.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PayOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'method' => ['required', 'in:tunai,qris,transfer'],
            'cash_received' => ['required_if:method,tunai', 'nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'method.required' => 'Pilih metode pembayaran.',
            'method.in' => 'Metode pembayaran harus tunai, qris, atau transfer.',
            'cash_received.required_if' => 'Masukkan nominal uang diterima untuk pembayaran tunai.',
        ];
    }
}

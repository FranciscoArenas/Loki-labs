<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFuelLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fecha_hora' => ['required', 'date'],
            'litros' => ['required', 'numeric', 'gt:0'],
            'monto_clp' => ['required', 'integer', 'min:0'],
            'horometro' => ['required', 'numeric', 'min:0'],
            'comprobante' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'costo_clp' => ['nullable', 'integer', 'min:0'],
        ];
    }
}

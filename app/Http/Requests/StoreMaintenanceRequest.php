<?php

namespace App\Http\Requests;

use App\Enums\TipoMantencion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMaintenanceRequest extends FormRequest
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
            'tipo' => ['required', Rule::enum(TipoMantencion::class)],
            'fecha' => ['required', 'date'],
            'horometro' => ['required', 'numeric', 'min:0'],
            'costo_clp' => ['required', 'integer', 'min:0'],
            'descripcion' => ['required', 'string', 'min:3'],
            'comprobante' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }
}

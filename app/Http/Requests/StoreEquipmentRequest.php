<?php

namespace App\Http\Requests;

use App\Enums\EstadoEquipo;
use App\Enums\TipoEquipo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEquipmentRequest extends FormRequest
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
            'codigo_interno' => ['required', 'string', 'max:50', 'unique:equipments,codigo_interno'],
            'tipo' => ['required', Rule::enum(TipoEquipo::class)],
            'patente' => ['nullable', 'string', 'max:20'],
            'marca' => ['required', 'string', 'max:100'],
            'modelo' => ['required', 'string', 'max:100'],
            'horometro_actual' => ['required', 'numeric', 'min:0'],
            'estado' => ['required', Rule::enum(EstadoEquipo::class)],
        ];
    }
}

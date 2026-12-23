<?php

namespace App\Http\Requests;

use App\Enums\EstadoEquipo;
use App\Enums\TipoEquipo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEquipmentRequest extends FormRequest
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
        $equipment = $this->route('equipment');

        return [
            'codigo_interno' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('equipments', 'codigo_interno')->ignore($equipment),
            ],
            'tipo' => ['sometimes', 'required', Rule::enum(TipoEquipo::class)],
            'patente' => ['nullable', 'string', 'max:20'],
            'marca' => ['sometimes', 'required', 'string', 'max:100'],
            'modelo' => ['sometimes', 'required', 'string', 'max:100'],
            'horometro_actual' => ['sometimes', 'required', 'numeric', 'min:0'],
            'estado' => ['sometimes', 'required', Rule::enum(EstadoEquipo::class)],
        ];
    }
}

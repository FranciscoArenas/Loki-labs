<?php

namespace App\Http\Requests;

use App\Enums\EstadoEquipo;
use App\Enums\TipoEquipo;
use App\Models\Equipment;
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
            'horometro_actual' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                function (string $attribute, mixed $value, \Closure $fail) use ($equipment): void {
                    if (! $equipment instanceof Equipment) {
                        return;
                    }

                    if ((float) $value < $equipment->horometro_actual) {
                        $fail(
                            sprintf(
                                'El horómetro actual (%.2f) no puede ser menor al valor registrado (%.2f).',
                                (float) $value,
                                $equipment->horometro_actual
                            )
                        );
                    }
                },
            ],
            'estado' => ['sometimes', 'required', Rule::enum(EstadoEquipo::class)],
        ];
    }
}

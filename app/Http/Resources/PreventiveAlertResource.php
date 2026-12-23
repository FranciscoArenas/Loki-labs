<?php

namespace App\Http\Resources;

use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Equipment */
class PreventiveAlertResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $ultimoPreventivo = (float) ($this->getAttribute('ultima_mantencion_preventiva_horometro') ?? 0.0);
        $horasDesdeUltima = round($this->horometro_actual - $ultimoPreventivo, 2);

        return [
            'id' => $this->id,
            'codigo_interno' => $this->codigo_interno,
            'tipo' => $this->tipo->value,
            'patente' => $this->patente,
            'marca' => $this->marca,
            'modelo' => $this->modelo,
            'estado' => $this->estado->value,
            'horometro_actual' => $this->horometro_actual,
            'ultimo_horometro_preventivo' => $ultimoPreventivo,
            'horas_desde_ultima_preventiva' => $horasDesdeUltima,
            'horas_excedidas' => round(max(0.0, $horasDesdeUltima - 250.0), 2),
        ];
    }
}

<?php

namespace App\Http\Resources;

use App\Models\FuelLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin FuelLog */
class FuelLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'equipment_id' => $this->equipment_id,
            'fecha_hora' => $this->fecha_hora?->toIso8601String(),
            'litros' => $this->litros,
            'monto_clp' => $this->monto_clp,
            'horometro' => $this->horometro,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

<?php

namespace App\Http\Resources;

use App\Models\Maintenance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Maintenance */
class MaintenanceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'equipment_id' => $this->equipment_id,
            'tipo' => $this->tipo->value,
            'fecha' => $this->fecha?->toDateString(),
            'horometro' => $this->horometro,
            'costo_clp' => $this->costo_clp,
            'descripcion' => $this->descripcion,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

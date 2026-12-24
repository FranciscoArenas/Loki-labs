<?php

namespace App\Http\Resources;

use App\Models\Maintenance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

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
            'comprobante_path' => $this->comprobante_path,
            'comprobante_url' => $this->comprobante_path
                ? (config('filesystems.receipts_disk', 'public') === 'public'
                    ? '/storage/'.ltrim($this->comprobante_path, '/')
                    : Storage::disk((string) config('filesystems.receipts_disk'))->url($this->comprobante_path))
                : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

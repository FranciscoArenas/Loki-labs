<?php

namespace App\Models;

use App\Enums\TipoMantencion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $equipment_id
 * @property TipoMantencion $tipo
 * @property Carbon|null $fecha
 * @property float $horometro
 * @property int $costo_clp
 * @property string $descripcion
 * @property string|null $comprobante_path
 */
class Maintenance extends Model
{
    use HasFactory;

    protected $fillable = [
        'equipment_id',
        'tipo',
        'fecha',
        'horometro',
        'costo_clp',
        'descripcion',
        'comprobante_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoMantencion::class,
            'fecha' => 'date',
            'horometro' => 'float',
            'costo_clp' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Equipment, $this>
     */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }
}

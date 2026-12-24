<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $equipment_id
 * @property Carbon|null $fecha_hora
 * @property float $litros
 * @property int $monto_clp
 * @property float $horometro
 * @property string|null $comprobante_path
 */
class FuelLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'equipment_id',
        'fecha_hora',
        'litros',
        'monto_clp',
        'horometro',
        'comprobante_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
            'litros' => 'float',
            'monto_clp' => 'integer',
            'horometro' => 'float',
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

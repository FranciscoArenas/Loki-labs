<?php

namespace App\Models;

use App\Enums\EstadoEquipo;
use App\Enums\TipoEquipo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $codigo_interno
 * @property TipoEquipo $tipo
 * @property string|null $patente
 * @property string $marca
 * @property string $modelo
 * @property float $horometro_actual
 * @property EstadoEquipo $estado
 */
class Equipment extends Model
{
    use HasFactory;

    protected $table = 'equipments';

    protected $fillable = [
        'codigo_interno',
        'tipo',
        'patente',
        'marca',
        'modelo',
        'horometro_actual',
        'estado',
        'threshold_hours',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoEquipo::class,
            'estado' => EstadoEquipo::class,
            'horometro_actual' => 'float',
        ];
    }

    /**
     * @return HasMany<FuelLog, $this>
     */
    public function fuelLogs(): HasMany
    {
        return $this->hasMany(FuelLog::class);
    }

    /**
     * @return HasMany<Maintenance, $this>
     */
    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class);
    }
}

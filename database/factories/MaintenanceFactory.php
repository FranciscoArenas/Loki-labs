<?php

namespace Database\Factories;

use App\Enums\TipoMantencion;
use App\Models\Equipment;
use App\Models\Maintenance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Maintenance>
 */
class MaintenanceFactory extends Factory
{
    protected $model = Maintenance::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tipo = fake()->randomElement(TipoMantencion::cases());

        return [
            'equipment_id' => Equipment::factory(),
            'tipo' => $tipo,
            'fecha' => fake()->dateTimeBetween('-90 days', 'now')->format('Y-m-d'),
            'horometro' => fake()->randomFloat(2, 100, 3000),
            'costo_clp' => fake()->numberBetween(120000, 1850000),
            'descripcion' => $tipo === TipoMantencion::PREVENTIVA
                ? 'Mantención preventiva de pauta: cambio de aceite, filtros y revisión general.'
                : 'Reparación correctiva en terreno por desgaste operacional.',
        ];
    }
}

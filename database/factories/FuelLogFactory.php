<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\FuelLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FuelLog>
 */
class FuelLogFactory extends Factory
{
    protected $model = FuelLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $litros = fake()->randomFloat(2, 40, 320);

        return [
            'equipment_id' => Equipment::factory(),
            'fecha_hora' => fake()->dateTimeBetween('-30 days', 'now'),
            'litros' => $litros,
            'monto_clp' => (int) round($litros * fake()->numberBetween(1050, 1220)),
            'horometro' => fake()->randomFloat(2, 100, 3000),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\EstadoEquipo;
use App\Enums\TipoEquipo;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    protected $model = Equipment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tipo = fake()->randomElement(TipoEquipo::cases());

        $marcasPorTipo = [
            TipoEquipo::CAMION->value => ['Volvo', 'Mercedes-Benz', 'Scania'],
            TipoEquipo::EXCAVADORA->value => ['Caterpillar', 'Komatsu', 'Hyundai'],
            TipoEquipo::GENERADOR->value => ['Cummins', 'Perkins', 'Atlas Copco'],
            TipoEquipo::MINICARGADOR->value => ['Bobcat', 'Caterpillar', 'John Deere'],
        ];

        $modelosPorTipo = [
            TipoEquipo::CAMION->value => ['FMX 460', 'Actros 3344', 'G450 XT'],
            TipoEquipo::EXCAVADORA->value => ['320D', 'PC210LC', 'HX220L'],
            TipoEquipo::GENERADOR->value => ['C150D5', 'P110-3', 'QAS 150'],
            TipoEquipo::MINICARGADOR->value => ['S650', 'T590', 'L85'],
        ];

        $Cost

        return [
            'codigo_interno' => strtoupper(substr($tipo->value, 0, 3)).'-'.fake()->unique()->numberBetween(100, 999),
            'tipo' => $tipo,
            'patente' => $tipo === TipoEquipo::CAMION
                ? strtoupper(fake()->bothify('????-##'))
                : null,
            'marca' => fake()->randomElement($marcasPorTipo[$tipo->value]),
            'modelo' => fake()->randomElement($modelosPorTipo[$tipo->value]),
            'horometro_actual' => fake()->randomFloat(2, 100, 3000),
            'estado' => fake()->randomElement(EstadoEquipo::cases()),
        ];
    }
}

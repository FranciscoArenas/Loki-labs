<?php

namespace Tests\Feature;

use App\Enums\TipoMantencion;
use App\Models\Equipment;
use App\Models\FuelLog;
use App\Models\Maintenance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HorometroRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_fuel_log_advances_equipment_horometro_actual(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $equipment = Equipment::factory()->create(['horometro_actual' => 500.00]);

        $response = $this->postJson("/api/equipments/{$equipment->id}/fuel-logs", [
            'fecha_hora' => '2026-12-20 10:00:00',
            'litros' => 150.5,
            'monto_clp' => 175000,
            'horometro' => 540.25,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.horometro', 540.25);

        $this->assertEquals(540.25, $equipment->fresh()->horometro_actual);
    }

    public function test_fuel_log_rejects_horometro_lower_than_last_registered(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $equipment = Equipment::factory()->create(['horometro_actual' => 600.00]);

        FuelLog::factory()->create([
            'equipment_id' => $equipment->id,
            'horometro' => 600.00,
        ]);

        $response = $this->postJson("/api/equipments/{$equipment->id}/fuel-logs", [
            'fecha_hora' => '2026-12-21 10:00:00',
            'litros' => 100,
            'monto_clp' => 115000,
            'horometro' => 590.00,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['horometro']);

        $this->assertEquals(600.00, $equipment->fresh()->horometro_actual);
    }

    public function test_maintenance_advances_horometro_and_rejects_regression(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $equipment = Equipment::factory()->create(['horometro_actual' => 1000.00]);

        $okResponse = $this->postJson("/api/equipments/{$equipment->id}/maintenances", [
            'tipo' => TipoMantencion::PREVENTIVA->value,
            'fecha' => '2026-12-20',
            'horometro' => 1025.00,
            'costo_clp' => 450000,
            'descripcion' => 'Cambio de aceite y filtros pauta 1000h.',
        ]);

        $okResponse->assertCreated();
        $this->assertEquals(1025.00, $equipment->fresh()->horometro_actual);

        $badResponse = $this->postJson("/api/equipments/{$equipment->id}/maintenances", [
            'tipo' => TipoMantencion::CORRECTIVA->value,
            'fecha' => '2026-12-21',
            'horometro' => 1010.00,
            'costo_clp' => 150000,
            'descripcion' => 'Intento con horómetro menor al último.',
        ]);

        $badResponse->assertUnprocessable()
            ->assertJsonValidationErrors(['horometro']);
    }

    public function test_fuel_log_rejects_horometro_lower_than_last_maintenance(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $equipment = Equipment::factory()->create(['horometro_actual' => 850.00]);

        Maintenance::factory()->create([
            'equipment_id' => $equipment->id,
            'horometro' => 850.00,
        ]);

        $response = $this->postJson("/api/equipments/{$equipment->id}/fuel-logs", [
            'fecha_hora' => '2026-12-22 08:00:00',
            'litros' => 80,
            'monto_clp' => 92000,
            'horometro' => 840.00,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['horometro']);
    }
}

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

class EquipmentReportAndPreventiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_equipment_report_calculates_totals_and_average_yield_within_date_range(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $equipment = Equipment::factory()->create(['horometro_actual' => 1200.00]);

        // Fuera de rango (no debe sumarse)
        FuelLog::factory()->create([
            'equipment_id' => $equipment->id,
            'fecha_hora' => '2026-11-01 09:00:00',
            'litros' => 500,
            'monto_clp' => 600000,
            'horometro' => 900,
        ]);

        // Dentro de rango: variación de horómetro 1100 - 1000 = 100h, litros = 300 => 3.0 L/h
        FuelLog::factory()->create([
            'equipment_id' => $equipment->id,
            'fecha_hora' => '2026-12-05 10:00:00',
            'litros' => 120,
            'monto_clp' => 140000,
            'horometro' => 1000,
        ]);
        FuelLog::factory()->create([
            'equipment_id' => $equipment->id,
            'fecha_hora' => '2026-12-15 10:00:00',
            'litros' => 180,
            'monto_clp' => 210000,
            'horometro' => 1100,
        ]);

        Maintenance::factory()->create([
            'equipment_id' => $equipment->id,
            'fecha' => '2026-12-10',
            'costo_clp' => 450000,
        ]);

        $response = $this->getJson("/api/equipments/{$equipment->id}/report?desde=2026-12-01&hasta=2026-12-31");

        $response->assertOk()
            ->assertJsonPath('data.litros_totales', 300)
            ->assertJsonPath('data.gasto_combustible_clp', 350000)
            ->assertJsonPath('data.gasto_mantenciones_clp', 450000)
            ->assertJsonPath('data.gasto_total_clp', 800000)
            ->assertJsonPath('data.costo_total_hora_clp', 8000)
            ->assertJsonPath('data.horas_uso', 100)
            ->assertJsonPath('data.rendimiento_litros_hora', 3);
    }

    public function test_equipment_report_handles_zero_horometro_variation_without_division_by_zero(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $equipment = Equipment::factory()->create(['horometro_actual' => 500.00]);

        FuelLog::factory()->create([
            'equipment_id' => $equipment->id,
            'fecha_hora' => '2026-12-10 08:00:00',
            'litros' => 90,
            'monto_clp' => 105000,
            'horometro' => 500,
        ]);

        $response = $this->getJson("/api/equipments/{$equipment->id}/report?desde=2026-12-01&hasta=2026-12-31");

        $response->assertOk()
            ->assertJsonPath('data.litros_totales', 90)
            ->assertJsonPath('data.horas_uso', 0)
            ->assertJsonPath('data.costo_total_hora_clp', 0)
            ->assertJsonPath('data.rendimiento_litros_hora', null);
    }

    public function test_preventive_alerts_lists_only_equipments_over_250_hours_since_last_preventive(): void
    {
        Sanctum::actingAs(User::factory()->create());

        // 1. Debe aparecer: última preventiva en 1000, actual 1260 (260h > 250h)
        $dueWithPrev = Equipment::factory()->create([
            'codigo_interno' => 'CAM-DUE',
            'horometro_actual' => 1260,
        ]);
        Maintenance::factory()->create([
            'equipment_id' => $dueWithPrev->id,
            'tipo' => TipoMantencion::PREVENTIVA,
            'horometro' => 1000,
        ]);

        // 2. Debe aparecer: sin preventivas previas, actual 260 (> 250h desde 0), incluso con correctiva reciente
        $dueNeverPrev = Equipment::factory()->create([
            'codigo_interno' => 'EXC-NEVER',
            'horometro_actual' => 260,
        ]);
        Maintenance::factory()->create([
            'equipment_id' => $dueNeverPrev->id,
            'tipo' => TipoMantencion::CORRECTIVA,
            'horometro' => 240,
        ]);

        // 3. NO debe aparecer: última preventiva en 500, actual 750 (exactamente 250h, no > 250h)
        $notDue = Equipment::factory()->create([
            'codigo_interno' => 'GEN-OK',
            'horometro_actual' => 750,
        ]);
        Maintenance::factory()->create([
            'equipment_id' => $notDue->id,
            'tipo' => TipoMantencion::PREVENTIVA,
            'horometro' => 500,
        ]);

        $response = $this->getJson('/api/equipments/preventive-alerts');

        $response->assertOk()
            ->assertJsonCount(2, 'data');

        $codes = collect($response->json('data'))->pluck('codigo_interno')->all();
        $this->assertEqualsCanonicalizing(['CAM-DUE', 'EXC-NEVER'], $codes);
    }
}

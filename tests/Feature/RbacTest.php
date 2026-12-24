<?php

namespace Tests\Feature;

use App\Enums\EstadoEquipo;
use App\Enums\TipoEquipo;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_operador_cannot_create_update_or_delete_equipments(): void
    {
        Sanctum::actingAs(User::factory()->operador()->create());
        $equipment = Equipment::factory()->create();

        $this->postJson('/api/equipments', [
            'codigo_interno' => 'CAM-999',
            'tipo' => TipoEquipo::CAMION->value,
            'marca' => 'Volvo',
            'modelo' => 'FMX',
            'horometro_actual' => 10,
            'estado' => EstadoEquipo::OPERATIVO->value,
        ])->assertForbidden();

        $this->putJson("/api/equipments/{$equipment->id}", [
            'estado' => EstadoEquipo::EN_MANTENCION->value,
        ])->assertForbidden();

        $this->deleteJson("/api/equipments/{$equipment->id}")
            ->assertForbidden();
    }

    public function test_operador_can_read_equipments_and_register_fuel_logs(): void
    {
        Sanctum::actingAs(User::factory()->operador()->create());
        $equipment = Equipment::factory()->create(['horometro_actual' => 100]);

        $this->getJson('/api/equipments')->assertOk();
        $this->getJson('/api/equipments/preventive-alerts')->assertOk();

        $this->postJson("/api/equipments/{$equipment->id}/fuel-logs", [
            'fecha_hora' => '2026-12-24 10:00:00',
            'litros' => 80,
            'monto_clp' => 92000,
            'horometro' => 120,
        ])->assertCreated();
    }
}

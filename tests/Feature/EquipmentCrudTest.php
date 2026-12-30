<?php

namespace Tests\Feature;

use App\Enums\EstadoEquipo;
use App\Enums\TipoEquipo;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EquipmentCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_perform_equipment_crud(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $createResponse = $this->postJson('/api/equipments', [
            'codigo_interno' => 'CAM-900',
            'tipo' => TipoEquipo::CAMION->value,
            'patente' => 'ABCD-12',
            'marca' => 'Volvo',
            'modelo' => 'FMX 460',
            'horometro_actual' => 100.5,
            'estado' => EstadoEquipo::OPERATIVO->value,
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.codigo_interno', 'CAM-900');

        $equipmentId = $createResponse->json('data.id');

        $this->getJson('/api/equipments')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/equipments/{$equipmentId}")
            ->assertOk()
            ->assertJsonPath('data.marca', 'Volvo');

        $this->putJson("/api/equipments/{$equipmentId}", [
            'estado' => EstadoEquipo::EN_MANTENCION->value,
        ])
            ->assertOk()
            ->assertJsonPath('data.estado', EstadoEquipo::EN_MANTENCION->value);

        $this->deleteJson("/api/equipments/{$equipmentId}")
            ->assertNoContent();

        $this->assertDatabaseMissing('equipments', ['id' => $equipmentId]);
    }

    public function test_duplicate_codigo_interno_is_rejected_with_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Equipment::factory()->create(['codigo_interno' => 'EXC-100']);

        $response = $this->postJson('/api/equipments', [
            'codigo_interno' => 'EXC-100',
            'tipo' => TipoEquipo::EXCAVADORA->value,
            'marca' => 'Caterpillar',
            'modelo' => '320D',
            'horometro_actual' => 200,
            'estado' => EstadoEquipo::OPERATIVO->value,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['codigo_interno']);
    }

    public function test_missing_equipment_returns_404_json(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/equipments/99999')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_update_rejects_lower_horometro_than_current_value(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $equipment = Equipment::factory()->create([
            'horometro_actual' => 1000.00,
        ]);

        $response = $this->putJson("/api/equipments/{$equipment->id}", [
            'horometro_actual' => 950.00,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['horometro_actual']);

        $this->assertEquals(1000.00, $equipment->fresh()->horometro_actual);
    }
}

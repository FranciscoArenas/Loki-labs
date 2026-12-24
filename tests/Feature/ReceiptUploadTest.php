<?php

namespace Tests\Feature;

use App\Enums\TipoMantencion;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReceiptUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_fuel_log_and_maintenance_can_attach_receipt_file(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());
        $equipment = Equipment::factory()->create(['horometro_actual' => 500]);

        $fuelReceipt = UploadedFile::fake()->create('boleta-copec.pdf', 120, 'application/pdf');
        $fuelResponse = $this->post("/api/equipments/{$equipment->id}/fuel-logs", [
            'fecha_hora' => '2026-12-24 10:00:00',
            'litros' => 110,
            'monto_clp' => 130000,
            'horometro' => 520,
            'comprobante' => $fuelReceipt,
        ], ['Accept' => 'application/json']);

        $fuelResponse->assertCreated();
        $fuelPath = $fuelResponse->json('data.comprobante_path');
        $this->assertNotNull($fuelPath);
        Storage::disk('public')->assertExists($fuelPath);

        $maintReceipt = UploadedFile::fake()->create('factura-kaufmann.png', 100, 'image/png');
        $maintResponse = $this->post("/api/equipments/{$equipment->id}/maintenances", [
            'tipo' => TipoMantencion::PREVENTIVA->value,
            'fecha' => '2026-12-24',
            'horometro' => 540,
            'costo_clp' => 420000,
            'descripcion' => 'Pauta preventiva 500h con factura adjunta.',
            'comprobante' => $maintReceipt,
        ], ['Accept' => 'application/json']);

        $maintResponse->assertCreated();
        $maintPath = $maintResponse->json('data.comprobante_path');
        $this->assertNotNull($maintPath);
        Storage::disk('public')->assertExists($maintPath);
    }

    public function test_invalid_receipt_extension_is_rejected_with_422(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());
        $equipment = Equipment::factory()->create(['horometro_actual' => 300]);

        $badFile = UploadedFile::fake()->create('malware.txt', 10, 'text/plain');
        $response = $this->post("/api/equipments/{$equipment->id}/fuel-logs", [
            'fecha_hora' => '2026-12-24 10:00:00',
            'litros' => 50,
            'monto_clp' => 60000,
            'horometro' => 310,
            'comprobante' => $badFile,
        ], ['Accept' => 'application/json']);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['comprobante']);
    }

    public function test_rejected_horometro_does_not_store_orphan_receipt(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());
        $equipment = Equipment::factory()->create(['horometro_actual' => 800]);
        $equipment->fuelLogs()->create([
            'fecha_hora' => '2026-12-20 09:00:00',
            'litros' => 100,
            'monto_clp' => 115000,
            'horometro' => 800,
        ]);

        $receipt = UploadedFile::fake()->create('boleta.pdf', 80, 'application/pdf');
        $response = $this->post("/api/equipments/{$equipment->id}/fuel-logs", [
            'fecha_hora' => '2026-12-24 10:00:00',
            'litros' => 90,
            'monto_clp' => 103000,
            'horometro' => 750,
            'comprobante' => $receipt,
        ], ['Accept' => 'application/json']);

        $response->assertUnprocessable();
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }
}

<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\FuelLog;
use App\Models\Maintenance;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HorometroService
{
    /**
     * Registra una carga de combustible validando y actualizando el horómetro de forma atómica.
     *
     * @param  array<string, mixed>  $data
     */
    public function registerFuelLog(
        Equipment $equipment,
        array $data,
        ?UploadedFile $comprobante = null
    ): FuelLog {
        return DB::transaction(function () use ($equipment, $data, $comprobante): FuelLog {
            $lockedEquipment = Equipment::query()
                ->whereKey($equipment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->validateAndAdvanceHorometro($lockedEquipment, (float) $data['horometro']);

            $payload = Arr::except($data, ['comprobante']);
            $payload['comprobante_path'] = $this->storeReceipt($comprobante, 'comprobantes/combustible');

            return $lockedEquipment->fuelLogs()->create($payload);
        });
    }

    /**
     * Registra una mantención validando y actualizando el horómetro de forma atómica.
     *
     * @param  array<string, mixed>  $data
     */
    public function registerMaintenance(
        Equipment $equipment,
        array $data,
        ?UploadedFile $comprobante = null
    ): Maintenance {
        return DB::transaction(function () use ($equipment, $data, $comprobante): Maintenance {
            $lockedEquipment = Equipment::query()
                ->whereKey($equipment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->validateAndAdvanceHorometro($lockedEquipment, (float) $data['horometro']);

            $payload = Arr::except($data, ['comprobante']);
            $payload['comprobante_path'] = $this->storeReceipt($comprobante, 'comprobantes/mantenciones');

            return $lockedEquipment->maintenances()->create($payload);
        });
    }

    /**
     * Almacena el comprobante solo después de validar el horómetro para no dejar archivos huérfanos.
     */
    private function storeReceipt(?UploadedFile $comprobante, string $directory): ?string
    {
        if (! $comprobante) {
            return null;
        }

        $disk = (string) config('filesystems.receipts_disk', 'public');
        $path = $comprobante->store($directory, $disk);

        return $path !== false ? $path : null;
    }

    /**
     * Verifica que el horómetro no retroceda respecto al último registro y avanza horometro_actual si corresponde.
     */
    private function validateAndAdvanceHorometro(Equipment $lockedEquipment, float $horometro): void
    {
        $lastFuelHorometro = (float) ($lockedEquipment->fuelLogs()->max('horometro') ?? 0.0);
        $lastMaintenanceHorometro = (float) ($lockedEquipment->maintenances()->max('horometro') ?? 0.0);
        $lastRegisteredHorometro = max($lastFuelHorometro, $lastMaintenanceHorometro);

        if ($horometro < $lastRegisteredHorometro) {
            throw ValidationException::withMessages([
                'horometro' => [
                    sprintf(
                        'El horómetro ingresado (%.2f) no puede ser menor al último horómetro registrado (%.2f).',
                        $horometro,
                        $lastRegisteredHorometro
                    ),
                ],
            ]);
        }

        if ($horometro > $lockedEquipment->horometro_actual) {
            $lockedEquipment->horometro_actual = $horometro;
            $lockedEquipment->save();
        }
    }
}

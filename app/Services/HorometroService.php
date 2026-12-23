<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\FuelLog;
use App\Models\Maintenance;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HorometroService
{
    /**
     * Registra una carga de combustible validando y actualizando el horómetro de forma atómica.
     *
     * @param  array<string, mixed>  $data
     */
    public function registerFuelLog(Equipment $equipment, array $data): FuelLog
    {
        return DB::transaction(function () use ($equipment, $data): FuelLog {
            $lockedEquipment = Equipment::query()
                ->whereKey($equipment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->validateAndAdvanceHorometro($lockedEquipment, (float) $data['horometro']);

            return $lockedEquipment->fuelLogs()->create($data);
        });
    }

    /**
     * Registra una mantención validando y actualizando el horómetro de forma atómica.
     *
     * @param  array<string, mixed>  $data
     */
    public function registerMaintenance(Equipment $equipment, array $data): Maintenance
    {
        return DB::transaction(function () use ($equipment, $data): Maintenance {
            $lockedEquipment = Equipment::query()
                ->whereKey($equipment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->validateAndAdvanceHorometro($lockedEquipment, (float) $data['horometro']);

            return $lockedEquipment->maintenances()->create($data);
        });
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

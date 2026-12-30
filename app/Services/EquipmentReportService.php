<?php

namespace App\Services;

use App\Enums\TipoMantencion;
use App\Models\Equipment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class EquipmentReportService
{
    /**
     * Genera el reporte operacional y de costos de un equipo en un rango de fechas.
     *
     * @return array<string, mixed>
     */
    public function generateReport(Equipment $equipment, string $desde, string $hasta): array
    {
        $fromDateTime = Carbon::parse($desde)->startOfDay();
        $toDateTime = Carbon::parse($hasta)->endOfDay();

        $fuelAggregates = $equipment->fuelLogs()
            ->whereBetween('fecha_hora', [$fromDateTime, $toDateTime])
            ->selectRaw('COALESCE(SUM(litros), 0) as litros_totales')
            ->selectRaw('COALESCE(SUM(monto_clp), 0) as gasto_combustible_clp')
            ->selectRaw('MIN(horometro) as horometro_min')
            ->selectRaw('MAX(horometro) as horometro_max')
            ->toBase()
            ->first();

        $maintenanceTotalClp = (int) $equipment->maintenances()
            ->whereBetween('fecha', [$fromDateTime->toDateString(), $toDateTime->toDateString()])
            ->sum('costo_clp');

        $litrosTotales = round((float) ($fuelAggregates->litros_totales ?? 0.0), 2);
        $gastoCombustibleClp = (int) ($fuelAggregates->gasto_combustible_clp ?? 0);

        $horometroMin = isset($fuelAggregates->horometro_min) ? (float) $fuelAggregates->horometro_min : null;
        $horometroMax = isset($fuelAggregates->horometro_max) ? (float) $fuelAggregates->horometro_max : null;

        $horasUso = ($horometroMin !== null && $horometroMax !== null)
            ? max(0.0, round($horometroMax - $horometroMin, 2))
            : 0.0;

        $rendimientoLitrosHora = $horasUso > 0
            ? round($litrosTotales / $horasUso, 2)
            : null;

        $gastoTotalClp = $gastoCombustibleClp + $maintenanceTotalClp;

        return [
            'equipment_id' => $equipment->getKey(),
            'codigo_interno' => $equipment->codigo_interno,
            'desde' => $fromDateTime->toDateString(),
            'hasta' => $toDateTime->toDateString(),
            'litros_totales' => $litrosTotales,
            'gasto_combustible_clp' => $gastoCombustibleClp,
            'gasto_mantenciones_clp' => $maintenanceTotalClp,
            'gasto_total_clp' => $gastoTotalClp,
            'horas_uso' => $horasUso,
            'rendimiento_litros_hora' => $rendimientoLitrosHora,
        ];
    }

    /**
     * Lista los equipos con más de $thresholdHours horas desde su última mantención preventiva (o desde 0).
     *
     * @return Collection<int, Equipment>
     */
    public function equipmentsRequiringPreventiveMaintenance(float $thresholdHours = 250.0): Collection
    {
        return Equipment::query()
            ->withMax(
                [
                    'maintenances as ultima_mantencion_preventiva_horometro' => fn ($query) => $query->where(
                        'tipo',
                        TipoMantencion::PREVENTIVA->value
                    ),
                ],
                'horometro'
            )
            ->get()
            ->filter(function (Equipment $equipment) use ($thresholdHours): bool {
                $ultimoPreventivo = (float) ($equipment->getAttribute('ultima_mantencion_preventiva_horometro') ?? 0.0);

                return ($equipment->horometro_actual - $ultimoPreventivo) > $thresholdHours;
            })
            ->values();
    }

    public function equipmentsBelowThreshold(float $thresholdHours = 250.0): Collection
    {
        return Equipment::query()
            ->where('threshold_hours', '<', $thresholdHours)
            ->get();
    }
}

<?php

namespace Database\Seeders;

use App\Enums\EstadoEquipo;
use App\Enums\TipoEquipo;
use App\Enums\TipoMantencion;
use App\Enums\UserRole;
use App\Models\Equipment;
use App\Models\FuelLog;
use App\Models\Maintenance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ConstrucKitSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@construckit.cl'],
            [
                'name' => 'Administrador ConstrucKIT',
                'password' => Hash::make('password'),
                'role' => UserRole::ADMIN,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'operador@construckit.cl'],
            [
                'name' => 'Operador Faena',
                'password' => Hash::make('password'),
                'role' => UserRole::OPERADOR,
            ]
        );

        // 1. Camión Tolva: última preventiva en 1200h, actual 1520h (320h -> requiere preventiva)
        $cam001 = Equipment::query()->updateOrCreate(
            ['codigo_interno' => 'CAM-001'],
            [
                'tipo' => TipoEquipo::CAMION,
                'patente' => 'PFLK-42',
                'marca' => 'Volvo',
                'modelo' => 'FMX 460',
                'horometro_actual' => 1520.00,
                'estado' => EstadoEquipo::OPERATIVO,
            ]
        );
        $this->seedLogsForEquipment($cam001, [
            ['days_ago' => 25, 'horometro' => 1380.00, 'litros' => 210.50, 'monto_clp' => 242075],
            ['days_ago' => 15, 'horometro' => 1450.00, 'litros' => 195.00, 'monto_clp' => 224250],
            ['days_ago' => 4, 'horometro' => 1520.00, 'litros' => 220.00, 'monto_clp' => 253000],
        ], [
            ['days_ago' => 45, 'tipo' => TipoMantencion::PREVENTIVA, 'horometro' => 1200.00, 'costo_clp' => 680000, 'descripcion' => 'Pauta 1200h: cambio de aceite motor, filtros de combustible y aire.'],
            ['days_ago' => 10, 'tipo' => TipoMantencion::CORRECTIVA, 'horometro' => 1475.00, 'costo_clp' => 310000, 'descripcion' => 'Reemplazo de manguera hidráulica de tolva.'],
        ]);

        // 2. Excavadora: sin mantenciones preventivas previas, actual 410h (410h -> requiere preventiva)
        $exc001 = Equipment::query()->updateOrCreate(
            ['codigo_interno' => 'EXC-001'],
            [
                'tipo' => TipoEquipo::EXCAVADORA,
                'patente' => null,
                'marca' => 'Caterpillar',
                'modelo' => '320D',
                'horometro_actual' => 410.00,
                'estado' => EstadoEquipo::OPERATIVO,
            ]
        );
        $this->seedLogsForEquipment($exc001, [
            ['days_ago' => 20, 'horometro' => 290.00, 'litros' => 180.00, 'monto_clp' => 207000],
            ['days_ago' => 11, 'horometro' => 350.00, 'litros' => 175.50, 'monto_clp' => 201825],
            ['days_ago' => 2, 'horometro' => 410.00, 'litros' => 190.00, 'monto_clp' => 218500],
        ], [
            ['days_ago' => 18, 'tipo' => TipoMantencion::CORRECTIVA, 'horometro' => 305.00, 'costo_clp' => 450000, 'descripcion' => 'Cambio de dientes de balde y pasador lateral.'],
        ]);

        // 3. Generador: última preventiva en 780h, actual 890h (110h -> NO requiere preventiva)
        $gen001 = Equipment::query()->updateOrCreate(
            ['codigo_interno' => 'GEN-001'],
            [
                'tipo' => TipoEquipo::GENERADOR,
                'patente' => null,
                'marca' => 'Cummins',
                'modelo' => 'C150D5',
                'horometro_actual' => 890.00,
                'estado' => EstadoEquipo::OPERATIVO,
            ]
        );
        $this->seedLogsForEquipment($gen001, [
            ['days_ago' => 18, 'horometro' => 810.00, 'litros' => 120.00, 'monto_clp' => 138000],
            ['days_ago' => 6, 'horometro' => 890.00, 'litros' => 135.00, 'monto_clp' => 155250],
        ], [
            ['days_ago' => 28, 'tipo' => TipoMantencion::PREVENTIVA, 'horometro' => 780.00, 'costo_clp' => 390000, 'descripcion' => 'Mantención preventiva 750h: revisión alternador y filtros.'],
        ]);

        // 4. Excavadora en mantención: última preventiva en 2050h, actual 2350h (300h -> requiere preventiva)
        $exc002 = Equipment::query()->updateOrCreate(
            ['codigo_interno' => 'EXC-002'],
            [
                'tipo' => TipoEquipo::EXCAVADORA,
                'patente' => null,
                'marca' => 'Komatsu',
                'modelo' => 'PC210LC',
                'horometro_actual' => 2350.00,
                'estado' => EstadoEquipo::EN_MANTENCION,
            ]
        );
        $this->seedLogsForEquipment($exc002, [
            ['days_ago' => 22, 'horometro' => 2210.00, 'litros' => 205.00, 'monto_clp' => 235750],
            ['days_ago' => 8, 'horometro' => 2350.00, 'litros' => 240.00, 'monto_clp' => 276000],
        ], [
            ['days_ago' => 50, 'tipo' => TipoMantencion::PREVENTIVA, 'horometro' => 2050.00, 'costo_clp' => 820000, 'descripcion' => 'Pauta 2000h: cambio de aceite hidráulico y sellos.'],
        ]);

        // 5. Camión Aljibe: última preventiva en 500h, actual 640h (140h -> NO requiere preventiva)
        $cam002 = Equipment::query()->updateOrCreate(
            ['codigo_interno' => 'CAM-002'],
            [
                'tipo' => TipoEquipo::CAMION,
                'patente' => 'RTGH-89',
                'marca' => 'Mercedes-Benz',
                'modelo' => 'Actros 3344',
                'horometro_actual' => 640.00,
                'estado' => EstadoEquipo::OPERATIVO,
            ]
        );
        $this->seedLogsForEquipment($cam002, [
            ['days_ago' => 14, 'horometro' => 590.00, 'litros' => 160.00, 'monto_clp' => 184000],
            ['days_ago' => 3, 'horometro' => 640.00, 'litros' => 155.00, 'monto_clp' => 178250],
        ], [
            ['days_ago' => 35, 'tipo' => TipoMantencion::PREVENTIVA, 'horometro' => 500.00, 'costo_clp' => 540000, 'descripcion' => 'Pauta 500h: lubricación chasis, frenos y filtros.'],
        ]);

        // 6. Camión: nuevo equipo con horómetro actual de 1000h
        Equipment::query()->updateOrCreate(
            ['codigo_interno' => 'CAM-003'],
            [
                'tipo' => TipoEquipo::CAMION,
                'patente' => null,
                'marca' => 'Volvo',
                'modelo' => 'FMX 460',
                'horometro_actual' => 1000.00,
                'estado' => EstadoEquipo::OPERATIVO,
            ]
        );
    }

    /**
     * @param  array<int, array{days_ago: int, horometro: float, litros: float, monto_clp: int}>  $fuelLogs
     * @param  array<int, array{days_ago: int, tipo: TipoMantencion, horometro: float, costo_clp: int, descripcion: string}>  $maintenances
     */
    private function seedLogsForEquipment(Equipment $equipment, array $fuelLogs, array $maintenances): void
    {
        if ($equipment->fuelLogs()->exists() || $equipment->maintenances()->exists()) {
            return;
        }

        foreach ($fuelLogs as $log) {
            FuelLog::query()->create([
                'equipment_id' => $equipment->getKey(),
                'fecha_hora' => Carbon::now()->subDays($log['days_ago'])->setTime(9, 30),
                'litros' => $log['litros'],
                'monto_clp' => $log['monto_clp'],
                'horometro' => $log['horometro'],
            ]);
        }

        foreach ($maintenances as $maintenance) {
            Maintenance::query()->create([
                'equipment_id' => $equipment->getKey(),
                'tipo' => $maintenance['tipo'],
                'fecha' => Carbon::now()->subDays($maintenance['days_ago'])->toDateString(),
                'horometro' => $maintenance['horometro'],
                'costo_clp' => $maintenance['costo_clp'],
                'descripcion' => $maintenance['descripcion'],
            ]);
        }
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMaintenanceRequest;
use App\Http\Resources\MaintenanceResource;
use App\Models\Equipment;
use App\Services\HorometroService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class MaintenanceController extends Controller
{
    public function __construct(private readonly HorometroService $horometroService) {}

    public function store(StoreMaintenanceRequest $request, Equipment $equipment): JsonResponse
    {
        $maintenance = $this->horometroService->registerMaintenance(
            $equipment,
            $request->validated(),
            $request->file('comprobante')
        );

        return (new MaintenanceResource($maintenance))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}

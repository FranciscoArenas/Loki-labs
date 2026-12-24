<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFuelLogRequest;
use App\Http\Resources\FuelLogResource;
use App\Models\Equipment;
use App\Services\HorometroService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class FuelLogController extends Controller
{
    public function __construct(private readonly HorometroService $horometroService) {}

    public function store(StoreFuelLogRequest $request, Equipment $equipment): JsonResponse
    {
        $fuelLog = $this->horometroService->registerFuelLog(
            $equipment,
            $request->validated(),
            $request->file('comprobante')
        );

        return (new FuelLogResource($fuelLog))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}

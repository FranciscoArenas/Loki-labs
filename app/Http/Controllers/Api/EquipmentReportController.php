<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\EquipmentReportRequest;
use App\Http\Resources\PreventiveAlertResource;
use App\Models\Equipment;
use App\Services\EquipmentReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EquipmentReportController extends Controller
{
    public function __construct(private readonly EquipmentReportService $reportService) {}

    public function report(EquipmentReportRequest $request, Equipment $equipment): JsonResponse
    {
        $validated = $request->validated();

        $report = $this->reportService->generateReport(
            $equipment,
            $validated['desde'],
            $validated['hasta'],
            $validated['threshold_hours'] ?? 250.0,
        );

        return response()->json(['data' => $report]);
    }

    public function preventiveAlerts(): AnonymousResourceCollection
    {
        $equipments = $this->reportService->equipmentsRequiringPreventiveMaintenance();

        return PreventiveAlertResource::collection($equipments);
    }
}

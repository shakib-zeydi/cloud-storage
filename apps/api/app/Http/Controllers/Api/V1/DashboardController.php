<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ApiController;
use App\Services\DashboardAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends ApiController
{
    public function __invoke(Request $request, DashboardAnalyticsService $service): JsonResponse
    {
        return $this->successResponse($service->analyticsFor($request->user()));
    }
}

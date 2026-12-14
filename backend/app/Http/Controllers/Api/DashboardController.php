<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardAnalyticsService $analyticsService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $dias = $request->integer('dias') ?: null;

        return response()->json([
            'data' => $this->analyticsService->obtenerResumen($request->user(), $dias),
        ]);
    }
}

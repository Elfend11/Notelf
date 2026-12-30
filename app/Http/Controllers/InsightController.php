<?php

namespace App\Http\Controllers;

use App\Services\AcademicStatsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InsightController extends Controller
{
    public function index(Request $request, AcademicStatsService $statsService): Response
    {
        return Inertia::render('Insights/Index', [
            'insights' => $statsService->insights($request->user()),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Services\AcademicStatsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RecapController extends Controller
{
    public function index(Request $request, AcademicStatsService $statsService): Response
    {
        $month = $this->resolveMonth($request->query('month'));
        $user = $request->user();

        [$start, $end] = $statsService->monthBounds($month);

        $tasks = Task::query()
            ->with('course:id,name,code')
            ->where('user_id', $user->id)
            ->whereBetween('deadline', [$start, $end])
            ->orderBy('deadline')
            ->orderBy('title')
            ->get();

        return Inertia::render('Recap/Index', [
            'recap' => $statsService->monthlyRecap($user, $month),
            'prevMonth' => $month->copy()->subMonthNoOverflow()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonthNoOverflow()->format('Y-m'),
            'tasks' => $tasks,
        ]);
    }

    private function resolveMonth(?string $value): Carbon
    {
        if (is_string($value) && preg_match('/^(\d{4})-(\d{2})$/', $value, $matches)) {
            $year = (int) $matches[1];
            $month = (int) $matches[2];

            if ($year >= 2000 && $year <= 2100 && $month >= 1 && $month <= 12) {
                return Carbon::createFromDate($year, $month, 1, 'Asia/Makassar')->startOfDay();
            }
        }

        return Carbon::now('Asia/Makassar')->startOfMonth()->startOfDay();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\Schedule;
use App\Models\Task;
use App\Services\AcademicStatsService;
use App\Services\CourseService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        AcademicStatsService $statsService,
        CourseService $courseService
    ): Response {
        $user = $request->user();
        $now = Carbon::now('Asia/Makassar')->locale('id');
        $hour = (int) $now->format('H');

        $greeting = match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        $dayMap = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];
        $todayIndo = $dayMap[$now->format('l')] ?? 'Senin';

        $todaySchedule = Schedule::query()
            ->with('course:id,name,code')
            ->where('user_id', $user->id)
            ->where('day', $todayIndo)
            ->orderBy('start_time')
            ->get();

        $activeQuery = Task::query()
            ->with(['attachments', 'course:id,name,code', 'latestLog'])
            ->where('user_id', $user->id)
            ->where('status', '!=', 'selesai');

        $pendingTasks = (clone $activeQuery)
            ->orderBy('deadline')
            ->orderBy('id')
            ->limit(5)
            ->get();

        $recentNotes = Note::query()
            ->with('course:id,name,code')
            ->where('user_id', $user->id)
            ->orderByDesc('note_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $todayDateStr = $now->toDateString();

        $overdueCount = (clone $activeQuery)
            ->whereDate('deadline', '<', $todayDateStr)
            ->count();

        $pendingCount = (clone $activeQuery)->count();

        $inProgressCount = Task::query()
            ->where('user_id', $user->id)
            ->where('status', 'sedang')
            ->count();

        $monthlySummary = $statsService->monthlySummary($user, $statsService->currentMonth());
        $overallSummary = $statsService->overallSummary($user);

        return Inertia::render('Dashboard', [
            'greeting' => $greeting,
            'studentName' => $user->name,
            'todayDate' => $now->translatedFormat('l, d F Y'),
            'todaySchedule' => $todaySchedule,
            'pendingTasks' => $pendingTasks,
            'activeTasks' => $pendingTasks,
            'recentNotes' => $recentNotes,
            'overdueCount' => $overdueCount,
            'pendingCount' => $pendingCount,
            'inProgressCount' => $inProgressCount,
            'monthlySummary' => $monthlySummary,
            'overallSummary' => $overallSummary,
            'courses' => $courseService->options($user),
        ]);
    }
}

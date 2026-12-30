<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $month = $this->resolveMonth($request->query('month'));
        $now = Carbon::now('Asia/Makassar');

        $gridStart = $month->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $gridStartStr = $gridStart->toDateString();
        $gridEndStr = $gridEnd->toDateString();

        $schedules = Schedule::query()
            ->where('user_id', $user->id)
            ->orderBy('start_time')
            ->get();

        $schedulesByDay = $schedules->groupBy('day');

        $dayMap = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];

        $events = [];
        $cursor = $gridStart->copy()->startOfDay();
        $lastDay = $gridEnd->copy()->startOfDay();

        while ($cursor->lte($lastDay)) {
            $dateStr = $cursor->toDateString();
            $dayIndo = $dayMap[$cursor->format('l')] ?? 'Senin';

            foreach ($schedulesByDay->get($dayIndo, collect()) as $schedule) {
                $events[] = [
                    'id' => 'schedule-'.$schedule->id.'-'.$dateStr,
                    'type' => 'schedule',
                    'date' => $dateStr,
                    'start_time' => $schedule->start_time ? substr((string) $schedule->start_time, 0, 5) : null,
                    'end_time' => $schedule->end_time ? substr((string) $schedule->end_time, 0, 5) : null,
                    'title' => $schedule->course_name,
                    'course_id' => $schedule->course_id,
                    'course_name' => $schedule->course_name,
                    'meta' => trim(implode(' · ', array_filter([$schedule->room, $schedule->lecturer]))),
                    'status' => null,
                    'progress' => null,
                    'href' => '/schedules',
                ];
            }

            $cursor->addDay();
        }

        $tasks = Task::query()
            ->where('user_id', $user->id)
            ->where(function ($query) use ($gridStartStr, $gridEndStr) {
                $query->whereBetween('deadline', [$gridStartStr, $gridEndStr])
                    ->orWhereBetween('completed_at', [$gridStartStr.' 00:00:00', $gridEndStr.' 23:59:59']);
            })
            ->get();

        foreach ($tasks as $task) {
            $deadlineStr = $task->deadline?->toDateString();

            if ($deadlineStr && $deadlineStr >= $gridStartStr && $deadlineStr <= $gridEndStr) {
                $events[] = [
                    'id' => 'task-'.$task->id.'-deadline',
                    'type' => 'deadline',
                    'date' => $deadlineStr,
                    'start_time' => null,
                    'end_time' => null,
                    'title' => $task->title,
                    'course_id' => $task->course_id,
                    'course_name' => $task->course_name,
                    'meta' => 'Tenggat tugas',
                    'status' => $task->status,
                    'progress' => (int) $task->progress,
                    'href' => '/tasks',
                ];
            }

            $completedStr = $task->completed_at?->toDateString();

            if ($completedStr && $completedStr >= $gridStartStr && $completedStr <= $gridEndStr) {
                $events[] = [
                    'id' => 'task-'.$task->id.'-completed',
                    'type' => 'completed',
                    'date' => $completedStr,
                    'start_time' => null,
                    'end_time' => null,
                    'title' => $task->title,
                    'course_id' => $task->course_id,
                    'course_name' => $task->course_name,
                    'meta' => 'Tugas selesai',
                    'status' => $task->status,
                    'progress' => (int) $task->progress,
                    'href' => '/tasks',
                ];
            }
        }

        $events = collect($events)
            ->sortBy(fn (array $event) => [
                $event['date'],
                $event['start_time'] ?? '99:99',
                $event['type'],
                $event['title'],
            ])
            ->values()
            ->all();

        $summary = [
            'schedule' => collect($events)->where('type', 'schedule')->count(),
            'deadline' => collect($events)->where('type', 'deadline')->count(),
            'completed' => collect($events)->where('type', 'completed')->count(),
        ];

        return Inertia::render('Calendar/Index', [
            'month' => $month->format('Y-m'),
            'monthLabel' => $month->copy()->locale('id')->translatedFormat('F Y'),
            'prevMonth' => $month->copy()->subMonthNoOverflow()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonthNoOverflow()->format('Y-m'),
            'gridStart' => $gridStartStr,
            'gridEnd' => $gridEndStr,
            'today' => $now->toDateString(),
            'events' => $events,
            'summary' => $summary,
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

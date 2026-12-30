<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Note;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class AcademicStatsService
{
    /**
     * @return array{0: string, 1: string} [startDate, endDate] format Y-m-d
     */
    public function monthBounds(CarbonInterface $month): array
    {
        $start = Carbon::parse($month->format('Y-m-01'), 'Asia/Makassar')->startOfDay();

        return [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()];
    }

    public function currentMonth(): Carbon
    {
        return Carbon::now('Asia/Makassar')->startOfMonth();
    }

    public function monthlySummary(User $user, CarbonInterface $month): array
    {
        [$start, $end] = $this->monthBounds($month);

        $tasks = Task::query()
            ->where('user_id', $user->id)
            ->whereBetween('deadline', [$start, $end])
            ->get();

        return $this->summarize($tasks);
    }

    /**
     * Ringkasan dihitung dari deadline sebagai dasar periode.
     *
     * @param  Collection<int, Task>  $tasks
     */
    public function summarize(Collection $tasks): array
    {
        $today = Carbon::now('Asia/Makassar')->toDateString();
        $total = $tasks->count();
        $selesai = $tasks->where('status', 'selesai')->count();

        $terlambat = $tasks->filter(
            fn (Task $task) => $task->status !== 'selesai'
                && $task->deadline->toDateString() < $today
        )->count();

        return [
            'total' => $total,
            'selesai' => $selesai,
            'belum' => $tasks->where('status', 'belum')->count(),
            'sedang' => $tasks->where('status', 'sedang')->count(),
            'menunggu' => $tasks->where('status', 'menunggu')->count(),
            'terlambat' => $terlambat,
            'completion_rate' => $total > 0 ? (int) round(($selesai / $total) * 100) : 0,
            'avg_progress' => $total > 0 ? round((float) $tasks->avg('progress'), 1) : 0,
        ];
    }

    public function overallSummary(User $user): array
    {
        $tasks = Task::query()->where('user_id', $user->id)->get();

        return $this->summarize($tasks);
    }

    public function monthlyRecap(User $user, CarbonInterface $month): array
    {
        [$start, $end] = $this->monthBounds($month);
        $anchor = Carbon::parse($start, 'Asia/Makassar');

        $tasks = Task::query()
            ->with('course:id,name,code')
            ->where('user_id', $user->id)
            ->whereBetween('deadline', [$start, $end])
            ->get();

        $byCourse = $tasks
            ->groupBy(fn (Task $task) => $task->course_id ?: 'legacy:'.$task->course_name)
            ->map(function (Collection $group) {
                $first = $group->first();
                $summary = $this->summarize($group);

                return [
                    'course_id' => $first->course_id,
                    'course_name' => $first->course?->name ?? $first->course_name,
                    'total' => $summary['total'],
                    'selesai' => $summary['selesai'],
                    'belum' => $summary['belum'],
                    'sedang' => $summary['sedang'],
                    'menunggu' => $summary['menunggu'],
                    'terlambat' => $summary['terlambat'],
                    'completion_rate' => $summary['completion_rate'],
                    'avg_progress' => $summary['avg_progress'],
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        return [
            'period' => $anchor->format('Y-m'),
            'label' => $anchor->copy()->locale('id')->translatedFormat('F Y'),
            'summary' => $this->summarize($tasks),
            'by_course' => $byCourse,
            'trend' => $this->monthlyTrend($user, $anchor, 6),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function monthlyTrend(User $user, CarbonInterface $endMonth, int $months = 6): array
    {
        $anchor = Carbon::parse($endMonth->format('Y-m-01'), 'Asia/Makassar')->startOfDay();
        $trend = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $cursor = $anchor->copy()->subMonthsNoOverflow($i)->startOfMonth();
            $summary = $this->monthlySummary($user, $cursor);

            $trend[] = [
                'month' => $cursor->format('Y-m'),
                'label' => $cursor->copy()->locale('id')->translatedFormat('M Y'),
                'total' => $summary['total'],
                'selesai' => $summary['selesai'],
                'completion_rate' => $summary['completion_rate'],
                'avg_progress' => $summary['avg_progress'],
            ];
        }

        return $trend;
    }

    public function insights(User $user): array
    {
        $now = Carbon::now('Asia/Makassar');
        $today = $now->copy()->startOfDay();
        $todayStr = $today->toDateString();

        $tasks = Task::query()
            ->with('course:id,name')
            ->where('user_id', $user->id)
            ->get();

        $total = $tasks->count();
        $completedTasks = $tasks->where('status', 'selesai');
        $completedCount = $completedTasks->count();

        $onTimeCompletions = $completedTasks->filter(
            fn (Task $task) => $task->completed_at !== null
                && $task->completed_at->toDateString() <= $task->deadline->toDateString()
        )->count();

        $lateCompletions = $completedTasks->filter(
            fn (Task $task) => $task->completed_at !== null
                && $task->completed_at->toDateString() > $task->deadline->toDateString()
        )->count();

        $overdue = $tasks->filter(
            fn (Task $task) => $task->status !== 'selesai'
                && $task->deadline->toDateString() < $todayStr
        )->count();

        $nextWeekStr = $today->copy()->addDays(7)->toDateString();
        $upcomingWeek = $tasks->filter(
            fn (Task $task) => $task->status !== 'selesai'
                && $task->deadline->toDateString() >= $todayStr
                && $task->deadline->toDateString() <= $nextWeekStr
        )->count();

        $completionRate = $total > 0 ? (int) round(($completedCount / $total) * 100) : 0;
        $avgProgress = $total > 0 ? round((float) $tasks->avg('progress'), 1) : 0;

        $logs = TaskProgressLog::query()
            ->where('user_id', $user->id)
            ->get();

        $from30 = $today->copy()->subDays(29)->toDateString();
        $logs30 = $logs->filter(
            fn (TaskProgressLog $log) => $log->log_date->toDateString() >= $from30
                && $log->log_date->toDateString() <= $todayStr
        );

        $activeLogDays = $logs30->map(fn (TaskProgressLog $log) => $log->log_date->toDateString())->unique()->count();

        // Aktivitas mingguan 8 minggu terakhir (berdasarkan log_date & completed_at).
        $weekStart = $today->copy()->startOfWeek(Carbon::MONDAY);
        $weeklyActivity = [];
        for ($i = 7; $i >= 0; $i--) {
            $ws = $weekStart->copy()->subWeeks($i);
            $we = $ws->copy()->endOfWeek(Carbon::SUNDAY);
            $wsStr = $ws->toDateString();
            $weStr = $we->toDateString();

            $weeklyActivity[] = [
                'week_start' => $wsStr,
                'label' => $ws->copy()->locale('id')->translatedFormat('d M'),
                'logs' => $logs->filter(
                    fn (TaskProgressLog $log) => $log->log_date->toDateString() >= $wsStr
                        && $log->log_date->toDateString() <= $weStr
                )->count(),
                'completed' => $tasks->filter(
                    fn (Task $task) => $task->completed_at !== null
                        && $task->completed_at->toDateString() >= $wsStr
                        && $task->completed_at->toDateString() <= $weStr
                )->count(),
            ];
        }

        $perCourse = $tasks
            ->groupBy(fn (Task $task) => $task->course_id ?: 'legacy:'.$task->course_name)
            ->map(function (Collection $group) {
                $first = $group->first();
                $courseTotal = $group->count();
                $courseDone = $group->where('status', 'selesai')->count();

                return [
                    'course_id' => $first->course_id,
                    'course_name' => $first->course?->name ?? $first->course_name,
                    'total' => $courseTotal,
                    'selesai' => $courseDone,
                    'completion_rate' => $courseTotal > 0 ? (int) round(($courseDone / $courseTotal) * 100) : 0,
                    'avg_progress' => $courseTotal > 0 ? round((float) $group->avg('progress'), 1) : 0,
                ];
            })
            ->sortByDesc('avg_progress')
            ->values()
            ->all();

        $statements = [];
        if ($total === 0) {
            $statements[] = 'Belum ada tugas yang tercatat, jadi insight produktivitas belum dapat dihitung.';
        } else {
            $statements[] = "Dari {$total} tugas, {$completedCount} sudah selesai ({$completionRate}%).";
            if ($overdue > 0) {
                $statements[] = "{$overdue} tugas belum selesai dan sudah melewati tenggat.";
            }
            if ($completedCount > 0) {
                $statements[] = "{$onTimeCompletions} dari {$completedCount} tugas selesai pada atau sebelum tenggat.";
            }
            if ($activeLogDays > 0) {
                $statements[] = "Kamu mencatat progres pada {$activeLogDays} hari berbeda dalam 30 hari terakhir.";
            } else {
                $statements[] = 'Belum ada catatan progres harian dalam 30 hari terakhir.';
            }
            if (count($perCourse) > 0) {
                $top = $perCourse[0];
                $statements[] = "Rata-rata progres tertinggi ada di {$top['course_name']} ({$top['avg_progress']}%).";
            }
        }

        return [
            'totals' => [
                'tasks' => $total,
                'completed' => $completedCount,
                'active' => $tasks->whereIn('status', ['belum', 'sedang', 'menunggu'])->count(),
                'overdue' => $overdue,
                'upcoming_week' => $upcomingWeek,
                'completion_rate' => $completionRate,
                'avg_progress' => $avgProgress,
                'on_time_completions' => $onTimeCompletions,
                'late_completions' => $lateCompletions,
                'courses' => Course::query()->where('user_id', $user->id)->count(),
                'schedules' => Schedule::query()->where('user_id', $user->id)->count(),
                'notes' => Note::query()->where('user_id', $user->id)->count(),
                'logs' => $logs->count(),
                'logs_last_30_days' => $logs30->count(),
                'active_log_days_30' => $activeLogDays,
            ],
            'weekly_activity' => $weeklyActivity,
            'per_course' => $perCourse,
            'monthly_summary' => $this->monthlySummary($user, $this->currentMonth()),
            'statements' => $statements,
        ];
    }
}

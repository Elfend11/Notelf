<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskProgressLog;
use Illuminate\Support\Facades\DB;

class TaskProgressService
{
    /**
     * Aturan invarian:
     * - progres 100% => status selesai
     * - status selesai => progres 100%
     */
    public function createAttributes(string $status, int $progress): array
    {
        $progress = max(0, min(100, $progress));

        if ($status === 'selesai' || $progress === 100) {
            return [
                'status' => 'selesai',
                'progress' => 100,
                'completed_at' => now(),
            ];
        }

        if ($status === 'belum' && $progress > 0) {
            $status = 'sedang';
        }

        return [
            'status' => $status,
            'progress' => $progress,
            'completed_at' => null,
        ];
    }

    public function updateAttributes(Task $task, string $status, int $progress): array
    {
        $progress = max(0, min(100, $progress));

        if ($status === 'selesai' || $progress === 100) {
            return [
                'status' => 'selesai',
                'progress' => 100,
                'completed_at' => $task->completed_at ?? now(),
            ];
        }

        if ($status === 'belum' && $progress > 0) {
            $status = 'sedang';
        }

        return [
            'status' => $status,
            'progress' => $progress,
            'completed_at' => null,
        ];
    }

    public function toggleAttributes(Task $task): array
    {
        if ($task->status === 'selesai') {
            return [
                'status' => 'belum',
                'progress' => 0,
                'completed_at' => null,
            ];
        }

        return [
            'status' => 'selesai',
            'progress' => 100,
            'completed_at' => now(),
        ];
    }

    public function logAttributes(Task $task, int $progress): array
    {
        $progress = max(0, min(100, $progress));

        if ($progress === 100) {
            return [
                'status' => 'selesai',
                'progress' => 100,
                'completed_at' => $task->completed_at ?? now(),
            ];
        }

        // Mencatat aktivitas pada tugas yang belum/sudah selesai berarti sedang dikerjakan.
        $status = in_array($task->status, ['belum', 'selesai'], true) ? 'sedang' : $task->status;

        return [
            'status' => $status,
            'progress' => $progress,
            'completed_at' => null,
        ];
    }

    /**
     * Simpan log progres harian dan perbarui progres/status tugas dalam satu transaksi.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordLog(Task $task, array $data): TaskProgressLog
    {
        return DB::transaction(function () use ($task, $data) {
            $lockedTask = Task::query()
                ->whereKey($task->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $progress = array_key_exists('progress', $data) && $data['progress'] !== null
                ? (int) $data['progress']
                : (int) $lockedTask->progress;

            $attributes = $this->logAttributes($lockedTask, $progress);

            $log = TaskProgressLog::create([
                'task_id' => $lockedTask->id,
                'user_id' => $lockedTask->user_id,
                'log_date' => $data['log_date'] ?? now('Asia/Makassar')->toDateString(),
                'activity' => $data['activity'],
                'result' => $data['result'] ?? null,
                'progress' => $attributes['progress'],
                'obstacle' => $data['obstacle'] ?? null,
                'next_plan' => $data['next_plan'] ?? null,
            ]);

            $lockedTask->update($attributes);

            return $log;
        });
    }
}

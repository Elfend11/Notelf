<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskProgressLogRequest;
use App\Models\Task;
use App\Services\TaskProgressService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;

class TaskProgressLogController extends Controller
{
    use AuthorizesRequests;

    public function store(
        TaskProgressLogRequest $request,
        Task $task,
        TaskProgressService $progressService
    ): RedirectResponse {
        $this->authorize('update', $task);

        $progressService->recordLog($task, $request->validated());

        return back()->with('status', 'Log progres berhasil disimpan.');
    }
}
